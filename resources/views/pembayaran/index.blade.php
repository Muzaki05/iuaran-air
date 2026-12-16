@extends('layouts.app')

@section('title', 'Pembayaran')
@section('subtitle', 'Sistem Informasi Penagihan dan Pembayaran Iuran Air Desa Cibuntu')

@section('content')
@php
    $user = auth()->user();
    $roleLower = strtolower((string) ($user?->role ?? ''));
    $isPetugas = $roleLower === 'petugas';
    $isWarga = $roleLower === 'warga';
    $rtPetugas = $petugasRt ?? trim((string) ($user?->rt ?? ''));
    $rtDisplay = $rtPetugas !== '' ? $rtPetugas : '01';
    $selectedWargaId = old('warga_id', request('warga_id', ''));
    $selectedTagihanId = old('tagihan_id', request('tagihan_id', ''));

    $listRiwayat = $pembayarans ?? collect();
    $isPaginated = is_object($listRiwayat) && method_exists($listRiwayat, 'firstItem');
    $firstItem = $isPaginated ? ($listRiwayat->firstItem() ?? 0) : ($listRiwayat->count() > 0 ? 1 : 0);
    $lastItem = $isPaginated ? ($listRiwayat->lastItem() ?? 0) : $listRiwayat->count();
    $totalItem = $isPaginated ? $listRiwayat->total() : $listRiwayat->count();
    $hasPages = $isPaginated && method_exists($listRiwayat, 'hasPages') && $listRiwayat->hasPages();
    $baseNo = $isPaginated ? ($listRiwayat->firstItem() ?? 1) : 1;

    $daftarWargaRt = $wargaRt ?? collect();
    $daftarTagihanRt = $tagihanBelumLunas ?? collect();

    $tagihanOptions = collect($daftarTagihanRt)->map(function ($t) {
        $periodeLabel = trim(($t->bulan_label ?? ($t->bulan ?? '')) . ' ' . ($t->tahun ?? ''));
        if ($periodeLabel === '') {
            $periodeLabel = $t->periode ?? ('Tagihan #' . $t->id);
        }
        $nominalVal = (int) ($t->nominal ?? $t->jumlah_tagihan ?? $t->jumlah ?? 0);
        return [
            'id' => $t->id,
            'warga_id' => $t->warga_id,
            'periode' => $periodeLabel,
            'nominal' => $nominalVal,
            'nominal_formatted' => 'Rp' . number_format($nominalVal, 0, ',', '.'),
        ];
    })->values();

    $wargaTotalBayar = $totalPembayaranWarga ?? ($totalNominal ?? collect($listRiwayat)->sum(function ($p) {
        return (int) ($p->jumlah_bayar ?? $p->nominal ?? 0);
    }));

    $periodeFilterOptions = $periodeOptions ?? [];
@endphp

