@extends('layouts.app')

@section('title', 'Data Tagihan')
@section('subtitle', 'Kelola tagihan iuran air warga Desa Cibuntu')

@section('content')
@php
    $roleLower = strtolower((string) (auth()->user()?->role ?? ''));
    $isPetugas = $roleLower === 'petugas';
    $isWarga = $roleLower === 'warga';
    $rtLabel = $petugasRt ?? (auth()->user()?->rt ?? '01');

    $tagihanCollection = $tagihans ?? collect();
    $isTagihanPaginated = is_object($tagihanCollection) && method_exists($tagihanCollection, 'total');
    $tagihanBaseNo = ($isTagihanPaginated && method_exists($tagihanCollection, 'firstItem'))
        ? ($tagihanCollection->firstItem() ?? 1)
        : 1;

    $totalTagihanVal = $totalTagihan ?? ($isTagihanPaginated ? $tagihanCollection->total() : count($tagihanCollection));
    $sudahDibayarVal = $sudahDibayar ?? 0;
    $belumDibayarVal = $belumDibayar ?? 0;
    $terlambatVal = $terlambat ?? 0;

    $sudahBayarPct = $totalTagihanVal > 0 ? round(($sudahDibayarVal / $totalTagihanVal) * 100, 1) : 0;
    $belumBayarPct = $totalTagihanVal > 0 ? round(($belumDibayarVal / $totalTagihanVal) * 100, 1) : 0;

    $periodeAktifLabel = $periodeAktif ?? \Illuminate\Support\Carbon::now()->translatedFormat('F Y');
    $tarifNominal = $tarifDefault ?? $tarifBulanan ?? 5000;
    $tarifWargaNominal = $tarifIuran ?? $tarifNominal;

    $nominalBelumBayarWarga = $totalTagihanBelumDibayar ?? ($belumDibayarNominal ?? 0);
    $nominalLunasWarga = $tagihanLunasNominal ?? ($sudahDibayarNominal ?? 0);
    $nominalTunggakanWarga = $totalTunggakanNominal ?? $nominalBelumBayarWarga;
@endphp