<style>
    #pembayaran-page {
        width: 100%;
        padding: 4px 0 24px;
        color: #172554;
        box-sizing: border-box;
    }

    #pembayaran-page .payment-container {
        width: 100%;
        max-width: 1600px;
        margin: 0 auto;
    }

    /* ==================== TAMPILAN ADMIN ==================== */
    #pembayaran-page .page-heading {
        margin-bottom: 24px;
    }

    #pembayaran-page .page-heading h2 {
        margin: 0;
        color: #102a63;
        font-size: 25px;
        line-height: 1.3;
        font-weight: 700;
    }

    #pembayaran-page .page-heading p {
        margin: 5px 0 0;
        color: #64748b;
        font-size: 13px;
    }

    #pembayaran-page .action-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 18px;
    }

    #pembayaran-page .btn-add,
    #pembayaran-page .btn-export {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 9px;
        min-height: 42px;
        padding: 10px 17px;
        border-radius: 9px;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
        transition: .2s ease;
    }

    #pembayaran-page .btn-add {
        color: #fff;
        background: #1260e8;
        border: 1px solid #1260e8;
        box-shadow: 0 3px 8px rgba(18, 96, 232, .16);
    }

    #pembayaran-page .btn-add:hover {
        background: #084fc9;
    }

    #pembayaran-page .btn-export {
        color: #1260d8;
        background: #fff;
        border: 1px solid #cbdcf7;
    }

    #pembayaran-page .btn-export:hover {
        background: #eff6ff;
    }

    #pembayaran-page .stats-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 18px;
    }

    @media (max-width: 1024px) {
        #pembayaran-page .stats-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 600px) {
        #pembayaran-page .stats-grid {
            grid-template-columns: 1fr;
        }
    }

    #pembayaran-page .stat-card {
        display: flex;
        align-items: center;
        min-width: 0;
        min-height: 82px;
        padding: 15px 17px;
        background: #fff;
        border: 1px solid #e8eef7;
        border-radius: 13px;
        box-shadow: 0 2px 7px rgba(15, 42, 90, .035);
    }

    #pembayaran-page .stat-icon {
        display: flex;
        flex: 0 0 48px;
        align-items: center;
        justify-content: center;
        width: 48px;
        height: 48px;
        margin-right: 13px;
        border-radius: 50%;
    }

    #pembayaran-page .stat-icon svg {
        width: 23px;
        height: 23px;
    }

    #pembayaran-page .icon-blue {
        color: #1260e8;
        background: #e8f1ff;
    }

    #pembayaran-page .icon-green {
        color: #0d9f91;
        background: #e1f8f3;
    }

    #pembayaran-page .icon-red {
        color: #ef4444;
        background: #ffe8eb;
    }

    #pembayaran-page .stat-label {
        margin: 0 0 4px;
        color: #64748b;
        font-size: 11px;
        font-weight: 500;
    }

    #pembayaran-page .stat-value {
        margin: 0;
        color: #142b59;
        font-size: 16px;
        line-height: 1.3;
        font-weight: 700;
        overflow-wrap: anywhere;
    }

    #pembayaran-page .filter-panel {
        display: grid;
        grid-template-columns: 1fr .72fr .78fr .95fr 1.8fr;
        gap: 13px;
        align-items: end;
        margin-bottom: 17px;
        padding: 14px;
        background: #fff;
        border: 1px solid #e8eef7;
        border-radius: 13px;
        box-shadow: 0 2px 7px rgba(15, 42, 90, .03);
    }

    #pembayaran-page .filter-field {
        min-width: 0;
    }

    #pembayaran-page .filter-field label {
        display: block;
        margin-bottom: 6px;
        color: #64748b;
        font-size: 11px;
        font-weight: 600;
    }

    #pembayaran-page .filter-control {
        display: block;
        width: 100%;
        height: 40px;
        padding: 8px 11px;
        color: #263b63;
        background: #fff;
        border: 1px solid #d5dfed;
        border-radius: 8px;
        outline: none;
        font-size: 12px;
    }

    #pembayaran-page .filter-control:focus {
        border-color: #4385f5;
        box-shadow: 0 0 0 3px rgba(67, 133, 245, .12);
    }

    #pembayaran-page .search-wrap {
        position: relative;
    }

    #pembayaran-page .search-wrap svg {
        position: absolute;
        top: 12px;
        left: 11px;
        width: 16px;
        height: 16px;
        color: #8494ad;
        pointer-events: none;
    }

    #pembayaran-page .search-wrap input {
        padding-left: 35px;
    }

    #pembayaran-page .table-panel {
        overflow: hidden;
        background: #fff;
        border: 1px solid #e8eef7;
        border-radius: 13px;
        box-shadow: 0 2px 7px rgba(15, 42, 90, .035);
    }

    #pembayaran-page .table-scroll {
        width: 100%;
        overflow-x: auto;
    }

    #pembayaran-page table {
        width: 100%;
        min-width: 900px;
        border-collapse: collapse;
        text-align: left;
    }

    #pembayaran-page thead {
        background: #f5f8fd;
    }

    #pembayaran-page th {
        padding: 13px 14px;
        color: #52627d;
        border-bottom: 1px solid #e6edf6;
        font-size: 10px;
        font-weight: 700;
        text-transform: uppercase;
        white-space: nowrap;
    }

    #pembayaran-page td {
        padding: 14px;
        color: #52627d;
        border-bottom: 1px solid #edf1f7;
        font-size: 12px;
        white-space: nowrap;
    }

    #pembayaran-page tbody tr:hover {
        background: #f8fbff;
    }

    #pembayaran-page .strong-cell {
        color: #183363;
        font-weight: 700;
    }

    #pembayaran-page .action-cell {
        text-align: center;
    }

    #pembayaran-page .row-actions {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
    }

    #pembayaran-page .icon-action {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 31px;
        height: 31px;
        padding: 0;
        color: #fff;
        background: #1595ed;
        border: 0;
        border-radius: 7px;
        cursor: pointer;
        text-decoration: none;
    }

    #pembayaran-page .icon-action:hover {
        background: #0876ce;
    }

    #pembayaran-page .icon-action.delete {
        background: #ef4444;
    }

    #pembayaran-page .icon-action.delete:hover {
        background: #dc2626;
    }

    #pembayaran-page .icon-action svg {
        width: 16px;
        height: 16px;
    }

    #pembayaran-page .empty-row {
        padding: 35px 15px;
        color: #64748b;
        text-align: center;
    }

    #pembayaran-page .table-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 13px 15px;
        color: #64748b;
        background: #fff;
        font-size: 11px;
    }

    #pembayaran-page .pagination-static {
        display: flex;
        align-items: center;
        gap: 5px;
    }

    #pembayaran-page .page-number {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 31px;
        height: 31px;
        padding: 0 8px;
        color: #55708f;
        background: #fff;
        border: 1px solid #dce6f3;
        border-radius: 7px;
        font-size: 12px;
        text-decoration: none;
    }

    #pembayaran-page .page-number.active {
        color: #fff;
        background: #1260e8;
        border-color: #1260e8;
    }

    /* ==================== TAMPILAN KHUSUS PETUGAS ==================== */
    #pembayaran-page .petugas-intro {
        margin-bottom: 16px;
    }

    #pembayaran-page .petugas-intro h2 {
        margin: 0;
        color: #0f172a;
        font-size: 24px;
        font-weight: 800;
        line-height: 1.25;
    }

    #pembayaran-page .petugas-intro p {
        margin: 4px 0 12px;
        color: #64748b;
        font-size: 13px;
    }

    #pembayaran-page .petugas-rt-pill {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 7px 14px;
        border-radius: 999px;
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        color: #1260e8;
        font-size: 12px;
        font-weight: 600;
    }

    #pembayaran-page .petugas-stats {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 16px;
        margin-bottom: 18px;
    }

    @media (max-width: 1024px) {
        #pembayaran-page .petugas-stats {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 580px) {
        #pembayaran-page .petugas-stats {
            grid-template-columns: 1fr;
        }
    }

    #pembayaran-page .petugas-stat-card {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 16px 18px;
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 2px 6px rgba(15, 23, 42, .03);
    }

    #pembayaran-page .petugas-stat-icon {
        width: 44px;
        height: 44px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    #pembayaran-page .petugas-stat-label {
        margin: 0 0 3px;
        color: #64748b;
        font-size: 11.5px;
        font-weight: 500;
    }

    #pembayaran-page .petugas-stat-val {
        margin: 0;
        color: #0f172a;
        font-size: 16px;
        font-weight: 800;
        line-height: 1.25;
    }

    #pembayaran-page .petugas-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 18px 20px;
        margin-bottom: 18px;
        box-shadow: 0 2px 6px rgba(15, 23, 42, .03);
    }

    #pembayaran-page .petugas-card-head {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        margin-bottom: 16px;
    }

    #pembayaran-page .petugas-head-badge {
        width: 28px;
        height: 28px;
        border-radius: 999px;
        background: #eff6ff;
        color: #1260e8;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        margin-top: 1px;
    }

    #pembayaran-page .petugas-card-title {
        margin: 0;
        color: #0f172a;
        font-size: 14.5px;
        font-weight: 800;
    }

    #pembayaran-page .petugas-card-sub {
        margin: 2px 0 0;
        color: #64748b;
        font-size: 12px;
    }

    #pembayaran-page .petugas-form-grid {
        display: grid;
        grid-template-columns: 1.2fr 1.35fr .95fr 1.05fr auto;
        gap: 12px;
        align-items: end;
    }

    @media (max-width: 1120px) {
        #pembayaran-page .petugas-form-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 620px) {
        #pembayaran-page .petugas-form-grid {
            grid-template-columns: 1fr;
        }
    }

    #pembayaran-page .petugas-field label {
        display: block;
        margin-bottom: 6px;
        color: #334155;
        font-size: 11.5px;
        font-weight: 600;
    }

    #pembayaran-page .petugas-input-box {
        position: relative;
        display: flex;
        align-items: center;
    }

    #pembayaran-page .petugas-input-icon {
        position: absolute;
        left: 11px;
        color: #64748b;
        display: inline-flex;
        pointer-events: none;
    }

    #pembayaran-page .petugas-control {
        width: 100%;
        height: 40px;
        padding: 8px 12px 8px 34px;
        border: 1px solid #cbd5e1;
        border-radius: 9px;
        background-color: #fff;
        color: #0f172a;
        font-size: 12.5px;
        outline: none;
    }

    #pembayaran-page select.petugas-control {
        appearance: none;
        -webkit-appearance: none;
        padding-right: 32px;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='%23475569' stroke-width='2.2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 10px center;
        background-size: 14px 14px;
        cursor: pointer;
    }

    #pembayaran-page .petugas-control:focus {
        border-color: #1260e8;
        box-shadow: 0 0 0 3px rgba(18, 96, 232, .12);
    }

    #pembayaran-page .petugas-btn-submit {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        height: 40px;
        padding: 0 18px;
        border-radius: 9px;
        border: 0;
        background: #1260e8;
        color: #fff;
        font-size: 12.5px;
        font-weight: 700;
        cursor: pointer;
        white-space: nowrap;
        box-shadow: 0 3px 8px rgba(18, 96, 232, .18);
    }

    #pembayaran-page .petugas-btn-submit:hover {
        background: #084fc9;
    }

    #pembayaran-page .petugas-history-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 16px;
    }

    #pembayaran-page .petugas-history-tools {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
    }

    #pembayaran-page .petugas-search-wrap {
        position: relative;
        width: 220px;
    }

    #pembayaran-page .petugas-search-wrap svg {
        position: absolute;
        left: 11px;
        top: 50%;
        transform: translateY(-50%);
        color: #64748b;
        pointer-events: none;
    }

    #pembayaran-page .petugas-search-input {
        width: 100%;
        height: 38px;
        padding: 6px 12px 6px 33px;
        border: 1px solid #cbd5e1;
        border-radius: 9px;
        font-size: 12px;
        color: #0f172a;
        background: #fff;
        outline: none;
    }

    #pembayaran-page .petugas-search-input:focus {
        border-color: #1260e8;
        box-shadow: 0 0 0 3px rgba(18, 96, 232, .12);
    }

    #pembayaran-page .petugas-status-select {
        height: 38px;
        padding: 6px 30px 6px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 9px;
        font-size: 12px;
        font-weight: 500;
        color: #1e293b;
        background-color: #fff;
        appearance: none;
        -webkit-appearance: none;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='%23475569' stroke-width='2.2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 9px center;
        background-size: 13px 13px;
        cursor: pointer;
    }

    #pembayaran-page .petugas-btn-excel {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        height: 38px;
        padding: 0 15px;
        border-radius: 9px;
        border: 0;
        background: #1260e8;
        color: #fff;
        font-size: 12px;
        font-weight: 700;
        cursor: pointer;
        text-decoration: none;
    }

    #pembayaran-page .petugas-btn-excel:hover {
        background: #084fc9;
    }

    #pembayaran-page .petugas-table {
        width: 100%;
        min-width: 780px;
        border-collapse: collapse;
    }

    #pembayaran-page .petugas-table th {
        padding: 12px 14px;
        background: #f8fafc;
        color: #475569;
        font-size: 11px;
        font-weight: 700;
        border-bottom: 1px solid #e2e8f0;
        text-align: left;
    }

    #pembayaran-page .petugas-table td {
        padding: 13px 14px;
        color: #334155;
        font-size: 12.5px;
        border-bottom: 1px solid #f1f5f9;
    }

    #pembayaran-page .petugas-badge-lunas {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 10px;
        border-radius: 999px;
        background: #dcfce7;
        color: #15803d;
        font-size: 11px;
        font-weight: 700;
    }

    #pembayaran-page .petugas-badge-pending {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 10px;
        border-radius: 999px;
        background: #fef3c7;
        color: #b45309;
        font-size: 11px;
        font-weight: 700;
    }

    #pembayaran-page .petugas-btn-eye {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 30px;
        height: 26px;
        border-radius: 6px;
        border: 0;
        background: #e0f2fe;
        color: #0284c7;
        cursor: pointer;
    }

    #pembayaran-page .petugas-btn-eye:hover {
        background: #bae6fd;
    }

    #pembayaran-page .petugas-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        padding-top: 14px;
        color: #64748b;
        font-size: 11.5px;
    }

    #pembayaran-page .petugas-pages {
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    #pembayaran-page .petugas-page-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 28px;
        height: 28px;
        padding: 0 7px;
        border-radius: 6px;
        border: 1px solid #e2e8f0;
        background: #fff;
        color: #475569;
        font-size: 11.5px;
        font-weight: 600;
        text-decoration: none;
    }

    #pembayaran-page .petugas-page-btn.active {
        background: #1260e8;
        border-color: #1260e8;
        color: #fff;
    }

    /* ==================== TAMPILAN KHUSUS WARGA ==================== */
    #pembayaran-page .warga-pay-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        margin-bottom: 18px;
    }

    #pembayaran-page .warga-pay-title-wrap {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    #pembayaran-page .warga-pay-icon {
        width: 28px;
        height: 28px;
        border-radius: 7px;
        background: #eff6ff;
        color: #1260e8;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    #pembayaran-page .warga-pay-title {
        margin: 0;
        font-size: 24px;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.2;
    }

    #pembayaran-page .warga-pay-sub {
        margin: 3px 0 0;
        font-size: 13px;
        color: #64748b;
    }

    #pembayaran-page .warga-periode-select {
        height: 38px;
        padding: 0 32px 0 12px;
        border-radius: 9px;
        border: 1px solid #cbd5e1;
        background-color: #fff;
        color: #334155;
        font-size: 12.5px;
        font-weight: 600;
        appearance: none;
        -webkit-appearance: none;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='%23475569' stroke-width='2.2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 10px center;
        background-size: 13px 13px;
        cursor: pointer;
    }

    #pembayaran-page .warga-summary-banner {
        display: flex;
        align-items: center;
        gap: 16px;
        padding: 18px 22px;
        border-radius: 14px;
        background: #eef4fe;
        border: 1px solid #dbeafe;
        margin-bottom: 18px;
    }

    #pembayaran-page .warga-summary-check {
        width: 44px;
        height: 44px;
        border-radius: 999px;
        background: #2563eb;
        color: #fff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        font-size: 18px;
    }

    #pembayaran-page .warga-summary-label {
        margin: 0 0 2px;
        font-size: 12.5px;
        font-weight: 600;
        color: #334155;
    }

    #pembayaran-page .warga-summary-amount {
        margin: 0;
        font-size: 24px;
        font-weight: 800;
        color: #1d4ed8;
        line-height: 1.25;
    }

    #pembayaran-page .warga-history-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 2px 7px rgba(15, 42, 90, .035);
        overflow: hidden;
    }

    #pembayaran-page .warga-table {
        width: 100%;
        min-width: 720px;
        border-collapse: collapse;
    }

    #pembayaran-page .warga-table th {
        padding: 14px 18px;
        background: #fff;
        color: #1e293b;
        font-size: 12.5px;
        font-weight: 700;
        text-transform: none;
        letter-spacing: 0;
        border-bottom: 1px solid #e2e8f0;
        text-align: left;
    }

    #pembayaran-page .warga-table td {
        padding: 15px 18px;
        color: #1e293b;
        font-size: 13px;
        border-bottom: 1px solid #f1f5f9;
    }

    #pembayaran-page .warga-badge-berhasil {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 4px 12px;
        border-radius: 8px;
        background: #dcfce7;
        color: #15803d;
        font-size: 12px;
        font-weight: 700;
    }

    #pembayaran-page .warga-badge-menunggu {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 4px 12px;
        border-radius: 8px;
        background: #fef3c7;
        color: #b45309;
        font-size: 12px;
        font-weight: 700;
    }

    #pembayaran-page .warga-aksi-group {
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    #pembayaran-page .warga-btn-bayar {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        height: 32px;
        padding: 0 13px;
        border-radius: 8px;
        border: 0;
        background: #1d4ed8;
        color: #fff;
        font-size: 12px;
        font-weight: 700;
        cursor: pointer;
        transition: .15s ease;
    }

    #pembayaran-page .warga-btn-bayar:hover {
        background: #1e40af;
    }

    #pembayaran-page .warga-btn-detail {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        height: 32px;
        padding: 0 12px;
        border-radius: 8px;
        border: 1px solid #bfdbfe;
        background: #fff;
        color: #1d4ed8;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        transition: .15s ease;
    }

    #pembayaran-page .warga-btn-detail:hover {
        background: #eff6ff;
    }

    #pembayaran-page .warga-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        padding: 14px 18px;
        background: #fff;
        color: #64748b;
        font-size: 12px;
    }

    /* STYLING MODAL POP-UP */
    .modal-overlay {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.6);
        z-index: 9999;
        align-items: center;
        justify-content: center;
        padding: 20px;
        backdrop-filter: blur(2px);
    }
    .modal-container {
        background: #fff;
        width: 100%;
        max-width: 950px;
        border-radius: 14px;
        box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        overflow: hidden;
    }
    .modal-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 16px 20px;
        border-bottom: 1px solid #e8eef7;
        background: #f8fafc;
    }
    .modal-header h3 {
        margin: 0;
        color: #102a63;
        font-size: 16px;
        font-weight: 700;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .modal-close {
        background: none;
        border: none;
        font-size: 18px;
        color: #64748b;
        cursor: pointer;
        font-weight: 700;
    }
    .modal-body {
        padding: 20px;
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
        background: #f8fafc;
    }
    @media (max-width: 768px) {
        .modal-body { grid-template-columns: 1fr; }
    }
    .modal-box-card {
        background: #fff;
        border: 1px solid #e8eef7;
        border-radius: 10px;
        padding: 18px;
    }
    .modal-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 14px 20px;
        background: #fff;
        border-top: 1px solid #e8eef7;
    }
    .btn-modal-print {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #1260e8;
        color: #fff;
        border: none;
        padding: 9px 16px;
        border-radius: 8px;
        font-weight: 700;
        font-size: 12px;
        cursor: pointer;
    }
    .btn-modal-close {
        background: #fff;
        color: #64748b;
        border: 1px solid #cbdcf7;
        padding: 9px 16px;
        border-radius: 8px;
        font-weight: 700;
        font-size: 12px;
        cursor: pointer;
    }