<style>
    .tagihan-page { color: #172554; font-family: inherit; }

    .tagihan-page__header,
    .tagihan-page__filters,
    .tagihan-page__table-panel,
    .tagihan-page__stat,
    .tagihan-page__footer-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 0.75rem;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
    }
    .tagihan-page__header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 1rem;
        margin-bottom: 1.25rem;
        padding: 1.25rem 1.5rem;
    }
    .tagihan-page__header h2 { margin: 0; font-size: 1.25rem; font-weight: 700; color: #0f172a; }
    .tagihan-page__header p { margin: 0.25rem 0 0; color: #64748b; font-size: 0.875rem; }

    .tagihan-page__rt-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        color: #1d4ed8;
        padding: 0.45rem 0.9rem;
        border-radius: 9999px;
        font-size: 0.825rem;
        font-weight: 600;
        white-space: nowrap;
    }

    .tagihan-page__header-actions {
        display: flex;
        align-items: center;
        gap: 0.625rem;
        flex-wrap: wrap;
    }
    .tagihan-page__button {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.625rem 1rem;
        color: #fff;
        background: #2563eb;
        border-radius: 0.5rem;
        font-weight: 600;
        font-size: 0.875rem;
        text-decoration: none;
        white-space: nowrap;
        transition: background 0.2s;
        border: 0;
        cursor: pointer;
    }
    .tagihan-page__button:hover { background: #1d4ed8; }
    .tagihan-page__button-secondary {
        color: #2563eb;
        background: #eff6ff;
        border: 1px solid #dbeafe;
    }
    .tagihan-page__button-secondary:hover { background: #dbeafe; color: #1d4ed8; }

    .tagihan-page__stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 1rem;
        margin-bottom: 1.25rem;
    }
    .tagihan-page__stat { padding: 1.25rem; display: flex; align-items: flex-start; gap: 1rem; }
    .tagihan-page__stat-icon {
        width: 2.75rem;
        height: 2.75rem;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        font-size: 1.1rem;
    }
    .tagihan-page__stat-icon.blue { background: #eff6ff; color: #2563eb; }
    .tagihan-page__stat-icon.green { background: #ecfdf5; color: #059669; }
    .tagihan-page__stat-icon.red { background: #fef2f2; color: #dc2626; }
    .tagihan-page__stat-icon.orange { background: #fffbeb; color: #d97706; }

    .tagihan-page__stat span { display: block; color: #64748b; font-size: 0.813rem; font-weight: 500; }
    .tagihan-page__stat strong { display: block; margin-top: 0.2rem; font-size: 1.5rem; color: #0f172a; font-weight: 700; }
    .tagihan-page__stat small { font-size: 0.75rem; font-weight: 400; color: #64748b; }

    .tagihan-page__pct-badge {
        display: inline-block;
        margin-top: 0.3rem;
        padding: 0.12rem 0.55rem;
        border-radius: 9999px;
        font-size: 0.72rem;
        font-weight: 600;
    }
    .tagihan-page__pct-badge.green { background: #d1fae5; color: #047857; }
    .tagihan-page__pct-badge.red { background: #fee2e2; color: #b91c1c; }

    .tagihan-page__info-banner {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        color: #1d4ed8;
        padding: 0.75rem 1rem;
        border-radius: 0.65rem;
        font-size: 0.85rem;
        font-weight: 500;
        margin-bottom: 1.25rem;
    }

    .tagihan-page__manual-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 0.75rem;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
        padding: 1.25rem 1.5rem;
        margin-bottom: 1.25rem;
    }
    .tagihan-page__manual-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 1rem;
        align-items: end;
    }
    .tagihan-page__manual-card label {
        display: block;
        margin-bottom: 0.4rem;
        color: #334155;
        font-size: 0.813rem;
        font-weight: 600;
    }
    .tagihan-page__manual-card select,
    .tagihan-page__manual-card input {
        width: 100%;
        min-height: 2.5rem;
        padding: 0.5rem 0.75rem;
        border: 1px solid #cbd5e1;
        border-radius: 0.5rem;
        background: #fff;
        font-size: 0.875rem;
        color: #0f172a;
    }
    .tagihan-page__nominal-hint {
        display: flex;
        align-items: flex-start;
        gap: 0.5rem;
        background: #eff6ff;
        border: 1px solid #dbeafe;
        color: #1e40af;
        padding: 0.65rem 0.85rem;
        border-radius: 0.5rem;
        font-size: 0.78rem;
        line-height: 1.45;
    }

    .tagihan-page__filters { margin-bottom: 1.25rem; padding: 1.25rem; }
    .tagihan-page__filter-grid {
        display: grid;
        grid-template-columns: 160px 100px 110px 150px 1fr auto;
        gap: 0.75rem;
        align-items: end;
    }
    .tagihan-page__warga-filter-grid {
        display: grid;
        grid-template-columns: 180px 120px 180px auto;
        gap: 0.75rem;
        align-items: end;
    }
    .tagihan-page__filters label { display: block; margin-bottom: 0.35rem; color: #475569; font-size: 0.813rem; font-weight: 600; }
    .tagihan-page__filters input,
    .tagihan-page__filters select {
        width: 100%;
        min-height: 2.5rem;
        padding: 0.5rem 0.75rem;
        border: 1px solid #cbd5e1;
        border-radius: 0.4rem;
        background: #fff;
        font-size: 0.875rem;
        color: #0f172a;
    }
    .tagihan-page__filters button {
        min-height: 2.5rem;
        padding: 0.5rem 1.25rem;
        border: 0;
        border-radius: 0.4rem;
        color: #fff;
        background: #2563eb;
        cursor: pointer;
        font-weight: 600;
        font-size: 0.875rem;
        white-space: nowrap;
    }
    .tagihan-page__filters button:hover { background: #1d4ed8; }

    .tagihan-page__table-panel { margin-bottom: 1.25rem; overflow: hidden; }
    .tagihan-page__table-header {
        padding: 1rem 1.25rem;
        font-weight: 700;
        font-size: 1rem;
        color: #0f172a;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        flex-wrap: wrap;
    }
    .tagihan-page__toolbar-inline {
        display: flex;
        align-items: center;
        gap: 0.6rem;
        flex-wrap: wrap;
    }
    .tagihan-page__toolbar-inline input,
    .tagihan-page__toolbar-inline select {
        min-height: 2.25rem;
        padding: 0.4rem 0.75rem;
        border: 1px solid #cbd5e1;
        border-radius: 0.5rem;
        background: #fff;
        font-size: 0.84rem;
        color: #0f172a;
    }
    .tagihan-page__wa-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 0.75rem;
        padding: 0.75rem 1.25rem;
        background: #eff6ff;
        border-bottom: 1px solid #dbeafe;
        flex-wrap: wrap;
    }
    .tagihan-page__table-wrap { overflow-x: auto; }
    .tagihan-page table { width: 100%; border-collapse: collapse; text-align: left; }
    .tagihan-page th, .tagihan-page td { padding: 0.85rem 1rem; border-bottom: 1px solid #f1f5f9; white-space: nowrap; font-size: 0.875rem; }
    .tagihan-page th { color: #475569; background: #f8fafc; font-weight: 600; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; }
    .tagihan-page tbody tr:hover { background: #f8fafc; }

    .badge {
        display: inline-flex;
        align-items: center;
        padding: 0.25rem 0.75rem;
        border-radius: 9999px;
        font-size: 0.75rem;
        font-weight: 600;
    }
    .badge-lunas { color: #047857; background: #ecfdf5; }
    .badge-belum { color: #b91c1c; background: #fef2f2; }
    .badge-terlambat { color: #dc2626; background: #fef2f2; }

    .btn-detail-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.3rem 0.7rem;
        border-radius: 9999px;
        border: 1px solid #bfdbfe;
        background: #eff6ff;
        color: #1d4ed8;
        font-size: 0.75rem;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        transition: all 0.15s;
    }
    .btn-detail-pill:hover {
        background: #dbeafe;
    }
    .tagihan-page__pay-action {
        background: #eff6ff;
        color: #1d4ed8;
        border-color: #bfdbfe;
    }
    .tagihan-page__pay-action:hover {
        background: #dbeafe;
    }

    .tagihan-page__actions {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
    }
    .btn-action {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 2rem;
        height: 2rem;
        border: 0;
        border-radius: 0.375rem;
        cursor: pointer;
        text-decoration: none;
        transition: all 0.2s;
        padding: 0;
        margin: 0;
    }
    .btn-action.wa { background: #0284c7; color: #fff; }
    .btn-action.wa:hover { background: #0369a1; }

    .btn-action.view { background: #0ea5e9; color: #fff; }
    .btn-action.view:hover { background: #0284c7; }

    .btn-action.edit { background: #2563eb; color: #fff; }
    .btn-action.edit:hover { background: #1d4ed8; }

    .btn-action.delete { background: #ef4444; color: #fff; }
    .btn-action.delete:hover { background: #dc2626; }

    .tagihan-page__empty { padding: 3rem; color: #64748b; text-align: center; font-size: 0.875rem; }

    .tagihan-page__table-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 0.75rem;
        flex-wrap: wrap;
        padding: 0.875rem 1.25rem;
        background: #fff;
        font-size: 0.813rem;
        color: #64748b;
    }
    .tagihan-page__pager-nav {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
    }
    .tagihan-page__pager-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 2rem;
        height: 2rem;
        padding: 0 0.55rem;
        border: 1px solid #cbd5e1;
        border-radius: 0.375rem;
        background: #fff;
        color: #0f172a;
        font-weight: 700;
        font-size: 0.875rem;
        text-decoration: none;
        transition: all 0.15s;
    }
    .tagihan-page__pager-btn:hover:not(.disabled) {
        background: #eff6ff;
        border-color: #2563eb;
        color: #2563eb;
    }
    .tagihan-page__pager-btn.disabled {
        background: #f8fafc;
        border-color: #e2e8f0;
        color: #94a3b8;
        cursor: not-allowed;
        pointer-events: none;
    }
    .tagihan-page__pager-info {
        padding: 0 0.35rem;
        font-size: 0.813rem;
        font-weight: 600;
        color: #334155;
        white-space: nowrap;
    }

    .tagihan-page__bottom-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.6fr) minmax(300px, 1fr);
        gap: 1.25rem;
        margin-top: 1.25rem;
        align-items: start;
    }
    .tagihan-page__tab-btn {
        background: none;
        border: 0;
        border-bottom: 2px solid transparent;
        padding: 0.25rem 0;
        font-size: 0.875rem;
        font-weight: 600;
        color: #64748b;
        cursor: pointer;
    }
    .tagihan-page__tab-btn.active {
        color: #2563eb;
        font-weight: 700;
        border-bottom-color: #2563eb;
    }

    .tagihan-page__footer-card {
        padding: 1.25rem 1.5rem;
        display: flex;
        align-items: center;
        gap: 1.25rem;
        margin-top: 1.25rem;
    }
    .tagihan-page__footer-icon {
        width: 3rem;
        height: 3rem;
        background: #eff6ff;
        color: #2563eb;
        border-radius: 0.75rem;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .tagihan-page__footer-content h4 { margin: 0 0 0.2rem; font-size: 0.95rem; font-weight: 700; color: #0f172a; }
    .tagihan-page__footer-content .price { font-size: 1.25rem; font-weight: 700; color: #2563eb; }
    .tagihan-page__footer-content .price span { font-size: 0.813rem; font-weight: 400; color: #64748b; }
    .tagihan-page__footer-content p { margin: 0.25rem 0 0; font-size: 0.75rem; color: #64748b; }

    /* ================= CSS PANEL MODAL MUNCUL DARI KANAN ================= */
    .modal-backdrop {
        display: none;
        position: fixed;
        top: 0; left: 0; width: 100%; height: 100%;
        background: rgba(15, 23, 42, 0.5);
        z-index: 1000;
        justify-content: flex-end;
        align-items: stretch;
    }
    .modal-backdrop.active { display: flex; }
    .modal-content-box {
        background: #fff;
        width: 100%;
        max-width: 480px;
        height: 100%;
        overflow-y: auto;
        box-shadow: -10px 0 25px rgba(0, 0, 0, 0.15);
        padding: 1.75rem;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        animation: slideInRight 0.25s ease-out;
    }
    @keyframes slideInRight {
        from { transform: translateX(100%); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }
    .modal-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        margin-bottom: 1.25rem;
        padding-bottom: 0.875rem;
        border-bottom: 1px solid #f1f5f9;
    }
    .modal-header-left { display: flex; align-items: center; gap: 0.875rem; }
    .modal-icon-box {
        width: 2.75rem;
        height: 2.75rem;
        background: #eff6ff;
        color: #0284c7;
        border-radius: 0.75rem;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .modal-header h3 { margin: 0; font-size: 1.15rem; font-weight: 700; color: #0f172a; }
    .modal-header p { margin: 0.15rem 0 0; font-size: 0.8rem; color: #64748b; }
    .modal-close {
        background: none;
        border: none;
        color: #94a3b8;
        cursor: pointer;
        font-size: 1.25rem;
        padding: 0.2rem;
    }
    .modal-close:hover { color: #0f172a; }

    .modal-body-scroll { flex-grow: 1; overflow-y: auto; }

    .modal-info-section {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 0.75rem;
        padding: 1rem 1.15rem;
        margin-bottom: 1rem;
    }
    .modal-section-title {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.875rem;
        font-weight: 700;
        color: #1e40af;
        margin-bottom: 0.875rem;
    }
    .modal-info-grid {
        display: grid;
        grid-template-columns: 110px 1fr;
        gap: 0.5rem 1rem;
        font-size: 0.838rem;
    }
    .modal-info-label { color: #64748b; font-weight: 500; }
    .modal-info-value { color: #0f172a; font-weight: 600; }

    .modal-alert {
        background: #eff6ff;
        border: 1px solid #dbeafe;
        border-radius: 0.5rem;
        padding: 0.75rem 1rem;
        display: flex;
        align-items: flex-start;
        gap: 0.625rem;
        margin-bottom: 1.25rem;
        color: #1e40af;
        font-size: 0.781rem;
    }
    .modal-alert svg { flex-shrink: 0; margin-top: 0.05rem; color: #2563eb; }
    .modal-alert span { display: block; font-weight: 600; margin-bottom: 0.05rem; }
    .modal-alert p { margin: 0; color: #3b82f6; }

    .modal-footer {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 0.625rem;
        padding-top: 1rem;
        border-top: 1px solid #f1f5f9;
        margin-top: auto;
    }

    @media (max-width: 1024px) {
        .tagihan-page__filter-grid { grid-template-columns: repeat(2, 1fr); }
        .tagihan-page__warga-filter-grid { grid-template-columns: repeat(2, 1fr); }
        .tagihan-page__manual-grid { grid-template-columns: 1fr; }
        .tagihan-page__bottom-grid { grid-template-columns: 1fr; }
    }
    @media (max-width: 640px) {
        .tagihan-page__header { align-items: flex-start; flex-direction: column; }
        .tagihan-page__filter-grid { grid-template-columns: 1fr; }
        .tagihan-page__warga-filter-grid { grid-template-columns: 1fr; }
        .modal-content-box { max-width: 100%; }
    }
</style>

<div class="tagihan-page">
    @if ($isWarga)
        <div class="warga-mobile-page-heading">
            <div>
                <h2>Data Tagihan</h2>
                <p>Pantau tagihan iuran air dan status pembayaran Anda.</p>
            </div>
        </div>
    @endif

    <!-- Header Halaman -->
    <div class="tagihan-page__header">
        <div>
            <h2>{{ $isWarga ? 'Tagihan Saya' : 'Data Tagihan' }}</h2>
            <p>
                @if ($isPetugas)
                    Kelola tagihan iuran air warga wilayah RT {{ $rtLabel }}
                @elseif ($isWarga)
                    Pantau tagihan iuran air bulanan dan status pembayaran Anda di Desa Cibuntu
                @else
                    Kelola tagihan iuran air warga Desa Cibuntu
                @endif
            </p>
        </div>

        @if ($isPetugas)
            <div class="tagihan-page__rt-pill">
                <i class="fa-solid fa-circle-check"></i>
                <span>Petugas RT {{ $rtLabel }}</span>
            </div>
        @elseif ($isWarga)
            <div class="tagihan-page__rt-pill">
                <i class="fa-solid fa-droplet"></i>
                <span>Warga Desa Cibuntu</span>
            </div>
        @else
            <div class="tagihan-page__header-actions">
                <a href="{{ route('tagihan.create') }}" class="tagihan-page__button">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                    Buat Tagihan
                </a>
                <a href="{{ route('tagihan.generate.form') }}" class="tagihan-page__button tagihan-page__button-secondary">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                    Generate Tagihan Bulanan
                </a>
                @if ($roleLower === 'admin')
                    <a href="{{ route('tagihan.deleted') }}" class="tagihan-page__button tagihan-page__button-secondary">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 0 1 15.36-6.36L21 8"></path><path d="M21 3v5h-5"></path><path d="M21 12a9 9 0 0 1-15.36 6.36L3 16"></path><path d="M3 21v-5h5"></path></svg>
                        Riwayat Hapus
                    </a>
                @endif
            </div>
        @endif
    </div>

    <!-- Statistik Ringkas -->
    @if ($isPetugas)
        <div class="tagihan-page__stats">
            <div class="tagihan-page__stat">
                <div class="tagihan-page__stat-icon blue">
                    <i class="fa-solid fa-users"></i>
                </div>
                <div>
                    <span>Total Tagihan</span>
                    <strong>{{ $totalTagihanVal }}</strong>
                    <small>Warga di RT {{ $rtLabel }}</small>
                </div>
            </div>
            <div class="tagihan-page__stat">
                <div class="tagihan-page__stat-icon green">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
                <div>
                    <span>Sudah Dibayar</span>
                    <strong>{{ $sudahDibayarVal }}</strong>
                    <span class="tagihan-page__pct-badge green">{{ $sudahBayarPct }}% dari total</span>
                </div>
            </div>
            <div class="tagihan-page__stat">
                <div class="tagihan-page__stat-icon red">
                    <i class="fa-solid fa-circle-exclamation"></i>
                </div>
                <div>
                    <span>Belum Dibayar</span>
                    <strong>{{ $belumDibayarVal }}</strong>
                    <span class="tagihan-page__pct-badge red">{{ $belumBayarPct }}% dari total</span>
                </div>
            </div>
            <div class="tagihan-page__stat">
                <div class="tagihan-page__stat-icon blue">
                    <i class="fa-regular fa-calendar"></i>
                </div>
                <div>
                    <span>Periode Aktif</span>
                    <strong style="font-size: 1.2rem; margin-top: 0.35rem;">{{ $periodeAktifLabel }}</strong>
                    <small>Tagihan bulan ini</small>
                </div>
            </div>
        </div>
    @elseif ($isWarga)
        <div class="tagihan-page__stats" style="grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));">
            <div class="tagihan-page__stat">
                <div class="tagihan-page__stat-icon blue">
                    <i class="fa-solid fa-file-invoice"></i>
                </div>
                <div>
                    <span>Total Tagihan Belum Dibayar</span>
                    <strong>Rp {{ number_format((float) $nominalBelumBayarWarga, 0, ',', '.') }}</strong>
                </div>
            </div>
            <div class="tagihan-page__stat">
                <div class="tagihan-page__stat-icon green">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
                <div>
                    <span>Tagihan Lunas</span>
                    <strong>Rp {{ number_format((float) $nominalLunasWarga, 0, ',', '.') }}</strong>
                </div>
            </div>
            <div class="tagihan-page__stat">
                <div class="tagihan-page__stat-icon red">
                    <i class="fa-solid fa-wallet"></i>
                </div>
                <div>
                    <span>Total Tunggakan</span>
                    <strong>Rp {{ number_format((float) $nominalTunggakanWarga, 0, ',', '.') }}</strong>
                </div>
            </div>
        </div>
    @else
        <div class="tagihan-page__stats">
            <div class="tagihan-page__stat">
                <div class="tagihan-page__stat-icon blue">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
                </div>
                <div>
                    <span>Total Tagihan</span>
                    <strong>{{ $totalTagihanVal }} <small>tagihan</small></strong>
                </div>
            </div>
            <div class="tagihan-page__stat">
                <div class="tagihan-page__stat-icon green">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                </div>
                <div>
                    <span>Sudah Dibayar</span>
                    <strong>{{ $sudahDibayarVal }} <small>tagihan</small></strong>
                </div>
            </div>
            <div class="tagihan-page__stat">
                <div class="tagihan-page__stat-icon red">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                </div>
                <div>
                    <span>Belum Dibayar</span>
                    <strong>{{ $belumDibayarVal }} <small>tagihan</small></strong>
                </div>
            </div>
            <div class="tagihan-page__stat">
                <div class="tagihan-page__stat-icon orange">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                </div>
                <div>
                    <span>Terlambat</span>
                    <strong>{{ $terlambatVal }} <small>tagihan</small></strong>
                </div>
            </div>
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" style="margin-bottom: 1.25rem; padding: 0.875rem 1rem; color: #991b1b; background: #fee2e2; border: 1px solid #fecaca; border-radius: 0.5rem; font-size: 0.875rem;">
            <ul style="margin: 0; padding-left: 1.2rem;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($isPetugas)
        <!-- Banner Info Wilayah RT -->
        <div id="petugasInfoBanner" class="tagihan-page__info-banner">
            <div style="display: flex; align-items: center; gap: 0.6rem;">
                <i class="fa-solid fa-circle-info"></i>
                <span>Jika ada warga yang belum memiliki tagihan, Anda dapat membuat tagihan manual untuk wilayah RT ini.</span>
            </div>
            <button type="button" onclick="document.getElementById('petugasInfoBanner').style.display='none'" style="background: none; border: none; color: #1d4ed8; font-size: 1rem; cursor: pointer; padding: 0.15rem 0.35rem;" title="Tutup">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <!-- Form Buat Tagihan Manual (Sesuai Mockup Petugas) -->
        <div class="tagihan-page__manual-card">
            <div style="display: flex; align-items: center; gap: 0.6rem; margin-bottom: 0.25rem;">
                <span style="width: 28px; height: 28px; border-radius: 0.45rem; background: #eff6ff; color: #2563eb; display: inline-flex; align-items: center; justify-content: center;">
                    <i class="fa-solid fa-file-circle-plus"></i>
                </span>
                <strong style="font-size: 1rem; color: #0f172a;">Buat Tagihan Manual</strong>
            </div>
            <p style="margin: 0 0 1rem; font-size: 0.825rem; color: #64748b;">
                Tambahkan tagihan untuk warga yang belum memiliki tagihan pada periode ini.
            </p>

            <form action="{{ route('tagihan.store') }}" method="POST">
                @csrf
                <input type="hidden" name="nominal" value="{{ $tarifNominal }}">

                <div class="tagihan-page__manual-grid">
                    <div>
                        <label for="manualWargaId">Pilih Warga</label>
                        <select id="manualWargaId" name="warga_id" required>
                            <option value="">Pilih warga...</option>
                            @foreach ($wargas ?? [] as $w)
                                <option value="{{ $w->id }}">{{ $w->nama_kepala_keluarga }} ({{ $w->nik }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="manualPeriode">Periode</label>
                        <select id="manualPeriode" name="periode" required>
                            @php
                                $now = \Illuminate\Support\Carbon::now();
                            @endphp
                            @for ($i = -1; $i <= 2; $i++)
                                @php
                                    $dt = $now->copy()->addMonths($i);
                                    $val = $dt->format('Y-m');
                                    $lbl = $dt->translatedFormat('F Y');
                                @endphp
                                <option value="{{ $val }}" @selected($i === 0)>{{ $lbl }}</option>
                            @endfor
                        </select>
                    </div>

                    <div class="tagihan-page__nominal-hint">
                        <i class="fa-solid fa-circle-info" style="margin-top: 0.1rem; flex-shrink: 0;"></i>
                        <span>Nominal tagihan otomatis mengikuti pengaturan admin (Rp{{ number_format($tarifNominal, 0, ',', '.') }} per bulan).</span>
                    </div>
                </div>

                <div style="display: flex; justify-content: center; margin-top: 1.15rem;">
                    <button type="submit" class="tagihan-page__button">
                        <i class="fa-solid fa-plus"></i> Buat Tagihan
                    </button>
                </div>
            </form>
        </div>
    @elseif ($isWarga)
        <!-- Form Filter Warga -->
        <div class="tagihan-page__filters">
            <form action="{{ url()->current() }}" method="GET" class="tagihan-page__warga-filter-grid">
                <div>
                    <label for="warga-bulan">Bulan</label>
                    <select id="warga-bulan" name="bulan">
                        <option value="">Semua Bulan</option>
                        @foreach (['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'] as $index => $bulan)
                            <option value="{{ $index + 1 }}" @selected((int) request('bulan') === $index + 1)>{{ $bulan }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="warga-tahun">Tahun</label>
                    <input id="warga-tahun" type="number" name="tahun" value="{{ request('tahun', date('Y')) }}">
                </div>
                <div>
                    <label for="warga-status">Status</label>
                    <select id="warga-status" name="status">
                        <option value="">Semua Status</option>
                        <option value="lunas" @selected(request('status') === 'lunas')>Lunas</option>
                        <option value="belum_bayar" @selected(request('status') === 'belum_bayar')>Belum Bayar</option>
                        <option value="terlambat" @selected(request('status') === 'terlambat')>Terlambat</option>
                    </select>
                </div>
                <div>
                    <button type="submit">Filter</button>
                </div>
            </form>
        </div>
    @else
        <!-- Form Filter Admin -->
        <div class="tagihan-page__filters">
            <form action="{{ route('tagihan.index') }}" method="GET" class="tagihan-page__filter-grid">
                <div>
                    <label for="filter-bulan">Bulan</label>
                    <select id="filter-bulan" name="bulan">
                        <option value="">Semua Bulan</option>
                        @foreach (['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'] as $index => $bulan)
                            <option value="{{ $index + 1 }}" @selected((int) request('bulan') === $index + 1)>{{ $bulan }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="filter-tahun">Tahun</label>
                    <input id="filter-tahun" type="number" name="tahun" value="{{ request('tahun', date('Y')) }}">
                </div>
                <div>
                    <label for="filter-rt">RT</label>
                    <input id="filter-rt" type="text" name="rt" value="{{ request('rt') }}" placeholder="Semua RT">
                </div>
                <div>
                    <label for="filter-status">Status</label>
                    <select id="filter-status" name="status">
                        <option value="">Semua Status</option>
                        @foreach (['lunas' => 'Lunas', 'belum_bayar' => 'Belum Bayar', 'terlambat' => 'Terlambat'] as $value => $status)
                            <option value="{{ $value }}" @selected(request('status') === $value)>{{ $status }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="filter-search">Cari Warga / NIK</label>
                    <input id="filter-search" type="search" name="search" value="{{ request('search') }}" placeholder="Cari nama warga atau NIK...">
                </div>
                <div>
                    <button type="submit">Filter Data</button>
                </div>
            </form>
        </div>
    @endif

    <!-- Tabel Daftar Tagihan -->
    <div class="tagihan-page__table-panel">
        @if ($isPetugas)
            <div class="tagihan-page__table-header">
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    <i class="fa-solid fa-list-ul" style="color: #2563eb;"></i>
                    <span>Daftar Tagihan</span>
                </div>

                <form action="{{ route('tagihan.index') }}" method="GET" class="tagihan-page__toolbar-inline">
                    <div style="position: relative;">
                        <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari nama warga atau NIK..." style="padding-left: 2rem; width: 220px;">
                        <i class="fa-solid fa-magnifying-glass" style="position: absolute; left: 0.65rem; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: 0.78rem;"></i>
                    </div>

                    <select name="status">
                        <option value="">Semua Status</option>
                        <option value="lunas" @selected(request('status') === 'lunas')>Lunas</option>
                        <option value="belum_bayar" @selected(request('status') === 'belum_bayar')>Belum Bayar</option>
                    </select>

                    <button type="submit" class="tagihan-page__button" style="padding: 0.45rem 0.85rem; font-size: 0.813rem;">
                        <i class="fa-solid fa-filter"></i> Filter
                    </button>
                </form>
            </div>

            <div class="tagihan-page__table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Kepala Keluarga</th>
                            <th>NIK</th>
                            <th>Periode</th>
                            <th>Nominal</th>
                            <th>Status</th>
                            <th style="text-align: center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($tagihanCollection as $item)
                            @php
                                $isLunas = strtolower((string) $item->status) === 'lunas';
                                $statusClass = $isLunas ? 'badge-lunas' : 'badge-belum';
                            @endphp
                            <tr>
                                <td>{{ $tagihanBaseNo + $loop->index }}</td>
                                <td style="font-weight: 600; color: #0f172a;">{{ $item->warga->nama_kepala_keluarga ?? '-' }}</td>
                                <td>{{ $item->warga->nik ?? '-' }}</td>
                                <td>{{ $item->bulan_label }} {{ $item->tahun }}</td>
                                <td style="font-weight: 600;">Rp{{ number_format($item->nominal, 0, ',', '.') }}</td>
                                <td>
                                    <span class="badge {{ $statusClass }}">
                                        <i class="fa-solid {{ $isLunas ? 'fa-circle-check' : 'fa-circle-exclamation' }}" style="margin-right: 0.35rem;"></i>
                                        {{ $isLunas ? 'Lunas' : 'Belum Bayar' }}
                                    </span>
                                </td>
                                <td style="text-align: center;">
                                                    <div class="tagihan-page__actions">
                                                    @if (! $isLunas)
                                                        <a href="{{ route('pembayaran.index', ['warga_id' => $item->warga_id, 'tagihan_id' => $item->id]) }}" class="btn-detail-pill tagihan-page__pay-action">
                                                            <i class="fa-solid fa-money-bill-wave"></i> Catat Bayar
                                                        </a>
                                                    @endif
                                                    <button type="button" class="btn-detail-pill" onclick="openDetailModal({
                                        nama: '{{ addslashes($item->warga->nama_kepala_keluarga ?? '-') }}',
                                        nik: '{{ addslashes($item->warga->nik ?? '-') }}',
                                        rt: '{{ addslashes($item->warga->rt ?? '-') }}',
                                        rw: '{{ addslashes($item->warga->rw ?? '-') }}',
                                        hp: '{{ addslashes($item->warga->no_hp ?? '-') }}',
                                        bulan: '{{ addslashes($item->bulan_label) }}',
                                        tahun: '{{ addslashes($item->tahun) }}',
                                        nominal: 'Rp {{ number_format($item->nominal, 0, ',', '.') }}',
                                        jatuh_tempo: '{{ $item->jatuh_tempo ? \Illuminate\Support\Carbon::parse($item->jatuh_tempo)->translatedFormat('d M Y') : '-' }}',
                                        status: '{{ addslashes($item->status) }}',
                                        statusClass: '{{ $statusClass }}',
                                        keterangan: '{{ addslashes($item->keterangan ?? '-') }}',
                                        editUrl: ''
                                    })">
                                        <i class="fa-regular fa-eye"></i> Detail
                                    </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="tagihan-page__empty">Belum ada data tagihan yang tersedia.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="tagihan-page__table-footer">
                <div>
                    Menampilkan {{ $isTagihanPaginated ? ($tagihanCollection->firstItem() ?? 0) : ($tagihanCollection->count() > 0 ? 1 : 0) }}
                    &ndash; {{ $isTagihanPaginated ? ($tagihanCollection->lastItem() ?? 0) : $tagihanCollection->count() }}
                    dari {{ $totalTagihanVal }} data
                </div>

                @if ($isTagihanPaginated && $tagihanCollection->hasPages())
                    <div class="tagihan-page__pager-nav" aria-label="Navigasi Halaman Tagihan">
                        @if ($tagihanCollection->onFirstPage())
                            <span class="tagihan-page__pager-btn disabled" aria-disabled="true">&lsaquo;</span>
                        @else
                            <a href="{{ $tagihanCollection->previousPageUrl() }}" class="tagihan-page__pager-btn">&lsaquo;</a>
                        @endif

                        @for ($page = 1; $page <= $tagihanCollection->lastPage(); $page++)
                            @if ($page === $tagihanCollection->currentPage())
                                <span class="tagihan-page__pager-btn" style="background: #2563eb; border-color: #2563eb; color: #fff;">{{ $page }}</span>
                            @else
                                <a href="{{ $tagihanCollection->url($page) }}" class="tagihan-page__pager-btn">{{ $page }}</a>
                            @endif
                        @endfor

                        @if ($tagihanCollection->hasMorePages())
                            <a href="{{ $tagihanCollection->nextPageUrl() }}" class="tagihan-page__pager-btn">&rsaquo;</a>
                        @else
                            <span class="tagihan-page__pager-btn disabled" aria-disabled="true">&rsaquo;</span>
                        @endif
                    </div>
                @endif
            </div>
        @elseif ($isWarga)
            <div class="tagihan-page__table-header">
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    <i class="fa-solid fa-file-invoice" style="color: #2563eb;"></i>
                    <span>Daftar Tagihan Saya</span>
                </div>
            </div>

            <div class="tagihan-page__table-wrap warga-desktop-bill-table">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Periode</th>
                            <th>Nominal</th>
                            <th>Jatuh Tempo</th>
                            <th>Status</th>
                            <th style="text-align: center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($tagihanCollection as $item)
                            @php
                                $stLower = strtolower((string) $item->status);
                                $isLunas = $stLower === 'lunas';
                                $statusClass = match($stLower) {
                                    'lunas' => 'badge-lunas',
                                    'terlambat' => 'badge-terlambat',
                                    default => 'badge-belum',
                                };
                                $statusLabel = $isLunas ? 'Lunas' : ($stLower === 'terlambat' ? 'Terlambat' : 'Belum Bayar');
                            @endphp
                            <tr>
                                <td>{{ $tagihanBaseNo + $loop->index }}</td>
                                <td style="font-weight: 600; color: #0f172a;">{{ $item->bulan_label }} {{ $item->tahun }}</td>
                                <td style="font-weight: 600;">Rp {{ number_format($item->nominal, 0, ',', '.') }}</td>
                                <td>{{ $item->jatuh_tempo ? \Illuminate\Support\Carbon::parse($item->jatuh_tempo)->translatedFormat('d M Y') : '-' }}</td>
                                <td>
                                    <span class="badge {{ $statusClass }}">{{ $statusLabel }}</span>
                                </td>
                                <td style="text-align: center;">
                                    <div class="tagihan-page__actions">
                                    @if (! $isLunas)
                                        <a href="{{ route('pembayaran.create', ['tagihan_id' => $item->id]) }}" class="btn-detail-pill tagihan-page__pay-action">
                                            <i class="fa-solid fa-credit-card"></i> Bayar
                                        </a>
                                    @endif
                                    <button type="button" class="btn-detail-pill" onclick="openDetailModal({
                                        nama: '{{ addslashes($item->warga->nama_kepala_keluarga ?? (auth()->user()?->name ?? '-')) }}',
                                        nik: '{{ addslashes($item->warga->nik ?? '-') }}',
                                        rt: '{{ addslashes($item->warga->rt ?? '-') }}',
                                        rw: '{{ addslashes($item->warga->rw ?? '-') }}',
                                        hp: '{{ addslashes($item->warga->no_hp ?? '-') }}',
                                        bulan: '{{ addslashes($item->bulan_label) }}',
                                        tahun: '{{ addslashes($item->tahun) }}',
                                        nominal: 'Rp {{ number_format($item->nominal, 0, ',', '.') }}',
                                        jatuh_tempo: '{{ $item->jatuh_tempo ? \Illuminate\Support\Carbon::parse($item->jatuh_tempo)->translatedFormat('d M Y') : '-' }}',
                                        status: '{{ addslashes($statusLabel) }}',
                                        statusClass: '{{ $statusClass }}',
                                        keterangan: '{{ addslashes($item->keterangan ?? '-') }}',
                                        editUrl: ''
                                    })">
                                        <i class="fa-regular fa-eye"></i> Detail
                                    </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="tagihan-page__empty">Belum ada data tagihan untuk akun Anda.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="warga-mobile-bill-list">
                @forelse ($tagihanCollection as $item)
                    @php
                        $stLower = strtolower((string) $item->status);
                        $isLunas = $stLower === 'lunas';
                        $statusClass = match($stLower) {
                            'lunas' => 'badge-lunas',
                            'terlambat' => 'badge-terlambat',
                            default => 'badge-belum',
                        };
                        $statusLabel = $isLunas ? 'Lunas' : ($stLower === 'terlambat' ? 'Terlambat' : 'Belum Bayar');
                        $jatuhTempoLabel = $item->jatuh_tempo
                            ? \Illuminate\Support\Carbon::parse($item->jatuh_tempo)->translatedFormat('d M Y')
                            : '-';
                        $detailData = [
                            'nama' => $item->warga->nama_kepala_keluarga ?? (auth()->user()?->name ?? '-'),
                            'nik' => $item->warga->nik ?? '-',
                            'rt' => $item->warga->rt ?? '-',
                            'rw' => $item->warga->rw ?? '-',
                            'hp' => $item->warga->no_hp ?? '-',
                            'bulan' => $item->bulan_label,
                            'tahun' => $item->tahun,
                            'nominal' => 'Rp ' . number_format($item->nominal, 0, ',', '.'),
                            'jatuh_tempo' => $jatuhTempoLabel,
                            'status' => $statusLabel,
                            'statusClass' => $statusClass,
                            'keterangan' => $item->keterangan ?? '-',
                            'editUrl' => '',
                        ];
                    @endphp
                    <article class="warga-mobile-bill-card">
                        <div class="warga-mobile-bill-head">
                            <span class="warga-mobile-bill-number">Tagihan #{{ $item->id }}</span>
                            <span class="badge {{ $statusClass }}">{{ $statusLabel }}</span>
                        </div>
                        <div class="warga-mobile-bill-period">{{ $item->bulan_label }} {{ $item->tahun }}</div>
                        <div class="warga-mobile-bill-row">
                            <div class="warga-mobile-bill-field">
                                <span>Nominal</span>
                                <strong class="warga-mobile-bill-amount">Rp {{ number_format($item->nominal, 0, ',', '.') }}</strong>
                            </div>
                            <div class="warga-mobile-bill-field">
                                <span>Jatuh tempo</span>
                                <strong>{{ $jatuhTempoLabel }}</strong>
                            </div>
                        </div>
                        <div class="warga-mobile-bill-actions">
                            @unless ($isLunas)
                                <a href="{{ route('pembayaran.create', ['tagihan_id' => $item->id]) }}" class="warga-mobile-bill-pay">
                                    <i class="fa-solid fa-credit-card"></i> Bayar
                                </a>
                            @endunless
                            <button type="button" class="warga-mobile-bill-detail" onclick='openDetailModal(@json($detailData))'>
                                <i class="fa-regular fa-eye"></i> Detail
                            </button>
                        </div>
                    </article>
                @empty
                    <div class="warga-mobile-empty">Belum ada data tagihan untuk akun Anda.</div>
                @endforelse
            </div>

            <div class="tagihan-page__table-footer">
                <div>
                    Menampilkan {{ $isTagihanPaginated ? ($tagihanCollection->firstItem() ?? 0) : ($tagihanCollection->count() > 0 ? 1 : 0) }}
                    &ndash; {{ $isTagihanPaginated ? ($tagihanCollection->lastItem() ?? 0) : $tagihanCollection->count() }}
                    dari {{ $totalTagihanVal }} tagihan
                </div>

                @if ($isTagihanPaginated && $tagihanCollection->hasPages())
                    <div class="tagihan-page__pager-nav">
                        @if ($tagihanCollection->onFirstPage())
                            <span class="tagihan-page__pager-btn disabled" aria-disabled="true">&lsaquo;</span>
                        @else
                            <a href="{{ $tagihanCollection->previousPageUrl() }}" class="tagihan-page__pager-btn">&lsaquo;</a>
                        @endif

                        <span class="tagihan-page__pager-info">
                            Hal {{ $tagihanCollection->currentPage() }} / {{ $tagihanCollection->lastPage() }}
                        </span>

                        @if ($tagihanCollection->hasMorePages())
                            <a href="{{ $tagihanCollection->nextPageUrl() }}" class="tagihan-page__pager-btn">&rsaquo;</a>
                        @else
                            <span class="tagihan-page__pager-btn disabled" aria-disabled="true">&rsaquo;</span>
                        @endif
                    </div>
                @endif
            </div>

            <!-- Footer Kartu Tarif Warga -->
            <div class="tagihan-page__footer-card">
                <div class="tagihan-page__footer-icon">
                    <i class="fa-solid fa-droplet"></i>
                </div>
                <div class="tagihan-page__footer-content">
                    <h4>Informasi Tarif Iuran Air</h4>
                    <div class="price">Rp {{ number_format((float) $tarifWargaNominal, 0, ',', '.') }} <span>/ bulan</span></div>
                    <p>Terima kasih atas kepatuhan Anda dalam membayar iuran air Desa Cibuntu.</p>
                </div>
            </div>
        @else
            <div class="tagihan-page__table-header">
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: #2563eb;"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
                    <span>Daftar Tagihan</span>
                </div>
            </div>

            <form id="bulkWaForm" action="{{ route('tagihan.kirim-wa.massal') }}" method="POST">
                @csrf
                <div class="tagihan-page__wa-bar">
                    <div style="font-size: 0.84rem; color: #1e40af; font-weight: 500;">
                        Kirim notifikasi WhatsApp untuk warga yang memiliki tagihan belum bayar atau terlambat.
                    </div>
                    <div style="display: flex; align-items: center; gap: 0.75rem;">
                        <label style="display: inline-flex; align-items: center; gap: 0.35rem; font-size: 0.84rem; color: #1e3a8a; font-weight: 600; cursor: pointer; margin: 0;">
                            <input type="checkbox" id="checkAllTagihan"> Pilih Semua
                        </label>
                        <button type="submit" class="tagihan-page__button" style="padding: 0.45rem 0.875rem; font-size: 0.813rem;">
                            Kirim Notifikasi WA (Terpilih)
                        </button>
                    </div>
                </div>
            </form>

            <div class="tagihan-page__table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th style="width: 36px;"><span style="position:absolute;width:1px;height:1px;overflow:hidden;">Pilih</span></th>
                            <th>No</th>
                            <th>Nama Kepala Keluarga</th>
                            <th>NIK</th>
                            <th>RT/RW</th>
                            <th>Periode</th>
                            <th>Nominal</th>
                            <th>Jatuh Tempo</th>
                            <th>Status</th>
                            <th style="text-align: center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($tagihanCollection as $item)
                            <tr>
                                <td>
                                    <input type="checkbox"
                                           name="tagihan_ids[]"
                                           value="{{ $item->id }}"
                                           data-status="{{ strtolower($item->status) }}"
                                           form="bulkWaForm"
                                           class="row-tagihan-checkbox">
                                </td>
                                <td>{{ $tagihanBaseNo + $loop->index }}</td>
                                <td style="font-weight: 600; color: #0f172a;">{{ $item->warga->nama_kepala_keluarga ?? '-' }}</td>
                                <td>{{ $item->warga->nik ?? '-' }}</td>
                                <td>{{ $item->warga->rt ?? '-' }}/{{ $item->warga->rw ?? '-' }}</td>
                                <td>{{ $item->bulan_label }} {{ $item->tahun }}</td>
                                <td style="font-weight: 600;">Rp {{ number_format($item->nominal, 0, ',', '.') }}</td>
                                <td>{{ $item->jatuh_tempo ? \Illuminate\Support\Carbon::parse($item->jatuh_tempo)->translatedFormat('d M Y') : '-' }}</td>
                                <td>
                                    @php
                                        $statusClass = match(strtolower($item->status)) {
                                            'lunas' => 'badge-lunas',
                                            'terlambat' => 'badge-terlambat',
                                            default => 'badge-belum',
                                        };
                                    @endphp
                                    <span class="badge {{ $statusClass }}">{{ $item->status }}</span>
                                </td>
                                <td>
                                    <div class="tagihan-page__actions" style="justify-content: center;">
                                        <form action="{{ route('tagihan.kirim-wa', $item->id) }}" method="POST" style="display:inline; margin:0;">
                                            @csrf
                                            <button type="submit" class="btn-action wa" title="Kirim Pengingat WA">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>
                                            </button>
                                        </form>

                                        <button type="button" class="btn-action view" title="Lihat Detail" onclick="openDetailModal({
                                            nama: '{{ addslashes($item->warga->nama_kepala_keluarga ?? '-') }}',
                                            nik: '{{ addslashes($item->warga->nik ?? '-') }}',
                                            rt: '{{ addslashes($item->warga->rt ?? '-') }}',
                                            rw: '{{ addslashes($item->warga->rw ?? '-') }}',
                                            hp: '{{ addslashes($item->warga->no_hp ?? '-') }}',
                                            bulan: '{{ addslashes($item->bulan_label) }}',
                                            tahun: '{{ addslashes($item->tahun) }}',
                                            nominal: 'Rp {{ number_format($item->nominal, 0, ',', '.') }}',
                                            jatuh_tempo: '{{ $item->jatuh_tempo ? \Illuminate\Support\Carbon::parse($item->jatuh_tempo)->translatedFormat('d M Y') : '-' }}',
                                            status: '{{ addslashes($item->status) }}',
                                            statusClass: '{{ $statusClass }}',
                                            keterangan: '{{ addslashes($item->keterangan ?? '-') }}',
                                            editUrl: '{{ route('tagihan.edit', $item->id) }}'
                                        })">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                        </button>

                                        <a href="{{ route('tagihan.edit', $item->id) }}" class="btn-action edit" title="Edit Tagihan">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                        </a>

                                        @if ($roleLower === 'admin')
                                            <button
                                                type="button"
                                                class="btn-action delete"
                                                title="Hapus Tagihan"
                                                data-delete-url="{{ route('tagihan.destroy', $item->id) }}"
                                                onclick="openDeleteModal(this.dataset.deleteUrl)"
                                            >
                                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="tagihan-page__empty">Belum ada data tagihan yang tersedia.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="tagihan-page__table-footer">
                <div>
                    Menampilkan {{ $isTagihanPaginated ? ($tagihanCollection->firstItem() ?? 0) : ($tagihanCollection->count() > 0 ? 1 : 0) }}
                    &ndash; {{ $isTagihanPaginated ? ($tagihanCollection->lastItem() ?? 0) : $tagihanCollection->count() }}
                    dari {{ $totalTagihanVal }} data tagihan warga Desa Cibuntu
                </div>

                @if ($isTagihanPaginated && $tagihanCollection->hasPages())
                    <div class="tagihan-page__pager-nav" aria-label="Navigasi Halaman Tagihan">
                        @if ($tagihanCollection->onFirstPage())
                            <span class="tagihan-page__pager-btn disabled" aria-disabled="true" title="Halaman Sebelumnya">&lsaquo;</span>
                        @else
                            <a href="{{ $tagihanCollection->previousPageUrl() }}" class="tagihan-page__pager-btn" title="Halaman Sebelumnya">&lsaquo;</a>
                        @endif

                        <span class="tagihan-page__pager-info">
                            Hal {{ $tagihanCollection->currentPage() }} / {{ $tagihanCollection->lastPage() }}
                        </span>

                        @if ($tagihanCollection->hasMorePages())
                            <a href="{{ $tagihanCollection->nextPageUrl() }}" class="tagihan-page__pager-btn" title="Halaman Berikutnya">&rsaquo;</a>
                        @else
                            <span class="tagihan-page__pager-btn disabled" aria-disabled="true" title="Halaman Berikutnya">&rsaquo;</span>
                        @endif
                    </div>
                @endif
            </div>
        @endif
    </div>

    @if (! $isPetugas && ! $isWarga)
        <!-- Bagian Bawah: 2 Tab (Riwayat & Statistik) + Kartu Status & Panduan WA -->
        <div class="tagihan-page__bottom-grid">
            <div class="tagihan-page__table-panel" style="margin-bottom: 0;">
                <div style="display: flex; gap: 1.5rem; padding: 0.875rem 1.25rem; border-bottom: 1px solid #e2e8f0;">
                    <button type="button" id="tabBtnRiwayat" class="tagihan-page__tab-btn active" onclick="switchWaTab('riwayat')">
                        Riwayat Pengiriman Notifikasi
                    </button>
                    <button type="button" id="tabBtnStatistik" class="tagihan-page__tab-btn" onclick="switchWaTab('statistik')">
                        Statistik Notifikasi
                    </button>
                </div>

                <div id="tabPanelRiwayat" class="tagihan-page__table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Tanggal Kirim</th>
                                <th>Penerima</th>
                                <th>Periode</th>
                                <th>Pesan Singkat</th>
                                <th>Status</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($riwayatNotifikasi ?? [] as $log)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $log->dikirim_pada ? $log->dikirim_pada->format('d M Y H:i') : '-' }}</td>
                                    <td style="font-weight: 600;">{{ $log->nama_penerima }}</td>
                                    <td>{{ $log->periode }}</td>
                                    <td>{{ $log->pesan_singkat }}</td>
                                    <td>
                                        <span class="badge {{ $log->status === 'terkirim' ? 'badge-lunas' : 'badge-terlambat' }}">
                                            {{ ucfirst($log->status) }}
                                        </span>
                                    </td>
                                    <td>{{ $log->keterangan ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="tagihan-page__empty">Belum ada riwayat pengiriman notifikasi WA.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div id="tabPanelStatistik" style="display: none; padding: 1.25rem;">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 0.875rem;">
                        <div style="padding: 0.875rem; border: 1px solid #e2e8f0; border-radius: 0.5rem; background: #f8fafc;">
                            <span style="font-size: 0.75rem; color: #64748b; display: block;">Total Terkirim</span>
                            <strong style="font-size: 1.35rem; color: #059669;">{{ $statistikNotifikasi['total_terkirim'] ?? 0 }}</strong>
                        </div>
                        <div style="padding: 0.875rem; border: 1px solid #e2e8f0; border-radius: 0.5rem; background: #f8fafc;">
                            <span style="font-size: 0.75rem; color: #64748b; display: block;">Gagal Kirim</span>
                            <strong style="font-size: 1.35rem; color: #dc2626;">{{ $statistikNotifikasi['total_gagal'] ?? 0 }}</strong>
                        </div>
                        <div style="padding: 0.875rem; border: 1px solid #e2e8f0; border-radius: 0.5rem; background: #f8fafc;">
                            <span style="font-size: 0.75rem; color: #64748b; display: block;">Total Dicatat</span>
                            <strong style="font-size: 1.35rem; color: #2563eb;">{{ $statistikNotifikasi['total_log'] ?? 0 }}</strong>
                        </div>
                    </div>
                </div>
            </div>

            @php $waAktif = config('services.fonnte.enabled', true) && filled(config('services.fonnte.token')); @endphp
            <div class="tagihan-page__table-panel" style="margin-bottom: 0; padding: 1.15rem 1.25rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.875rem;">
                    <strong style="font-size: 0.95rem; color: #0f172a;">Status &amp; Panduan Notifikasi WhatsApp</strong>
                    <span class="badge {{ $waAktif ? 'badge-lunas' : 'badge-terlambat' }}">
                        {{ $waAktif ? 'Terhubung' : 'Nonaktif' }}
                    </span>
                </div>
                <div style="font-size: 0.813rem; color: #475569; margin-bottom: 0.875rem;">
                    <div>Format Nomor: <strong style="color: #0f172a;">62xxxxxxxxxx</strong></div>
                    <div style="margin-top: 0.25rem;">Gateway: <strong style="color: #0f172a;">Fonnte API</strong></div>
                </div>
                <div style="background: #f0f9ff; border: 1px solid #bae6fd; border-radius: 0.5rem; padding: 0.75rem 0.875rem; font-size: 0.781rem; color: #0369a1;">
                    <div style="font-weight: 700; margin-bottom: 0.35rem;">Panduan Singkat</div>
                    <ul style="margin: 0; padding-left: 1.1rem; line-height: 1.55;">
                        <li>Gunakan format nomor aktif WhatsApp (08... / 62...).</li>
                        <li>Kirim bertahap saat pengiriman massal/terpilih.</li>
                        <li>Pantau hasil pengiriman di tab Riwayat &amp; Statistik.</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Footer Kartu Tarif -->
        <div class="tagihan-page__footer-card">
            <div class="tagihan-page__footer-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"></path></svg>
            </div>
            <div class="tagihan-page__footer-content">
                <h4>Informasi Tarif Iuran Air</h4>
                <div class="price">Rp {{ number_format((float) $tarifNominal, 0, ',', '.') }} <span>/ bulan / KK</span></div>
                <p>Tarif dapat diubah melalui menu Pengaturan oleh pengguna yang memiliki hak akses.</p>
            </div>
        </div>
    @endif
</div>

@if ($roleLower === 'admin')
    <div id="deleteConfirmModal" class="modal-backdrop" onclick="closeDeleteModal(event)">
        <div class="modal-content-box" onclick="event.stopPropagation()">
            <div>
                <div class="modal-header">
                    <div class="modal-header-left">
                        <div class="modal-icon-box">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                        </div>
                        <div>
                            <h3>Konfirmasi Hapus Tagihan</h3>
                            <p>Tagihan akan dipindahkan ke Riwayat Hapus.</p>
                        </div>
                    </div>
                    <button type="button" class="modal-close" onclick="closeDeleteModal()" title="Tutup">&times;</button>
                </div>

                <form id="deleteTagihanForm" method="POST" class="modal-body-scroll">
                    @csrf
                    @method('DELETE')
                    <div class="modal-info-section">
                        <label for="deletion_reason" style="display:block; margin-bottom:0.5rem; color:#0f172a; font-size:0.875rem; font-weight:700;">
                            Alasan Penghapusan <span style="color:#dc2626;">*</span>
                        </label>
                        <textarea
                            id="deletion_reason"
                            name="deletion_reason"
                            rows="4"
                            maxlength="1000"
                            required
                            placeholder="Contoh: Salah input, data ganda, kesalahan periode tagihan, atau data tidak sesuai."
                            style="width:100%; padding:0.65rem 0.75rem; border:1px solid #cbd5e1; border-radius:0.5rem; color:#0f172a; font:inherit; resize:vertical;"
                        ></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn-action" style="padding:0.5rem 1rem; width:auto; background:#fff; border:1px solid #cbd5e1; color:#475569; font-weight:600; font-size:0.838rem; border-radius:0.5rem;" onclick="closeDeleteModal()">
                            Batal
                        </button>
                        <button type="submit" class="tagihan-page__button" style="border:0; cursor:pointer;">
                            Hapus Tagihan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endif

<!-- ================= PANEL SAMPING (DRAWER) DETAIL TAGIHAN DARI KANAN ================= -->
<div id="detailModal" class="modal-backdrop" onclick="closeDetailModal(event)">
    <div class="modal-content-box" onclick="event.stopPropagation()">
        <div>
            <div class="modal-header">
                <div class="modal-header-left">
                    <div class="modal-icon-box">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                    </div>
                    <div>
                        <h3>Detail Tagihan</h3>
                        <p>Informasi lengkap tagihan iuran air warga</p>
                    </div>
                </div>
                <button type="button" class="modal-close" onclick="closeModal()" title="Tutup">&times;</button>
            </div>

            <div class="modal-body-scroll">
                <div class="modal-info-section">
                    <div class="modal-section-title">
                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                        Data Warga
                    </div>
                    <div class="modal-info-grid">
                        <div class="modal-info-label">Nama</div>
                        <div class="modal-info-value" id="modal-nama">-</div>

                        <div class="modal-info-label">NIK</div>
                        <div class="modal-info-value" id="modal-nik">-</div>

                        <div class="modal-info-label">Alamat</div>
                        <div class="modal-info-value" id="modal-alamat">-</div>

                        <div class="modal-info-label">No. HP</div>
                        <div class="modal-info-value" id="modal-hp">-</div>
                    </div>
                </div>

                <div class="modal-info-section">
                    <div class="modal-section-title">
                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
                        Informasi Tagihan
                    </div>
                    <div class="modal-info-grid">
                        <div class="modal-info-label">Bulan</div>
                        <div class="modal-info-value" id="modal-bulan">-</div>

                        <div class="modal-info-label">Tahun</div>
                        <div class="modal-info-value" id="modal-tahun">-</div>

                        <div class="modal-info-label">Nominal</div>
                        <div class="modal-info-value" id="modal-nominal">-</div>

                        <div class="modal-info-label">Jatuh Tempo</div>
                        <div class="modal-info-value" id="modal-jatuh-tempo">-</div>

                        <div class="modal-info-label">Status</div>
                        <div class="modal-info-value">
                            <span id="modal-status-badge" class="badge">-</span>
                        </div>

                        <div class="modal-info-label">Keterangan</div>
                        <div class="modal-info-value" id="modal-keterangan" style="font-weight: 400; color: #475569;">-</div>
                    </div>
                </div>

                <div id="modal-alert-box" class="modal-alert" style="display: none;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                    <div>
                        <span>Tagihan ini sudah melewati tanggal jatuh tempo.</span>
                        <p>Silakan lakukan pembayaran atau hubungi petugas untuk informasi lebih lanjut.</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal-footer">
            <button type="button" class="btn-action" style="padding: 0.5rem 1rem; width: auto; background: #fff; border: 1px solid #cbd5e1; color: #475569; font-weight: 600; font-size: 0.838rem; border-radius: 0.5rem;" onclick="closeModal()">
                Tutup
            </button>
            @if (! $isPetugas && ! $isWarga)
                <a href="#" id="modal-edit-btn" class="tagihan-page__button" style="padding: 0.5rem 1rem; font-size: 0.838rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                    Edit Tagihan
                </a>
            @endif
        </div>
    </div>
</div>

<script>
    function openDeleteModal(action) {
        const form = document.getElementById('deleteTagihanForm');
        const modal = document.getElementById('deleteConfirmModal');

        if (!form || !modal) return;

        form.action = action;
        form.reset();
        modal.classList.add('active');
        document.getElementById('deletion_reason').focus();
    }

    function closeDeleteModal(event) {
        const modal = document.getElementById('deleteConfirmModal');

        if (!modal || (event && event.target !== modal)) return;

        modal.classList.remove('active');
    }

    function openDetailModal(data) {
        document.getElementById('modal-nama').textContent = data.nama;
        document.getElementById('modal-nik').textContent = data.nik;
        document.getElementById('modal-alamat').textContent = 'Kp. Cibuntu RT ' + data.rt + ' / RW ' + data.rw;
        document.getElementById('modal-hp').textContent = data.hp;
        document.getElementById('modal-bulan').textContent = data.bulan;
        document.getElementById('modal-tahun').textContent = data.tahun;
        document.getElementById('modal-nominal').textContent = data.nominal;
        document.getElementById('modal-jatuh-tempo').textContent = data.jatuh_tempo;
        document.getElementById('modal-keterangan').textContent = data.keterangan;

        const badge = document.getElementById('modal-status-badge');
        badge.textContent = data.status;
        badge.className = 'badge ' + data.statusClass;

        const alertBox = document.getElementById('modal-alert-box');
        alertBox.style.display = data.status.toLowerCase() === 'terlambat' ? 'flex' : 'none';

        const editBtn = document.getElementById('modal-edit-btn');
        if (editBtn) {
            if (data.editUrl) {
                editBtn.style.display = 'inline-flex';
                editBtn.href = data.editUrl;
            } else {
                editBtn.style.display = 'none';
            }
        }

        document.getElementById('detailModal').classList.add('active');
    }

    function closeModal() {
        document.getElementById('detailModal').classList.remove('active');
    }

    function closeDetailModal(event) {
        if (event.target === document.getElementById('detailModal')) {
            closeModal();
        }
    }

    document.getElementById('checkAllTagihan')?.addEventListener('change', function () {
        const shouldCheck = this.checked;
        document.querySelectorAll('.row-tagihan-checkbox').forEach(cb => {
            const status = (cb.dataset.status || '').toLowerCase();
            if (status === 'belum_bayar' || status === 'terlambat') {
                cb.checked = shouldCheck;
            } else {
                cb.checked = false;
            }
        });
    });

    function switchWaTab(tab) {
        const isRiwayat = tab === 'riwayat';
        const panelRiwayat = document.getElementById('tabPanelRiwayat');
        const panelStatistik = document.getElementById('tabPanelStatistik');
        if (panelRiwayat && panelStatistik) {
            panelRiwayat.style.display = isRiwayat ? '' : 'none';
            panelStatistik.style.display = isRiwayat ? 'none' : '';
            document.getElementById('tabBtnRiwayat')?.classList.toggle('active', isRiwayat);
            document.getElementById('tabBtnStatistik')?.classList.toggle('active', !isRiwayat);
        }
    }
</script>
@endsection