</style>

<div id="pembayaran-page">
    <div class="payment-container">

        @if($errors->any())
            <div style="margin-bottom: 15px; padding: 12px 15px; color: #991b1b; background: #fee2e2; border: 1px solid #fca5a5; border-radius: 9px; font-size: 13px;">
                {{ $errors->first() }}
            </div>
        @endif

        @if ($isPetugas)
            <!-- ==================== LAYOUT PETUGAS ==================== -->
            <div class="petugas-intro">
                <h2>Pembayaran</h2>
                <p>Catat pembayaran iuran air warga RT {{ $rtDisplay }}.</p>
                <div class="petugas-rt-pill">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" width="14" height="14">
                        <circle cx="12" cy="12" r="9"></circle>
                        <path stroke-linecap="round" d="M12 16v-4m0-4h.01"></path>
                    </svg>
                    <span>Pembayaran hanya dapat dicatat untuk warga RT Anda.</span>
                </div>
            </div>

            <div class="petugas-stats">
                <div class="petugas-stat-card">
                    <div class="petugas-stat-icon" style="background: #eff6ff; color: #1260e8;">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" width="20" height="20">
                            <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                            <path stroke-linecap="round" d="M2 10h20"></path>
                        </svg>
                    </div>
                    <div>
                        <p class="petugas-stat-label">Pembayaran Bulan Ini</p>
                        <p class="petugas-stat-val">Rp {{ number_format($totalPembayaranBulanIni ?? ($totalNominal ?? 0), 0, ',', '.') }}</p>
                    </div>
                </div>

                <div class="petugas-stat-card">
                    <div class="petugas-stat-icon" style="background: #dcfce7; color: #16a34a;">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2" width="20" height="20">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path>
                        </svg>
                    </div>
                    <div>
                        <p class="petugas-stat-label">Transaksi</p>
                        <p class="petugas-stat-val">{{ $jumlahTransaksiLunas ?? ($totalTransaksi ?? 0) }}</p>
                    </div>
                </div>

                <div class="petugas-stat-card">
                    <div class="petugas-stat-icon" style="background: #fee2e2; color: #ef4444;">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2" width="20" height="20">
                            <path stroke-linecap="round" d="M12 8v5m0 3h.01"></path>
                            <circle cx="12" cy="12" r="9"></circle>
                        </svg>
                    </div>
                    <div>
                        <p class="petugas-stat-label">Belum Dibayar</p>
                        <p class="petugas-stat-val">{{ $jumlahBelumBayar ?? ($totalTunggakan ?? 0) }}</p>
                    </div>
                </div>

                <div class="petugas-stat-card">
                    <div class="petugas-stat-icon" style="background: #fef3c7; color: #d97706;">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" width="20" height="20">
                            <circle cx="12" cy="12" r="9"></circle>
                            <path stroke-linecap="round" d="M12 7v5l3 2"></path>
                        </svg>
                    </div>
                    <div>
                        <p class="petugas-stat-label">Pending</p>
                        <p class="petugas-stat-val">{{ $jumlahPendingBayar ?? 0 }}</p>
                    </div>
                </div>
            </div>

            <div class="petugas-card">
                <div class="petugas-card-head">
                    <span class="petugas-head-badge">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5" width="15" height="15">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m7-7H5"></path>
                        </svg>
                    </span>
                    <div>
                        <h3 class="petugas-card-title">Catat Pembayaran Manual</h3>
                        <p class="petugas-card-sub">Pilih warga dan tagihan yang akan dibayar. Nominal akan mengikuti tagihan yang sudah dibuat oleh Admin.</p>
                        <a href="{{ route('pembayaran.create', array_filter([
                            'jenis_pembayaran' => 'tahunan',
                            'warga_id' => $selectedWargaId ?: null,
                        ])) }}" style="display:inline-flex;align-items:center;gap:6px;margin-top:8px;color:#1260e8;font-size:12px;font-weight:700;text-decoration:none;">
                            <i class="fa-solid fa-calendar-days"></i> Catat Pembayaran Tahunan
                        </a>
                    </div>
                </div>

                <form action="{{ route('pembayaran.store') }}" method="POST" class="petugas-form-grid">
                    @csrf

                    <div class="petugas-field">
                        <label for="manual-warga">Pilih Warga</label>
                        <div class="petugas-input-box">
                            <span class="petugas-input-icon">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" width="15" height="15">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0ZM12 14a7 7 0 0 0-7 7h14a7 7 0 0 0-7-7Z"></path>
                                </svg>
                            </span>
                            <select id="manual-warga" name="warga_id" class="petugas-control" required onchange="filterTagihanPetugas(this.value)">
                                <option value="">Pilih Warga...</option>
                                @foreach ($daftarWargaRt as $w)
                                    <option value="{{ $w->id }}" @selected((string) $selectedWargaId === (string) $w->id)>
                                        {{ $w->nama_kepala_keluarga }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="petugas-field">
                        <label for="manual-tagihan">Pilih Tagihan</label>
                        <div class="petugas-input-box">
                            <span class="petugas-input-icon">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" width="15" height="15">
                                    <rect x="3" y="4" width="18" height="18" rx="2"></rect>
                                    <path stroke-linecap="round" d="M16 2v4M8 2v4M3 10h18"></path>
                                </svg>
                            </span>
                            <select id="manual-tagihan" name="tagihan_id" class="petugas-control" required>
                                <option value="">Pilih Tagihan (Bulan &amp; Tahun)...</option>
                            </select>
                        </div>
                    </div>

                    <div class="petugas-field">
                        <label for="manual-metode">Metode Pembayaran</label>
                        <div class="petugas-input-box">
                            <span class="petugas-input-icon">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" width="15" height="15">
                                    <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                                    <path stroke-linecap="round" d="M2 10h20"></path>
                                </svg>
                            </span>
                            <select id="manual-metode" name="metode" class="petugas-control" required>
                                <option value="tunai" @selected(old('metode', 'tunai') === 'tunai')>Tunai</option>
                                <option value="qris" @selected(old('metode') === 'qris')>QRIS</option>
                            </select>
                        </div>
                    </div>

                    <div class="petugas-field">
                        <label for="manual-tanggal">Tanggal Pembayaran</label>
                        <div class="petugas-input-box">
                            <span class="petugas-input-icon">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" width="15" height="15">
                                    <rect x="3" y="4" width="18" height="18" rx="2"></rect>
                                    <path stroke-linecap="round" d="M16 2v4M8 2v4M3 10h18"></path>
                                </svg>
                            </span>
                            <input id="manual-tanggal" type="date" name="tanggal_bayar" class="petugas-control" value="{{ old('tanggal_bayar', now()->format('Y-m-d')) }}" required>
                        </div>
                    </div>

                    <div>
                        <button type="submit" class="petugas-btn-submit">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" width="15" height="15">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-8H7v8M7 3v5h8"></path>
                            </svg>
                            Simpan Pembayaran
                        </button>
                    </div>
                </form>
            </div>

            <div class="petugas-card" style="margin-bottom: 0;">
                <form action="{{ route('pembayaran.index') }}" method="GET" class="petugas-history-top">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <span class="petugas-head-badge">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" width="15" height="15">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"></path>
                            </svg>
                        </span>
                        <h3 class="petugas-card-title">Riwayat Pembayaran RT {{ $rtDisplay }}</h3>
                    </div>

                    <div class="petugas-history-tools">
                        <div class="petugas-search-wrap">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" width="14" height="14">
                                <circle cx="11" cy="11" r="7"></circle>
                                <path stroke-linecap="round" d="m16 16 4 4"></path>
                            </svg>
                            <input type="text" name="search" value="{{ request('search') }}" class="petugas-search-input" placeholder="Cari nama warga...">
                        </div>

                        <select name="status" class="petugas-status-select" onchange="this.form.submit()">
                            <option value="">Semua Status</option>
                            <option value="lunas" @selected(strtolower((string) request('status')) === 'lunas')>Lunas</option>
                            <option value="pending" @selected(strtolower((string) request('status')) === 'pending')>Pending</option>
                        </select>

                        <a href="{{ route('pembayaran.export', request()->query()) }}" class="petugas-btn-excel">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" width="14" height="14">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0-4-4m4 4 4-4M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"></path>
                            </svg>
                            Export Excel
                        </a>
                    </div>
                </form>

                <div class="table-scroll">
                    <table class="petugas-table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Kepala Keluarga</th>
                                <th>Periode</th>
                                <th>Nominal</th>
                                <th>Metode</th>
                                <th>Waktu Pembayaran</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($listRiwayat as $item)
                                @php
                                    $st = strtolower((string) ($item->status ?? ''));
                                    $isLunas = in_array($st, ['berhasil', 'lunas', 'settlement', 'paid'], true);
                                    $statusLabel = $isLunas ? 'Lunas' : 'Pending';
                                    $metodeLabel = strtolower((string) ($item->metode ?? '')) === 'qris' ? 'QRIS' : 'Tunai';
                                    $namaWarga = $item->tagihan->warga->nama_kepala_keluarga ?? ($item->warga->nama_kepala_keluarga ?? '-');
                                    $nikWarga = $item->tagihan->warga->nik ?? ($item->warga->nik ?? '-');
                                    $periodeLabel = trim(($item->tagihan->bulan_label ?? ($item->tagihan->bulan ?? '')) . ' ' . ($item->tagihan->tahun ?? ''));
                                    $periodeLabel = $periodeLabel !== '' ? $periodeLabel : '-';
                                    $waktuTable = $item->waktu_bayar
                                        ? \Illuminate\Support\Carbon::parse($item->waktu_bayar)->translatedFormat('d M Y, H:i')
                                        : '-';
                                    $tanggalDetail = $item->waktu_bayar
                                        ? \Illuminate\Support\Carbon::parse($item->waktu_bayar)->translatedFormat('d M Y, H:i') . ' WIB'
                                        : '-';
                                    $noInv = 'INV-' . ($item->waktu_bayar ? date('Ymd', strtotime($item->waktu_bayar)) : date('Ymd')) . '00' . $item->id;
                                    $petugasNama = $item->petugas->name ?? ($user->name ?? 'Petugas Lapangan');
                                    $nominalFormatted = 'Rp' . number_format($item->jumlah_bayar, 0, ',', '.');

                                    $detailData = [
                                        'nama' => $namaWarga,
                                        'nik' => $nikWarga,
                                        'periode' => $periodeLabel,
                                        'nominal' => $nominalFormatted,
                                        'metode' => $metodeLabel,
                                        'tanggal' => $tanggalDetail,
                                        'petugas' => $petugasNama,
                                        'status_label' => $statusLabel,
                                        'is_lunas' => $isLunas,
                                        'no_inv' => $noInv,
                                    ];
                                @endphp
                                <tr>
                                    <td>{{ $baseNo + $loop->index }}</td>
                                    <td class="strong-cell">{{ $namaWarga }}</td>
                                    <td>{{ $periodeLabel }}</td>
                                    <td class="strong-cell">{{ $nominalFormatted }}</td>
                                    <td>{{ $metodeLabel }}</td>
                                    <td>{{ $waktuTable }}</td>
                                    <td>
                                        @if ($isLunas)
                                            <span class="petugas-badge-lunas">&#10003; Lunas</span>
                                        @else
                                            <span class="petugas-badge-pending">&#9719; Pending</span>
                                        @endif
                                    </td>
                                    <td>
                                        <button type="button" class="petugas-btn-eye" title="Lihat Detail" onclick='openDetailModal(@json($detailData))'>
                                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" width="15" height="15">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"></path>
                                                <circle cx="12" cy="12" r="3"></circle>
                                            </svg>
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="empty-row">
                                        Belum ada data transaksi pembayaran yang tercatat.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="petugas-footer">
                    <span>Menampilkan {{ $firstItem }}&ndash;{{ $lastItem }} dari {{ $totalItem }} data</span>
                    @if ($hasPages)
                        <div class="petugas-pages">
                            <a href="{{ $listRiwayat->previousPageUrl() ?? '#' }}" class="petugas-page-btn">&lt;</a>
                            @for ($p = 1; $p <= $listRiwayat->lastPage(); $p++)
                                <a href="{{ $listRiwayat->url($p) }}" class="petugas-page-btn {{ $p === $listRiwayat->currentPage() ? 'active' : '' }}">{{ $p }}</a>
                            @endfor
                            <a href="{{ $listRiwayat->nextPageUrl() ?? '#' }}" class="petugas-page-btn">&gt;</a>
                        </div>
                    @else
                        <div class="petugas-pages">
                            <span class="petugas-page-btn">&lt;</span>
                            <span class="petugas-page-btn active">1</span>
                            <span class="petugas-page-btn">&gt;</span>
                        </div>
                    @endif
                </div>
            </div>
        @elseif ($isWarga)
            <!-- ==================== LAYOUT WARGA ==================== -->
            <div class="warga-pay-top">
                <div class="warga-pay-title-wrap">
                    <span class="warga-pay-icon">
                        <i class="fa-solid fa-credit-card"></i>
                    </span>
                    <div>
                        <h2 class="warga-pay-title">Pembayaran</h2>
                        <p class="warga-pay-sub">Riwayat pembayaran iuran air Anda</p>
                    </div>
                </div>

                <form action="{{ url()->current() }}" method="GET">
                    <select name="periode" class="warga-periode-select" onchange="this.form.submit()">
                        <option value="">Semua Periode</option>
                        @if (count($periodeFilterOptions) > 0)
                            @foreach ($periodeFilterOptions as $pVal => $pLbl)
                                <option value="{{ is_int($pVal) ? $pLbl : $pVal }}" @selected((string) request('periode') === (string) (is_int($pVal) ? $pLbl : $pVal))>
                                    {{ $pLbl }}
                                </option>
                            @endforeach
                        @else
                            @php $nowWarga = \Illuminate\Support\Carbon::now(); @endphp
                            @for ($m = 0; $m < 6; $m++)
                                @php
                                    $dtW = $nowWarga->copy()->subMonths($m);
                                    $lblW = $dtW->translatedFormat('F Y');
                                @endphp
                                <option value="{{ $lblW }}" @selected(request('periode') === $lblW)>{{ $lblW }}</option>
                            @endfor
                        @endif
                    </select>
                </form>
            </div>

            <div class="warga-summary-banner">
                <div class="warga-summary-check">
                    <i class="fa-solid fa-check"></i>
                </div>
                <div>
                    <p class="warga-summary-label">Total Pembayaran</p>
                    <p class="warga-summary-amount">Rp {{ number_format((float) $wargaTotalBayar, 0, ',', '.') }}</p>
                </div>
            </div>

            @if (($tagihanBelumLunas ?? collect())->isNotEmpty())
                <div class="warga-history-card" style="margin-bottom: 16px; padding: 18px;">
                    <h3 style="margin: 0 0 12px; color: #142b59; font-size: 15px;">Tagihan Belum Dibayar</h3>
                    <div style="display: grid; gap: 10px;">
                        @foreach ($tagihanBelumLunas as $tagihan)
                            <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px; border: 1px solid #e3ebf7; border-radius: 10px;">
                                <div>
                                    <strong style="display: block; color: #142b59;">{{ $tagihan->bulan_label }} {{ $tagihan->tahun }}</strong>
                                    <span style="color: #64748b; font-size: 12px;">Rp {{ number_format($tagihan->nominal, 0, ',', '.') }}</span>
                                </div>
                                <a href="{{ route('pembayaran.create', ['tagihan_id' => $tagihan->id]) }}" class="warga-btn-bayar" style="text-decoration: none; white-space: nowrap;">
                                    <i class="fa-regular fa-credit-card"></i> Bayar
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="warga-history-card">
                <div class="table-scroll warga-desktop-payment-table">
                    <table class="warga-table">
                        <thead>
                            <tr>
                                <th>Tanggal Bayar</th>
                                <th>Bulan Tagihan</th>
                                <th>Jumlah</th>
                                <th>Metode</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($listRiwayat as $item)
                                @php
                                    $st = strtolower((string) ($item->status ?? ''));
                                    $isLunas = in_array($st, ['berhasil', 'lunas', 'settlement', 'paid'], true);
                                    $statusBadgeLabel = $isLunas ? 'Berhasil' : 'Menunggu';
                                    $statusDetailLabel = $isLunas ? 'Lunas' : 'Menunggu';
                                    $metodeRaw = strtolower((string) ($item->metode ?? 'tunai'));
                                    $metodeLabel = $metodeRaw === 'qris' ? 'QRIS' : 'Tunai';
                                    $namaWarga = $item->tagihan->warga->nama_kepala_keluarga ?? ($item->warga->nama_kepala_keluarga ?? ($user->name ?? '-'));
                                    $nikWarga = $item->tagihan->warga->nik ?? ($item->warga->nik ?? '-');
                                    $periodeLabel = trim(($item->tagihan->bulan_label ?? ($item->tagihan->bulan ?? '')) . ' ' . ($item->tagihan->tahun ?? ''));
                                    $periodeLabel = $periodeLabel !== '' ? $periodeLabel : '-';
                                    $tglBayar = $item->waktu_bayar
                                        ? \Illuminate\Support\Carbon::parse($item->waktu_bayar)->translatedFormat('d M Y')
                                        : '-';
                                    $tanggalDetail = $item->waktu_bayar
                                        ? \Illuminate\Support\Carbon::parse($item->waktu_bayar)->translatedFormat('d M Y, H:i') . ' WIB'
                                        : '-';
                                    $noInv = 'INV-' . ($item->waktu_bayar ? date('Ymd', strtotime($item->waktu_bayar)) : date('Ymd')) . '00' . $item->id;
                                    $petugasNama = $item->petugas->name ?? 'Petugas Desa Cibuntu';
                                    $nominalVal = (float) ($item->jumlah_bayar ?? $item->nominal ?? 0);
                                    $nominalFormatted = 'Rp ' . number_format($nominalVal, 0, ',', '.');
                                    $tagihanId = $item->tagihan_id ?? ($item->tagihan->id ?? null);

                                    $detailData = [
                                        'nama' => $namaWarga,
                                        'nik' => $nikWarga,
                                        'periode' => $periodeLabel,
                                        'nominal' => $nominalFormatted,
                                        'metode' => $metodeLabel,
                                        'tanggal' => $tanggalDetail,
                                        'petugas' => $petugasNama,
                                        'status_label' => $statusDetailLabel,
                                        'is_lunas' => $isLunas,
                                        'no_inv' => $noInv,
                                    ];
                                @endphp
                                <tr>
                                    <td>{{ $tglBayar }}</td>
                                    <td class="strong-cell">{{ $periodeLabel }}</td>
                                    <td class="strong-cell">{{ $nominalFormatted }}</td>
                                    <td>{{ $metodeLabel }}</td>
                                    <td>
                                        <span class="{{ $isLunas ? 'warga-badge-berhasil' : 'warga-badge-menunggu' }}">
                                            {{ $statusBadgeLabel }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="warga-aksi-group">
                                            @unless ($isLunas)
                                                <button
                                                    type="button"
                                                    class="warga-btn-bayar"
                                                    onclick="bayarTagihanWarga({{ $item->id }}, {{ $tagihanId ? $tagihanId : 'null' }})"
                                                >
                                                    <i class="fa-regular fa-credit-card"></i> Bayar
                                                </button>
                                            @endunless
                                            <button type="button" class="warga-btn-detail" onclick='openDetailModal(@json($detailData))'>
                                                <i class="fa-regular fa-eye"></i> Detail
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="empty-row">
                                        Belum ada riwayat pembayaran yang tercatat.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="warga-mobile-payment-list">
                    @forelse ($listRiwayat as $item)
                        @php
                            $st = strtolower((string) ($item->status ?? ''));
                            $isLunas = in_array($st, ['berhasil', 'lunas', 'settlement', 'paid'], true);
                            $statusBadgeLabel = $isLunas ? 'Berhasil' : 'Menunggu';
                            $statusDetailLabel = $isLunas ? 'Lunas' : 'Menunggu';
                            $metodeRaw = strtolower((string) ($item->metode ?? 'tunai'));
                            $metodeLabel = $metodeRaw === 'qris' ? 'QRIS' : 'Tunai';
                            $namaWarga = $item->tagihan->warga->nama_kepala_keluarga ?? ($item->warga->nama_kepala_keluarga ?? ($user->name ?? '-'));
                            $nikWarga = $item->tagihan->warga->nik ?? ($item->warga->nik ?? '-');
                            $periodeLabel = trim(($item->tagihan->bulan_label ?? ($item->tagihan->bulan ?? '')) . ' ' . ($item->tagihan->tahun ?? ''));
                            $periodeLabel = $periodeLabel !== '' ? $periodeLabel : '-';
                            $tglBayar = $item->waktu_bayar
                                ? \Illuminate\Support\Carbon::parse($item->waktu_bayar)->translatedFormat('d M Y')
                                : '-';
                            $tanggalDetail = $item->waktu_bayar
                                ? \Illuminate\Support\Carbon::parse($item->waktu_bayar)->translatedFormat('d M Y, H:i') . ' WIB'
                                : '-';
                            $noInv = 'INV-' . ($item->waktu_bayar ? date('Ymd', strtotime($item->waktu_bayar)) : date('Ymd')) . '00' . $item->id;
                            $petugasNama = $item->petugas->name ?? 'Petugas Desa Cibuntu';
                            $nominalVal = (float) ($item->jumlah_bayar ?? $item->nominal ?? 0);
                            $nominalFormatted = 'Rp ' . number_format($nominalVal, 0, ',', '.');
                            $tagihanId = $item->tagihan_id ?? ($item->tagihan->id ?? null);

                            $detailData = [
                                'nama' => $namaWarga,
                                'nik' => $nikWarga,
                                'periode' => $periodeLabel,
                                'nominal' => $nominalFormatted,
                                'metode' => $metodeLabel,
                                'tanggal' => $tanggalDetail,
                                'petugas' => $petugasNama,
                                'status_label' => $statusDetailLabel,
                                'is_lunas' => $isLunas,
                                'no_inv' => $noInv,
                            ];
                        @endphp
                        <article class="warga-mobile-payment-card">
                            <div class="warga-mobile-payment-head">
                                <div>
                                    <div class="warga-mobile-payment-label">Periode tagihan</div>
                                    <div class="warga-mobile-payment-value">{{ $periodeLabel }}</div>
                                </div>
                                <span class="{{ $isLunas ? 'warga-badge-berhasil' : 'warga-badge-menunggu' }}">
                                    {{ $statusBadgeLabel }}
                                </span>
                            </div>
                            <div class="warga-mobile-payment-row">
                                <span class="warga-mobile-payment-label">Tanggal bayar</span>
                                <strong class="warga-mobile-payment-value">{{ $tglBayar }}</strong>
                            </div>
                            <div class="warga-mobile-payment-row">
                                <span class="warga-mobile-payment-label">Jumlah</span>
                                <strong class="warga-mobile-payment-amount">{{ $nominalFormatted }}</strong>
                            </div>
                            <div class="warga-mobile-payment-row">
                                <span class="warga-mobile-payment-label">Metode</span>
                                <strong class="warga-mobile-payment-value">{{ $metodeLabel }}</strong>
                            </div>
                            <div class="warga-mobile-payment-actions">
                                @unless ($isLunas)
                                    <button
                                        type="button"
                                        class="warga-btn-bayar"
                                        onclick="bayarTagihanWarga({{ $item->id }}, {{ $tagihanId ? $tagihanId : 'null' }})"
                                    >
                                        <i class="fa-regular fa-credit-card"></i> Bayar
                                    </button>
                                @endunless
                                <button type="button" class="warga-btn-detail" onclick='openDetailModal(@json($detailData))'>
                                    <i class="fa-regular fa-eye"></i> Detail
                                </button>
                            </div>
                        </article>
                    @empty
                        <div class="warga-mobile-empty">Belum ada riwayat pembayaran yang tercatat.</div>
                    @endforelse
                </div>

                <div class="warga-footer">
                    <span>Menampilkan {{ $firstItem }}&ndash;{{ $lastItem }} dari {{ $totalItem }} data</span>
                    @if ($hasPages)
                        <div class="petugas-pages">
                            @if ($listRiwayat->onFirstPage())
                                <span class="petugas-page-btn">&lt;</span>
                            @else
                                <a href="{{ $listRiwayat->previousPageUrl() }}" class="petugas-page-btn">&lt;</a>
                            @endif

                            @for ($p = 1; $p <= $listRiwayat->lastPage(); $p++)
                                <a href="{{ $listRiwayat->url($p) }}" class="petugas-page-btn {{ $p === $listRiwayat->currentPage() ? 'active' : '' }}">{{ $p }}</a>
                            @endfor

                            @if ($listRiwayat->hasMorePages())
                                <a href="{{ $listRiwayat->nextPageUrl() }}" class="petugas-page-btn">&gt;</a>
                            @else
                                <span class="petugas-page-btn">&gt;</span>
                            @endif
                        </div>
                    @else
                        <div class="petugas-pages">
                            <span class="petugas-page-btn">&lt;</span>
                            <span class="petugas-page-btn active">1</span>
                            <span class="petugas-page-btn">&gt;</span>
                        </div>
                    @endif
                </div>
            </div>
        @else
            <!-- ==================== LAYOUT ADMIN ==================== -->
            <div class="page-heading">
                <h2>Pembayaran</h2>
                <p>Kelola transaksi pembayaran iuran air warga Desa Cibuntu.</p>
            </div>

            <div class="action-row">
                <a href="{{ route('pembayaran.create') }}" class="btn-add">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5" width="17" height="17">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m7-7H5"></path>
                    </svg>
                    Tambah Pembayaran
                </a>
                <a href="{{ route('pembayaran.koreksi.index') }}" class="btn-add" style="background:#fff; color:#2563eb; border:1px solid #bfdbfe;">
                    Riwayat Koreksi
                </a>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon icon-blue">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <rect x="3" y="5" width="18" height="14" rx="2"></rect>
                            <path stroke-linecap="round" d="M3 9h18M7 15h3"></path>
                        </svg>
                    </div>
                    <div>
                        <p class="stat-label">Total Pembayaran</p>
                        <p class="stat-value">{{ $totalTransaksi ?? 0 }} Transaksi</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon icon-green">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path>
                        </svg>
                    </div>
                    <div>
                        <p class="stat-label">Total Pemasukan</p>
                        <p class="stat-value">Rp {{ number_format($totalNominal ?? 0, 0, ',', '.') }}</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon icon-red">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <circle cx="12" cy="12" r="9"></circle>
                            <path stroke-linecap="round" d="M12 8v5m0 3h.01"></path>
                        </svg>
                    </div>
                    <div>
                        <p class="stat-label">Pembayaran Hari Ini</p>
                        <p class="stat-value">{{ $pembayaranHariIni ?? 0 }} Transaksi</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon icon-blue" style="background: #fef3c7; color: #d97706;">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <circle cx="12" cy="12" r="9"></circle>
                            <path stroke-linecap="round" d="M12 7v5l3 2"></path>
                        </svg>
                    </div>
                    <div>
                        <p class="stat-label">Total Tunggakan</p>
                        <p class="stat-value">{{ $totalTunggakan ?? 0 }} Tagihan</p>
                    </div>
                </div>
            </div>

            <form action="{{ route('pembayaran.index') }}" method="GET" class="filter-panel">
                <div class="filter-field">
                    <label for="filter-bulan">Bulan</label>
                    <select id="filter-bulan" name="bulan" class="filter-control" onchange="this.form.submit()">
                        <option value="">Semua Bulan</option>
                        @foreach (range(1, 12) as $bulan)
                            <option value="{{ $bulan }}" @selected((string) request('bulan') === (string) $bulan)>
                                {{ \Illuminate\Support\Carbon::create()->month($bulan)->translatedFormat('F') }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="filter-field">
                    <label for="filter-tahun">Tahun</label>
                    <select id="filter-tahun" name="tahun" class="filter-control" onchange="this.form.submit()">
                        <option value="{{ date('Y') }}" @selected(request('tahun', date('Y')) == date('Y'))>{{ date('Y') }}</option>
                        <option value="{{ date('Y') - 1 }}" @selected(request('tahun') == (date('Y') - 1))>{{ date('Y') - 1 }}</option>
                    </select>
                </div>

                <div class="filter-field">
                    <label for="filter-rt">RT</label>
                    <select id="filter-rt" name="rt" class="filter-control" onchange="this.form.submit()">
                        <option value="">Semua RT</option>
                        @foreach ($rtList ?? [] as $rtOpt)
                            <option value="{{ $rtOpt }}" @selected((string) request('rt') === (string) $rtOpt)>RT {{ $rtOpt }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="filter-field">
                    <label for="filter-metode">Metode</label>
                    <select id="filter-metode" name="metode" class="filter-control" onchange="this.form.submit()">
                        <option value="">Semua Metode</option>
                        <option value="tunai" @selected(strtolower((string) request('metode')) === 'tunai')>Tunai</option>
                        <option value="qris" @selected(strtolower((string) request('metode')) === 'qris')>QRIS</option>
                    </select>
                </div>

                <div class="filter-field search-field">
                    <label for="cari-pembayaran">Pencarian</label>
                    <div class="search-wrap">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <circle cx="10.8" cy="10.8" r="6.8"></circle>
                            <path stroke-linecap="round" d="m16 16 5 5"></path>
                        </svg>
                        <input id="cari-pembayaran" type="text" name="search" value="{{ request('search') }}" class="filter-control" placeholder="Cari nama warga atau NIK...">
                    </div>
                </div>
            </form>

            <div class="table-panel">
                <div class="table-scroll">
                    <table>
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Warga</th>
                                <th>NIK</th>
                                <th>Periode</th>
                                <th>Nominal</th>
                                <th>Status</th>
                                <th>Tanggal Bayar</th>
                                <th>Metode</th>
                                <th>Petugas</th>
                                <th style="text-align: center;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($listRiwayat as $item)
                                @php
                                    $st = strtolower((string) ($item->status ?? ''));
                                    $isLunas = in_array($st, ['berhasil', 'lunas', 'settlement', 'paid'], true);
                                    $isPending = in_array($st, ['pending', 'menunggu'], true);
                                    $statusLabel = $isLunas ? 'Lunas' : ($isPending ? 'Menunggu' : 'Gagal');
                                    $metodeLabel = strtolower((string) ($item->metode ?? '')) === 'qris' ? 'QRIS' : 'Tunai';
                                    $namaWarga = $item->tagihan->warga->nama_kepala_keluarga ?? ($item->warga->nama_kepala_keluarga ?? '-');
                                    $nikWarga = $item->tagihan->warga->nik ?? ($item->warga->nik ?? '-');
                                    $periodeLabel = trim(($item->tagihan->bulan_label ?? ($item->tagihan->bulan ?? '')) . ' ' . ($item->tagihan->tahun ?? ''));
                                    $periodeLabel = $periodeLabel !== '' ? $periodeLabel : '-';
                                    $tanggalLabel = $item->waktu_bayar
                                        ? \Illuminate\Support\Carbon::parse($item->waktu_bayar)->translatedFormat('d M Y')
                                        : '-';
                                    $tanggalDetail = $item->waktu_bayar
                                        ? \Illuminate\Support\Carbon::parse($item->waktu_bayar)->translatedFormat('d M Y, H:i') . ' WIB'
                                        : '-';
                                    $noInv = 'INV-' . ($item->waktu_bayar ? date('Ymd', strtotime($item->waktu_bayar)) : date('Ymd')) . '00' . $item->id;
                                    $petugasNama = $item->petugas->name ?? 'Administrator';
                                    $nominalFormatted = 'Rp ' . number_format($item->jumlah_bayar, 0, ',', '.');

                                    $detailData = [
                                        'nama' => $namaWarga,
                                        'nik' => $nikWarga,
                                        'periode' => $periodeLabel,
                                        'nominal' => $nominalFormatted,
                                        'metode' => $metodeLabel,
                                        'tanggal' => $tanggalDetail,
                                        'petugas' => $petugasNama,
                                        'status_label' => $statusLabel,
                                        'is_lunas' => $isLunas,
                                        'no_inv' => $noInv,
                                    ];
                                @endphp
                                <tr>
                                    <td>{{ $baseNo + $loop->index }}</td>
                                    <td class="strong-cell">{{ $namaWarga }}</td>
                                    <td>{{ $nikWarga }}</td>
                                    <td>{{ $periodeLabel }}</td>
                                    <td class="strong-cell">{{ $nominalFormatted }}</td>
                                    <td>
                                        @if ($isLunas)
                                            <span style="background: #dcfce7; color: #166534; padding: 3px 10px; border-radius: 6px; font-weight: 700; font-size: 11px;">Lunas</span>
                                        @elseif ($isPending)
                                            <span style="background: #fef3c7; color: #b45309; padding: 3px 10px; border-radius: 6px; font-weight: 700; font-size: 11px;">Menunggu</span>
                                        @else
                                            <span style="background: #fee2e2; color: #b91c1c; padding: 3px 10px; border-radius: 6px; font-weight: 700; font-size: 11px;">Gagal</span>
                                        @endif
                                    </td>
                                    <td>{{ $tanggalLabel }}</td>
                                    <td>{{ $metodeLabel }}</td>
                                    <td>{{ $petugasNama }}</td>
                                    <td class="action-cell">
                                        <div class="row-actions" style="justify-content: center;">
                                            @if (strtolower((string) $item->metode) === 'qris' && $isPending)
                                                <button type="button" class="icon-action" title="Bayar Online (QRIS)" onclick="bayarViaMidtrans({{ $item->id }})" style="background: #e0f2fe; color: #0369a1;">
                                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" width="16" height="16">
                                                        <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                                                        <path stroke-linecap="round" d="M2 10h20"></path>
                                                    </svg>
                                                </button>
                                            @endif

                                            <button type="button" class="icon-action" title="Lihat Detail" onclick='openDetailModal(@json($detailData))'>
                                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"></path>
                                                    <circle cx="12" cy="12" r="3"></circle>
                                                </svg>
                                            </button>

                                            <button type="button" class="icon-action" title="Cetak Struk" onclick='openDetailModal(@json($detailData))'>
                                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v7H6z"></path>
                                                    <path stroke-linecap="round" d="M18 12h.01"></path>
                                                </svg>
                                            </button>

                                            @if ($isLunas)
                                                <button type="button" class="icon-action" title="Transaksi berhasil tidak dapat dihapus" style="background:#f1f5f9;color:#64748b;cursor:not-allowed;" disabled>
                                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                        <rect x="4" y="10" width="16" height="11" rx="2"></rect>
                                                        <path stroke-linecap="round" d="M8 10V7a4 4 0 0 1 8 0v3"></path>
                                                        <path stroke-linecap="round" d="M12 14v3"></path>
                                                    </svg>
                                                </button>
                                            @elseif (($roleLower ?? '') === 'admin')
                                                @if (strtolower((string) $item->metode) === 'cash')
                                                    <button type="button" class="icon-action" title="Koreksi Transaksi" onclick="openKoreksiModal({{ $item->id }})" style="background:#eff6ff;color:#2563eb;">
                                                        Koreksi
                                                    </button>
                                                @endif
                                                <form action="{{ route('pembayaran.destroy', $item->id) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus data pembayaran yang belum berhasil ini?')" style="display:inline;margin:0;">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="icon-action delete" title="Hapus Pembayaran">
                                                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                            <polyline points="3 6 5 6 21 6"></polyline>
                                                            <path stroke-linecap="round" d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                                        </svg>
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="10" class="empty-row">
                                        Belum ada data transaksi pembayaran yang tercatat.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="table-footer">
                    <p style="margin: 0;">
                        Menampilkan {{ $firstItem }}&ndash;{{ $lastItem }} dari {{ $totalItem }} data transaksi pembayaran
                    </p>
                    @if ($hasPages)
                        <div class="pagination-static">
                            @if ($listRiwayat->onFirstPage())
                                <span class="page-number">&laquo;</span>
                            @else
                                <a href="{{ $listRiwayat->previousPageUrl() }}" class="page-number">&laquo;</a>
                            @endif

                            @for ($p = 1; $p <= $listRiwayat->lastPage(); $p++)
                                @if ($p === $listRiwayat->currentPage())
                                    <span class="page-number active">{{ $p }}</span>
                                @else
                                    <a href="{{ $listRiwayat->url($p) }}" class="page-number">{{ $p }}</a>
                                @endif
                            @endfor

                            @if ($listRiwayat->hasMorePages())
                                <a href="{{ $listRiwayat->nextPageUrl() }}" class="page-number">&raquo;</a>
                            @else
                                <span class="page-number">&raquo;</span>
                            @endif
                        </div>
                    @else
                        <div class="pagination-static">
                            <span class="page-number">&laquo;</span>
                            <span class="page-number active">1</span>
                            <span class="page-number">&raquo;</span>
                        </div>
                    @endif
                </div>
            </div>
        @endif

    </div>
</div>

@if (($roleLower ?? '') === 'admin')
<div id="koreksiModal" style="display:none; position:fixed; inset:0; z-index:2000; align-items:center; justify-content:center; background:rgba(15,23,42,.5);">
    <div style="width:min(520px,calc(100% - 32px)); background:#fff; border-radius:.75rem; box-shadow:0 20px 40px rgba(15,23,42,.18);">
        <div style="display:flex; justify-content:space-between; align-items:center; padding:1rem 1.25rem; border-bottom:1px solid #e2e8f0;">
            <div>
                <h3 style="margin:0;color:#0f172a;font-size:1rem;">Koreksi Transaksi Tunai</h3>
                <p style="margin:.2rem 0 0;color:#64748b;font-size:.8rem;">Data asli dan bukti pembayaran akan tetap tersimpan.</p>
            </div>
            <button type="button" onclick="closeKoreksiModal()" style="border:0;background:none;font-size:1.25rem;color:#64748b;cursor:pointer;">&times;</button>
        </div>
        <form id="koreksiForm" method="POST" style="padding:1.25rem;">
            @csrf
            <div style="display:flex;flex-direction:column;gap:.75rem;">
                <div>
                    <label for="koreksi_reason" style="display:block;margin-bottom:.35rem;font-size:.813rem;font-weight:700;color:#334155;">Alasan Koreksi <span style="color:#dc2626;">*</span></label>
                    <textarea id="koreksi_reason" name="reason" rows="3" maxlength="1000" required style="width:100%;padding:.65rem;border:1px solid #cbd5e1;border-radius:.5rem;font:inherit;"></textarea>
                </div>
                <div>
                    <label for="koreksi_note" style="display:block;margin-bottom:.35rem;font-size:.813rem;font-weight:700;color:#334155;">Keterangan Koreksi</label>
                    <textarea id="koreksi_note" name="correction_note" rows="3" maxlength="1000" style="width:100%;padding:.65rem;border:1px solid #cbd5e1;border-radius:.5rem;font:inherit;"></textarea>
                </div>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:.625rem;margin-top:1rem;">
                <button type="button" onclick="closeKoreksiModal()" class="icon-action" style="width:auto;height:auto;padding:.55rem .9rem;background:#fff;color:#475569;border:1px solid #cbd5e1;">
                    Batal
                </button>
                <button type="submit" class="btn-add" style="border:0;cursor:pointer;">
                    Simpan Koreksi
                </button>
            </div>
        </form>
    </div>
</div>
@endif

<!-- MODAL DETAIL PEMBAYARAN -->
<div id="detailModal" class="modal-overlay">
    <div class="modal-container">
        <div class="modal-header">
            <h3>📋 Detail Pembayaran</h3>
            <button type="button" class="modal-close" onclick="closeDetailModal()">&times;</button>
        </div>
        <div class="modal-body">
            <div class="modal-box-card">
                <h4 style="margin: 0 0 14px; font-size: 14px; color: #102a63; font-weight: 700; border-bottom: 1px solid #edf1f7; padding-bottom: 8px;">Informasi Transaksi</h4>
                <div style="display: flex; justify-content: space-between; font-size: 12px; margin-bottom: 9px;"><span style="color: #64748b;">Nama Warga</span><span id="m-nama" style="font-weight: 700; color: #183363;">-</span></div>
                <div style="display: flex; justify-content: space-between; font-size: 12px; margin-bottom: 9px;"><span style="color: #64748b;">NIK</span><span id="m-nik" style="font-weight: 700; color: #183363;">-</span></div>
                <div style="display: flex; justify-content: space-between; font-size: 12px; margin-bottom: 9px;"><span style="color: #64748b;">Periode</span><span id="m-periode" style="font-weight: 700; color: #183363;">-</span></div>
                <div style="display: flex; justify-content: space-between; font-size: 12px; margin-bottom: 9px;"><span style="color: #64748b;">Nominal</span><span id="m-nominal" style="font-weight: 700; color: #183363;">-</span></div>
                <div style="display: flex; justify-content: space-between; font-size: 12px; margin-bottom: 9px;"><span style="color: #64748b;">Metode</span><span id="m-metode" style="font-weight: 700; color: #183363;">-</span></div>
                <div style="display: flex; justify-content: space-between; font-size: 12px; margin-bottom: 9px;"><span style="color: #64748b;">Tanggal Bayar</span><span id="m-tanggal" style="font-weight: 700; color: #183363;">-</span></div>
                <div style="display: flex; justify-content: space-between; font-size: 12px; margin-bottom: 9px;"><span style="color: #64748b;">Petugas</span><span id="m-petugas" style="font-weight: 700; color: #183363;">-</span></div>
                <div style="display: flex; justify-content: space-between; font-size: 12px; margin-top: 14px; border-top: 1px solid #edf1f7; padding-top: 10px;"><span style="color: #64748b;">Status</span><span id="m-status" style="background: #dcfce7; color: #166534; padding: 3px 10px; border-radius: 6px; font-weight: 700; font-size: 11px;">Lunas</span></div>
            </div>

            <div id="receipt-print-area" class="modal-box-card" style="border: 1px dashed #cbdcf7; text-align: center; background: #fff;">
                <h4 style="margin: 0 0 10px; font-size: 13px; color: #102a63; font-weight: 700;">Bukti Pembayaran</h4>
                <div style="border-bottom: 2px solid #1260e8; padding-bottom: 8px; margin-bottom: 12px;">
                    <strong style="font-size: 11px; display: block; color: #102a63; text-transform: uppercase;">PEMERINTAH DESA CIBUNTU</strong>
                    <span style="font-size: 9px; color: #64748b;">Kecamatan Wanayasa, Kabupaten Purwakarta</span>
                </div>
                <div style="font-size: 11px; text-align: left; margin-bottom: 12px;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 6px;"><span style="color: #64748b;">No. Transaksi</span><span id="m-inv" style="font-weight: 700; color: #183363;">-</span></div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 6px;"><span style="color: #64748b;">Nama Warga</span><span id="m-nama-2" style="font-weight: 700; color: #183363;">-</span></div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 6px;"><span style="color: #64748b;">NIK</span><span id="m-nik-2" style="font-weight: 700; color: #183363;">-</span></div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 6px;"><span style="color: #64748b;">Periode</span><span id="m-periode-2" style="font-weight: 700; color: #183363;">-</span></div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 6px;"><span style="color: #64748b;">Nominal</span><span id="m-nominal-2" style="font-weight: 700; color: #1260e8;">-</span></div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 6px;"><span style="color: #64748b;">Tanggal</span><span id="m-tanggal-2" style="font-weight: 700; color: #183363;">-</span></div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 6px;"><span style="color: #64748b;">Metode</span><span id="m-metode-2" style="font-weight: 700; color: #183363;">-</span></div>
                </div>
                <p style="font-size: 9px; color: #94a3b8; font-style: italic; margin: 0; border-top: 1px solid #edf1f7; padding-top: 8px;">Terima kasih telah membayar iuran air Desa Cibuntu.</p>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-modal-print" onclick="printReceipt()">🖨️ Cetak Bukti</button>
            <button type="button" class="btn-modal-close" onclick="closeDetailModal()">Tutup</button>
        </div>
    </div>
</div>

<script src="{{ config('midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}" data-client-key="{{ config('midtrans.client_key') }}"></script>

<script>
    function openKoreksiModal(pembayaranId) {
        const modal = document.getElementById('koreksiModal');
        const form = document.getElementById('koreksiForm');
        if (!modal || !form) return;
        form.action = '/pembayaran/' + pembayaranId + '/koreksi';
        form.reset();
        modal.style.display = 'flex';
        document.getElementById('koreksi_reason').focus();
    }

    function closeKoreksiModal() {
        const modal = document.getElementById('koreksiModal');
        if (modal) modal.style.display = 'none';
    }

    const tagihanPetugasList = @json($tagihanOptions);
    const oldTagihanPetugasId = @json((string) $selectedTagihanId);

    function filterTagihanPetugas(wargaId, selectedTagihanId = '') {
        const selectEl = document.getElementById('manual-tagihan');
        if (!selectEl) return;

        selectEl.innerHTML = '<option value="">Pilih Tagihan (Bulan &amp; Tahun)...</option>';
        if (!wargaId) return;

        tagihanPetugasList
            .filter(item => String(item.warga_id) === String(wargaId))
            .forEach(item => {
                const opt = document.createElement('option');
                opt.value = item.id;
                opt.textContent = `${item.periode} — ${item.nominal_formatted}`;
                if (selectedTagihanId && String(item.id) === String(selectedTagihanId)) {
                    opt.selected = true;
                }
                selectEl.appendChild(opt);
            });
    }

    document.addEventListener('DOMContentLoaded', function () {
        const wargaSelect = document.getElementById('manual-warga');
        if (wargaSelect && wargaSelect.value) {
            filterTagihanPetugas(wargaSelect.value, oldTagihanPetugasId);
        }
    });

    function openDetailModal(data) {
        document.getElementById('m-nama').innerText = data.nama || '-';
        document.getElementById('m-nama-2').innerText = data.nama || '-';
        document.getElementById('m-nik').innerText = data.nik || '-';
        document.getElementById('m-nik-2').innerText = data.nik || '-';
        document.getElementById('m-periode').innerText = data.periode || '-';
        document.getElementById('m-periode-2').innerText = data.periode || '-';
        document.getElementById('m-nominal').innerText = data.nominal || '-';
        document.getElementById('m-nominal-2').innerText = data.nominal || '-';
        document.getElementById('m-metode').innerText = data.metode || '-';
        document.getElementById('m-metode-2').innerText = data.metode || '-';
        document.getElementById('m-tanggal').innerText = data.tanggal || '-';
        document.getElementById('m-tanggal-2').innerText = data.tanggal || '-';
        document.getElementById('m-petugas').innerText = data.petugas || '-';
        document.getElementById('m-inv').innerText = data.no_inv || '-';

        const statusBadge = document.getElementById('m-status');
        statusBadge.innerText = data.status_label || 'Lunas';
        if (data.is_lunas) {
            statusBadge.style.background = '#dcfce7';
            statusBadge.style.color = '#166534';
        } else {
            statusBadge.style.background = '#fef3c7';
            statusBadge.style.color = '#b45309';
        }

        document.getElementById('detailModal').style.display = 'flex';
    }

    function closeDetailModal() {
        document.getElementById('detailModal').style.display = 'none';
    }

    function printReceipt() {
        window.print();
    }

    function openSnapWithToken(snapToken) {
        if (!window.snap || typeof window.snap.pay !== 'function') {
            alert('Snap Midtrans belum termuat. Periksa koneksi atau konfigurasi client_key.');
            return;
        }

        window.snap.pay(snapToken, {
            onSuccess: function() {
                alert("Pembayaran berhasil!");
                location.reload();
            },
            onPending: function() {
                alert("Menunggu pembayaran Anda.");
                location.reload();
            },
            onError: function(result) {
                alert("Pembayaran gagal!");
                console.log(result);
            },
            onClose: function() {
                alert('Anda menutup popup pembayaran tanpa menyelesaikan transaksi.');
            }
        });
    }

    function bayarViaMidtrans(pembayaranId) {
        fetch(`/pembayaran/${pembayaranId}/snap-token`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        })
        .then(async response => {
            const data = await response.json();
            if ((data.snap_token || data.snapToken)) {
                openSnapWithToken((data.snap_token || data.snapToken));
            } else {
                alert(data.message || 'Gagal mengambil token pembayaran.');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Terjadi kesalahan saat menghubungi server pembayaran.');
        });
    }

    function bayarTagihanWarga(pembayaranId, tagihanId) {
        if (pembayaranId) {
            bayarViaMidtrans(pembayaranId);
            return;
        }

        if (!tagihanId) {
            alert('Data tagihan tidak ditemukan.');
            return;
        }

        fetch(`/tagihan/${tagihanId}/bayar`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        })
        .then(async response => {
            const data = await response.json();
            if ((data.snap_token || data.snapToken)) {
                openSnapWithToken((data.snap_token || data.snapToken));
            } else if (data.redirect_url) {
                window.location.href = data.redirect_url;
            } else {
                alert(data.message || 'Gagal memulai proses pembayaran.');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Terjadi kesalahan saat menghubungi server pembayaran.');
        });
    }

    window.addEventListener('click', function(event) {
        const modal = document.getElementById('detailModal');
        if (event.target === modal) {
            closeDetailModal();
        }
    });
</script>
@endsection