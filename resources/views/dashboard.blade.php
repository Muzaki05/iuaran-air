@extends('layouts.app')

@section('title', 'Dashboard')
@section('subtitle', ($isPetugas ?? false)
    ? 'Wilayah RT ' . ($petugasRt ?? '-') . ' • Desa Cibuntu'
    : 'Sistem Informasi Penagihan dan Pembayaran Iuran Air Desa Cibuntu')

@section('content')
    <style>
        .sipada-dash {
            width: 100%;
            color: #0f172a;
        }
        .sipada-card {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
        }

        /* Header Petugas RT */
        .petugas-top-banner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            padding: 18px 22px;
            margin-bottom: 18px;
        }
        .petugas-top-banner h3 {
            margin: 0;
            font-size: 20px;
            font-weight: 700;
            color: #0f172a;
        }
        .petugas-top-banner p {
            margin: 3px 0 0;
            font-size: 13px;
            color: #64748b;
        }
        .petugas-date-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 8px 14px;
            font-size: 13px;
            font-weight: 600;
            color: #334155;
        }

        /* 4 Kartu KPI Membentang Penuh */
        .kpi-row-4 {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 18px;
        }
        .kpi-box {
            padding: 18px 20px 14px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .kpi-main {
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .kpi-badge-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 19px;
            font-weight: 700;
            flex-shrink: 0;
        }
        .kpi-title {
            font-size: 13px;
            font-weight: 600;
            color: #64748b;
        }
        .kpi-num {
            font-size: 23px;
            font-weight: 800;
            color: #0f172a;
            line-height: 1.2;
            margin-top: 2px;
        }
        .kpi-desc {
            font-size: 12px;
            color: #64748b;
            margin-top: 3px;
        }
        .kpi-foot {
            margin-top: 12px;
            padding-top: 10px;
            border-top: 1px solid #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 12px;
        }
        .kpi-foot a {
            color: #64748b;
            text-decoration: none;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
        }
        .kpi-foot a:hover {
            color: #2563eb;
        }

        /* Baris Tengah Admin: 3 Kolom Sejajar */
        .admin-mid-3 {
            display: grid;
            grid-template-columns: minmax(0, 1.45fr) minmax(0, 1fr) minmax(0, 1.05fr);
            gap: 18px;
            margin-bottom: 18px;
            align-items: stretch;
        }

        /* Baris Bawah Admin: 2 Kolom Sejajar (Kiri Lebar, Kanan Panel) */
        .admin-bot-2 {
            display: grid;
            grid-template-columns: minmax(0, 2.05fr) minmax(0, 1fr);
            gap: 18px;
            align-items: start;
        }

        /* Grid Petugas RT: 2 Kolom */
        .petugas-bot-2 {
            display: grid;
            grid-template-columns: minmax(0, 2.05fr) minmax(0, 1fr);
            gap: 18px;
            align-items: start;
        }

        .panel-pad {
            padding: 18px 20px;
        }
        .panel-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 14px;
        }
        .panel-head h4 {
            margin: 0;
            font-size: 15px;
            font-weight: 700;
            color: #0f172a;
        }
        .panel-link {
            font-size: 12px;
            font-weight: 600;
            color: #2563eb;
            text-decoration: none;
        }
        .panel-link:hover {
            text-decoration: underline;
        }

        /* Grafik Bar */
        .chart-bars-wrap {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 12px;
            align-items: end;
            height: 170px;
            padding: 12px 6px 8px;
            border-bottom: 1px solid #e2e8f0;
        }
        .chart-col {
            height: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-end;
            gap: 6px;
        }
        .chart-pair {
            display: flex;
            align-items: flex-end;
            justify-content: center;
            gap: 5px;
            height: 132px;
            width: 100%;
        }
        .bar-blue {
            width: 16px;
            min-height: 4px;
            background: #2563eb;
            border-radius: 4px 4px 0 0;
        }
        .bar-red {
            width: 16px;
            min-height: 4px;
            background: #ef4444;
            border-radius: 4px 4px 0 0;
        }
        .chart-label {
            font-size: 11px;
            color: #64748b;
            font-weight: 500;
        }
        .chart-legend {
            display: flex;
            justify-content: center;
            gap: 18px;
            margin-top: 10px;
            font-size: 12px;
            color: #475569;
        }
        .dot-blue, .dot-red {
            display: inline-block;
            width: 9px;
            height: 9px;
            border-radius: 2px;
            margin-right: 5px;
        }
        .dot-blue { background: #2563eb; }
        .dot-red { background: #ef4444; }

        /* Donut Persentase */
        .donut-center {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 6px 0 12px;
        }
        .donut-ring {
            width: 118px;
            height: 118px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 12px;
        }
        .donut-hole {
            width: 84px;
            height: 84px;
            border-radius: 50%;
            background: #ffffff;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
        }
        .donut-pct {
            font-size: 19px;
            font-weight: 800;
            color: #0f172a;
            line-height: 1.1;
        }
        .donut-sub {
            font-size: 10px;
            color: #64748b;
            margin-top: 2px;
        }
        .donut-legend-row {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 12px;
            color: #475569;
            padding: 4px 0;
        }

        /* Notifikasi & Terbaru */
        .list-row {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 10px;
            padding: 10px 0;
            border-bottom: 1px solid #f1f5f9;
        }
        .list-row:last-child {
            border-bottom: 0;
            padding-bottom: 0;
        }
        .list-title {
            font-size: 13px;
            font-weight: 700;
            color: #0f172a;
        }
        .list-sub {
            font-size: 12px;
            color: #64748b;
            margin-top: 2px;
        }

        /* Tabel */
        .tbl-wrap {
            width: 100%;
            overflow-x: auto;
        }
        .tbl-data {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }
        .tbl-data th {
            text-align: left;
            font-size: 12px;
            font-weight: 600;
            color: #64748b;
            padding: 10px 10px;
            border-bottom: 1px solid #e5e7eb;
            background: #f8fafc;
            white-space: nowrap;
        }
        .tbl-data td {
            padding: 10px 10px;
            border-bottom: 1px solid #f1f5f9;
            color: #1e293b;
            vertical-align: middle;
        }
        .tbl-data tr:last-child td {
            border-bottom: 0;
        }

        .st-pill {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
        }
        .st-ok { background: #dcfce7; color: #15803d; }
        .st-warn { background: #fef3c7; color: #b45309; }
        .st-bad { background: #fee2e2; color: #b91c1c; }

        .btn-eye {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 28px;
            height: 28px;
            border-radius: 7px;
            border: 1px solid #e2e8f0;
            color: #2563eb;
            text-decoration: none;
            font-size: 12px;
            background: #f8fafc;
        }
        .btn-eye:hover {
            background: #eff6ff;
        }

        /* Kolom Kanan Bawah Admin: Stack Aksi Cepat + Tarif */
        .right-stack {
            display: flex;
            flex-direction: column;
            gap: 18px;
        }
        .quick-grid-2 {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
        }
        .quick-tile {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 14px 10px;
            border-radius: 12px;
            border: 1px solid #e5e7eb;
            background: #ffffff;
            color: #1e293b;
            font-size: 12.5px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.15s ease;
        }
        .quick-tile:hover {
            border-color: #93c5fd;
            background: #eff6ff;
            color: #1d4ed8;
        }
        .quick-tile-icon {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 15px;
            font-weight: 700;
        }

        .tarif-card {
            position: relative;
            overflow: hidden;
            padding: 18px 20px;
            background: linear-gradient(135deg, #ffffff 55%, #eff6ff 100%);
        }
        .tarif-label {
            font-size: 13px;
            font-weight: 600;
            color: #64748b;
        }
        .tarif-amount {
            font-size: 24px;
            font-weight: 800;
            color: #2563eb;
            margin-top: 6px;
        }
        .tarif-sub {
            font-size: 12px;
            color: #64748b;
            margin-top: 2px;
        }

        /* Filter Petugas RT */
        .filter-row {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin-bottom: 14px;
        }
        .filter-input, .filter-select {
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 7px 11px;
            font-size: 12.5px;
            color: #0f172a;
            background: #ffffff;
        }
        .filter-input {
            flex: 1;
            min-width: 170px;
        }
        .filter-btn {
            background: #2563eb;
            color: #ffffff;
            border: 0;
            border-radius: 8px;
            padding: 7px 14px;
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
        }
        .filter-btn:hover {
            background: #1d4ed8;
        }

        @media (max-width: 1180px) {
            .kpi-row-4 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .admin-mid-3 { grid-template-columns: 1fr; }
            .admin-bot-2, .petugas-bot-2 { grid-template-columns: 1fr; }
        }
        @media (max-width: 640px) {
            .kpi-row-4 { grid-template-columns: 1fr; }
        }
    </style>

    @php
        $bulanNama = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $grafikSudahArr = $grafikSudah ?? [0, 0, 0, 0];
        $grafikBelumArr = $grafikBelum ?? [0, 0, 0, 0];
        $grafikLabelsArr = $grafikLabels ?? ['Minggu 1', 'Minggu 2', 'Minggu 3', 'Minggu 4'];
        $maxChartVal = max(1, max(array_merge($grafikSudahArr, $grafikBelumArr)));

        $pctBayar = (float) ($persentaseBayar ?? 0);
        $pctBelum = (float) ($persentaseBelumBayar ?? max(0, 100 - $pctBayar));
        $degBayar = min(360, max(0, round(($pctBayar / 100) * 360)));

        $isWargaRole = ($isWarga ?? false) || strtolower((string) (auth()->user()?->role ?? '')) === 'warga';
        $tagihanWargaUrl = \Illuminate\Support\Facades\Route::has('tagihan.warga')
            ? route('tagihan.warga')
            : (\Illuminate\Support\Facades\Route::has('tagihan.index') ? route('tagihan.index') : '#');
        $riwayatWargaUrl = \Illuminate\Support\Facades\Route::has('pembayaran.riwayat')
            ? route('pembayaran.riwayat')
            : (\Illuminate\Support\Facades\Route::has('pembayaran.index') ? route('pembayaran.index') : '#');
        $laporanUrl = \Illuminate\Support\Facades\Route::has('laporan.index')
            ? route('laporan.index')
            : '#';
    @endphp

    <style>
        .warga-dash-grid-3 {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 18px;
        }
        @media (max-width: 900px) {
            .warga-dash-grid-3 {
                grid-template-columns: 1fr;
            }
        }
        .warga-kpi-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 18px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            box-shadow: 0 2px 8px rgba(15, 23, 42, .03);
        }
        .warga-kpi-left {
            display: flex;
            align-items: center;
            gap: 14px;
            min-width: 0;
        }
        .warga-kpi-icon {
            width: 52px;
            height: 52px;
            border-radius: 14px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            flex-shrink: 0;
        }
        .warga-kpi-label {
            font-size: 13px;
            color: #475569;
            font-weight: 500;
            margin-bottom: 4px;
        }
        .warga-kpi-val {
            font-size: 22px;
            font-weight: 800;
            color: #0f172a;
            line-height: 1.2;
        }
        .warga-kpi-arrow {
            width: 30px;
            height: 30px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            font-size: 16px;
            font-weight: 700;
            flex-shrink: 0;
        }
        .warga-dash-bot {
            display: grid;
            grid-template-columns: 1.55fr 1fr;
            gap: 16px;
            align-items: stretch;
        }
        @media (max-width: 960px) {
            .warga-dash-bot {
                grid-template-columns: 1fr;
            }
        }
        .warga-act-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 12px 0;
            border-bottom: 1px solid #f1f5f9;
        }
        .warga-act-item:last-child {
            border-bottom: 0;
            padding-bottom: 0;
        }
        .warga-act-left {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
        }
        .warga-act-icon {
            width: 32px;
            height: 32px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
            font-weight: 700;
            flex-shrink: 0;
        }
        .warga-act-title {
            font-size: 13.5px;
            font-weight: 700;
            color: #0f172a;
        }
        .warga-act-sub {
            font-size: 12px;
            color: #64748b;
        }
        .warga-act-right {
            display: flex;
            align-items: center;
            gap: 14px;
            flex-shrink: 0;
        }
        .warga-act-time {
            font-size: 11.5px;
            color: #64748b;
            white-space: nowrap;
        }
        .warga-amt-pill {
            padding: 4px 11px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
        }
        .warga-info-card {
            position: relative;
            overflow: hidden;
            background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
            border: 1px solid #bfdbfe;
            border-radius: 16px;
            padding: 22px 24px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .warga-info-head {
            display: flex;
            align-items: center;
            gap: 9px;
            color: #1d4ed8;
            font-size: 15px;
            font-weight: 700;
            margin-bottom: 12px;
        }
        .warga-info-copy {
            color: #1e293b;
            font-size: 14px;
            line-height: 1.5;
            margin-bottom: 6px;
        }
        .warga-info-price {
            color: #1d4ed8;
            font-size: 28px;
            font-weight: 800;
            line-height: 1.2;
            margin-bottom: 10px;
        }
        .warga-info-note {
            color: #475569;
            font-size: 12.5px;
            line-height: 1.45;
            max-width: 280px;
        }
    </style>

    <div class="sipada-dash py-2">
        @if ($isPetugas ?? false)
            {{-- ================= DASHBOARD PETUGAS RT ================= --}}
            <div class="sipada-card petugas-top-banner">
                <div>
                    <h3>Dashboard Petugas RT</h3>
                    <p>Wilayah RT {{ $petugasRt ?? '-' }} &bull; Desa Cibuntu</p>
                </div>
                <div class="petugas-date-box">
                    {{ now()->translatedFormat('l, d F Y') }}
                </div>
            </div>

            <div class="kpi-row-4">
                <div class="sipada-card kpi-box">
                    <div class="kpi-main">
                        <div class="kpi-badge-icon" style="background:#dbeafe; color:#2563eb;">&#128101;</div>
                        <div>
                            <div class="kpi-title">Warga RT {{ $petugasRt ?? '-' }}</div>
                            <div class="kpi-num">{{ number_format($totalWarga ?? 0) }}</div>
                            <div class="kpi-desc">Kepala Keluarga</div>
                        </div>
                    </div>
                    <div class="kpi-foot">
                        <a href="{{ route('warga.index') }}">
                            <span>Lihat data warga</span>
                            <span>&rsaquo;</span>
                        </a>
                    </div>
                </div>

                <div class="sipada-card kpi-box">
                    <div class="kpi-main">
                        <div class="kpi-badge-icon" style="background:#dcfce7; color:#16a34a;">&#128196;</div>
                        <div>
                            <div class="kpi-title">Total Tagihan</div>
                            <div class="kpi-num">{{ number_format($totalTagihanCount ?? 0) }}</div>
                            <div class="kpi-desc">Tagihan tercatat</div>
                        </div>
                    </div>
                    <div class="kpi-foot">
                        <a href="{{ route('tagihan.index') }}">
                            <span>Lihat data tagihan</span>
                            <span>&rsaquo;</span>
                        </a>
                    </div>
                </div>

                <div class="sipada-card kpi-box">
                    <div class="kpi-main">
                        <div class="kpi-badge-icon" style="background:#d1fae5; color:#059669;">&#10003;</div>
                        <div>
                            <div class="kpi-title">Sudah Bayar</div>
                            <div class="kpi-num">{{ number_format($sudahDibayarCount ?? 0) }}</div>
                            <div class="kpi-desc">Status lunas</div>
                        </div>
                    </div>
                    <div class="kpi-foot">
                        <a href="{{ route('tagihan.index', ['status' => 'lunas']) }}">
                            <span>Lihat detail</span>
                            <span>&rsaquo;</span>
                        </a>
                    </div>
                </div>

                <div class="sipada-card kpi-box">
                    <div class="kpi-main">
                        <div class="kpi-badge-icon" style="background:#fee2e2; color:#dc2626;">!</div>
                        <div>
                            <div class="kpi-title">Belum Bayar</div>
                            <div class="kpi-num">{{ number_format($belumDibayarCount ?? 0) }}</div>
                            <div class="kpi-desc">Perlu dipantau</div>
                        </div>
                    </div>
                    <div class="kpi-foot">
                        <a href="{{ route('tagihan.index', ['status' => 'belum_bayar']) }}">
                            <span>Lihat detail</span>
                            <span>&rsaquo;</span>
                        </a>
                    </div>
                </div>
            </div>

            <div class="petugas-bot-2">
                <div class="sipada-card panel-pad">
                    <div class="panel-head">
                        <h4>Status Tagihan Warga</h4>
                    </div>

                    <form method="GET" action="{{ route('dashboard') }}" class="filter-row">
                        <input
                            type="text"
                            name="search"
                            value="{{ $search ?? '' }}"
                            placeholder="Cari nama warga atau NIK..."
                            class="filter-input"
                        >
                        <select name="status" class="filter-select">
                            <option value="Semua Status" {{ ($statusFilter ?? '') === 'Semua Status' ? 'selected' : '' }}>Semua Status</option>
                            <option value="lunas" {{ ($statusFilter ?? '') === 'lunas' ? 'selected' : '' }}>Lunas</option>
                            <option value="belum_bayar" {{ ($statusFilter ?? '') === 'belum_bayar' ? 'selected' : '' }}>Belum Bayar</option>
                        </select>
                        <select name="periode" class="filter-select">
                            <option value="Semua Periode">Semua Periode</option>
                            @foreach ($periodeList ?? [] as $p)
                                @php $valPeriode = $p->bulan . '-' . $p->tahun; @endphp
                                <option value="{{ $valPeriode }}" {{ ($periodeFilter ?? '') === $valPeriode ? 'selected' : '' }}>
                                    {{ ($bulanNama[(int) $p->bulan] ?? $p->bulan) . ' ' . $p->tahun }}
                                </option>
                            @endforeach
                        </select>
                        <button type="submit" class="filter-btn">Filter</button>
                    </form>

                    <div class="tbl-wrap">
                        <table class="tbl-data">
                            <thead>
                                <tr>
                                    <th>Nama Warga</th>
                                    <th>Periode</th>
                                    <th>Nominal</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($statusTagihanWarga ?? [] as $t)
                                    <tr>
                                        <td style="font-weight:600;">{{ $t->warga->nama_kepala_keluarga ?? '-' }}</td>
                                        <td>{{ ($bulanNama[(int) $t->bulan] ?? $t->bulan) . ' ' . $t->tahun }}</td>
                                        <td>Rp{{ number_format((float) $t->nominal, 0, ',', '.') }}</td>
                                        <td>
                                            @if ($t->status === 'lunas')
                                                <span class="st-pill st-ok">Lunas</span>
                                            @else
                                                <span class="st-pill st-bad">Belum Bayar</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" style="text-align:center; color:#64748b; padding:18px;">
                                            Tidak ada data tagihan warga di wilayah RT ini.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if (method_exists($statusTagihanWarga ?? null, 'links'))
                        <div style="margin-top:12px;">
                            {{ $statusTagihanWarga->links() }}
                        </div>
                    @endif
                </div>

                <div class="sipada-card panel-pad">
                    <div class="panel-head">
                        <h4>Pembayaran Terbaru</h4>
                        <a href="{{ route('pembayaran.index') }}" class="panel-link">Lihat semua</a>
                    </div>

                    @forelse ($pembayaranTerbaru ?? [] as $bayar)
                        <div class="list-row">
                            <div>
                                <div class="list-title">{{ $bayar->tagihan->warga->nama_kepala_keluarga ?? 'Warga' }}</div>
                                <div class="list-sub">
                                    {{ optional($bayar->waktu_bayar ?? $bayar->created_at)->translatedFormat('d M Y, H:i') }}
                                </div>
                            </div>
                            <span class="st-pill st-ok">
                                {{ $bayar->status === 'berhasil' ? 'Lunas' : ucfirst($bayar->status ?? 'Lunas') }}
                            </span>
                        </div>
                    @empty
                        <div class="list-sub" style="padding:8px 0;">
                            Belum ada pembayaran terbaru di wilayah RT ini.
                        </div>
                    @endforelse
                </div>
            </div>
        @elseif ($isWargaRole)
            {{-- ================= DASHBOARD WARGA ================= --}}
            <div class="warga-mobile-page-heading">
                <div>
                    <h2>Dashboard</h2>
                    <p>Sistem Informasi Penagihan dan Pembayaran Iuran Air Desa Cibuntu</p>
                </div>
                <div class="warga-mobile-welcome">
                    <span>Selamat datang,</span>
                    <strong>{{ auth()->user()->name }}</strong>
                </div>
            </div>

            <div class="warga-dash-grid-3">
                <div class="warga-kpi-card">
                    <div class="warga-kpi-left">
                        <div class="warga-kpi-icon" style="background:#dbeafe; color:#2563eb;">&#128196;</div>
                        <div>
                            <div class="warga-kpi-label">Total Tagihan Belum Dibayar</div>
                            <div class="warga-kpi-val">Rp {{ number_format((float) ($totalTagihanBelumDibayar ?? ($belumDibayarNominal ?? 0)), 0, ',', '.') }}</div>
                        </div>
                    </div>
                    <a href="{{ $tagihanWargaUrl }}" class="warga-kpi-arrow" style="background:#eff6ff; color:#2563eb;" title="Lihat Tagihan">&rsaquo;</a>
                </div>

                <div class="warga-kpi-card">
                    <div class="warga-kpi-left">
                        <div class="warga-kpi-icon" style="background:#dcfce7; color:#16a34a;">&#10003;</div>
                        <div>
                            <div class="warga-kpi-label">Tagihan Lunas</div>
                            <div class="warga-kpi-val">Rp {{ number_format((float) ($tagihanLunasNominal ?? ($sudahDibayarNominal ?? 0)), 0, ',', '.') }}</div>
                        </div>
                    </div>
                    <a href="{{ $riwayatWargaUrl }}" class="warga-kpi-arrow" style="background:#dcfce7; color:#16a34a;" title="Lihat Riwayat">&rsaquo;</a>
                </div>

                <div class="warga-kpi-card">
                    <div class="warga-kpi-left">
                        <div class="warga-kpi-icon" style="background:#fee2e2; color:#ef4444;">&#128091;</div>
                        <div>
                            <div class="warga-kpi-label">Total Tunggakan</div>
                            <div class="warga-kpi-val">Rp {{ number_format((float) ($totalTunggakanNominal ?? ($belumDibayarNominal ?? 0)), 0, ',', '.') }}</div>
                        </div>
                    </div>
                    <a href="{{ $tagihanWargaUrl }}" class="warga-kpi-arrow" style="background:#fee2e2; color:#ef4444;" title="Cek Tunggakan">&rsaquo;</a>
                </div>
            </div>

            <div class="warga-dash-bot">
                <div class="sipada-card panel-pad">
                    <div class="panel-head" style="margin-bottom: 8px;">
                        <h4 style="display:flex; align-items:center; gap:8px;">
                            <span style="color:#1e293b;">&#128337;</span>
                            <span>Aktivitas Terbaru</span>
                        </h4>
                        <a href="{{ $riwayatWargaUrl }}" class="panel-link">Lihat Semua &rarr;</a>
                    </div>

                    @forelse ($aktivitasTerbaru ?? ($pembayaranTerbaru ?? []) as $act)
                        @php
                            $isPaidAct = ($act->tipe ?? '') === 'pembayaran'
                                || in_array(strtolower((string) ($act->status ?? '')), ['berhasil', 'lunas', 'settlement', 'paid'], true);
                            $actTitle = $act->judul ?? ($isPaidAct ? 'Pembayaran berhasil' : 'Tagihan diterbitkan');
                            $actSub = $act->keterangan
                                ?? ('Tagihan Bulan ' . ($bulanNama[(int) ($act->bulan ?? ($act->tagihan->bulan ?? 0))] ?? ($act->bulan ?? '')) . ' ' . ($act->tahun ?? ($act->tagihan->tahun ?? '')));
                            $actDatetime = $act->waktu_bayar ?? $act->created_at ?? null;
                            $actTime = $act->waktu_label
                                ?? ($actDatetime
                                    ? \Illuminate\Support\Carbon::parse($actDatetime)->translatedFormat('d M Y') . ' • ' .
                                        \Illuminate\Support\Carbon::parse($actDatetime)->format('H:i')
                                    : '-');
                            $actNominal = (float) ($act->nominal ?? ($act->jumlah_bayar ?? 0));
                        @endphp
                        <div class="warga-act-item">
                            <div class="warga-act-left">
                                @if ($isPaidAct)
                                    <span class="warga-act-icon" style="background:#dcfce7; color:#16a34a;">&#10003;</span>
                                @else
                                    <span class="warga-act-icon" style="background:#e2e8f0; color:#475569;">&#128196;</span>
                                @endif
                                <div>
                                    <div class="warga-act-title">{{ $actTitle }}</div>
                                    <div class="warga-act-sub">{{ $actSub }}</div>
                                </div>
                            </div>
                            <div class="warga-act-right">
                                <span class="warga-act-time">{{ $actTime }}</span>
                                <span class="warga-amt-pill" style="{{ $isPaidAct ? 'background:#dcfce7; color:#15803d;' : 'background:#eff6ff; color:#2563eb;' }}">
                                    Rp {{ number_format($actNominal, 0, ',', '.') }}
                                </span>
                            </div>
                        </div>
                    @empty
                        <div class="list-sub" style="padding:12px 0;">
                            Belum ada aktivitas tagihan atau pembayaran terbaru.
                        </div>
                    @endforelse
                </div>

                <div class="warga-info-card">
                    <div class="warga-info-head">
                        <span>&#128226;</span>
                        <span>Informasi</span>
                    </div>
                    <div class="warga-info-copy">Iuran air desa sebesar</div>
                    <div class="warga-info-price">Rp {{ number_format((float) ($tarifIuran ?? 5000), 0, ',', '.') }}</div>
                    <div class="warga-info-copy" style="margin-top:-6px; margin-bottom:10px;">per bulan.</div>
                    <div class="warga-info-note">
                        Terima kasih atas kepatuhan Anda dalam membayar iuran air desa.
                    </div>
                </div>
            </div>
        @else
            {{-- ================= DASHBOARD ADMIN ================= --}}
            <div class="kpi-row-4">
                <div class="sipada-card kpi-box">
                    <div class="kpi-main">
                        <div class="kpi-badge-icon" style="background:#dbeafe; color:#2563eb;">&#128101;</div>
                        <div>
                            <div class="kpi-title">Total Warga</div>
                            <div class="kpi-num">{{ number_format($totalWarga ?? 0) }}</div>
                            <div class="kpi-desc">Orang</div>
                        </div>
                    </div>
                    <div class="kpi-foot">
                        <a href="{{ route('warga.index') }}">
                            <span>Lihat semua warga</span>
                            <span>&rsaquo;</span>
                        </a>
                    </div>
                </div>

                <div class="sipada-card kpi-box">
                    <div class="kpi-main">
                        <div class="kpi-badge-icon" style="background:#dcfce7; color:#16a34a;">&#128196;</div>
                        <div>
                            <div class="kpi-title">Tagihan Minggu Ini</div>
                            <div class="kpi-num" style="color:#16a34a;">Rp{{ number_format((float) ($tagihanMingguIniNominal ?? ($totalTagihanNominal ?? 0)), 0, ',', '.') }}</div>
                            <div class="kpi-desc">{{ number_format($tagihanMingguIniCount ?? ($totalTagihanCount ?? 0)) }} tagihan</div>
                        </div>
                    </div>
                    <div class="kpi-foot">
                        <a href="{{ route('tagihan.index') }}">
                            <span>Lihat detail</span>
                            <span>&rsaquo;</span>
                        </a>
                    </div>
                </div>

                <div class="sipada-card kpi-box">
                    <div class="kpi-main">
                        <div class="kpi-badge-icon" style="background:#dbeafe; color:#2563eb;">&#10003;</div>
                        <div>
                            <div class="kpi-title">Sudah Dibayar</div>
                            <div class="kpi-num" style="color:#2563eb;">Rp{{ number_format((float) ($sudahDibayarNominal ?? 0), 0, ',', '.') }}</div>
                            <div class="kpi-desc">{{ number_format($sudahDibayarCount ?? 0) }} tagihan</div>
                        </div>
                    </div>
                    <div class="kpi-foot">
                        <a href="{{ route('tagihan.index', ['status' => 'lunas']) }}">
                            <span>Lihat detail</span>
                            <span>&rsaquo;</span>
                        </a>
                    </div>
                </div>

                <div class="sipada-card kpi-box">
                    <div class="kpi-main">
                        <div class="kpi-badge-icon" style="background:#fee2e2; color:#ef4444;">!</div>
                        <div>
                            <div class="kpi-title">Belum Dibayar</div>
                            <div class="kpi-num" style="color:#ef4444;">Rp{{ number_format((float) ($belumDibayarNominal ?? 0), 0, ',', '.') }}</div>
                            <div class="kpi-desc">{{ number_format($belumDibayarCount ?? 0) }} tagihan</div>
                        </div>
                    </div>
                    <div class="kpi-foot">
                        <a href="{{ route('tagihan.index', ['status' => 'belum_bayar']) }}">
                            <span>Lihat detail</span>
                            <span>&rsaquo;</span>
                        </a>
                    </div>
                </div>
            </div>

            <div class="admin-mid-3">
                <div class="sipada-card panel-pad">
                    <div class="panel-head">
                        <h4>Grafik Pembayaran 4 Minggu Terakhir</h4>
                        <span style="font-size:12px; color:#64748b; background:#f8fafc; border:1px solid #e2e8f0; padding:4px 10px; border-radius:8px;">4 Minggu Terakhir</span>
                    </div>

                    <div class="chart-bars-wrap">
                        @foreach ($grafikLabelsArr as $idx => $lbl)
                            @php
                                $valSudah = (float) ($grafikSudahArr[$idx] ?? 0);
                                $valBelum = (float) ($grafikBelumArr[$idx] ?? 0);
                                $hSudah = $valSudah > 0 ? max(6, round(($valSudah / $maxChartVal) * 124)) : 4;
                                $hBelum = $valBelum > 0 ? max(6, round(($valBelum / $maxChartVal) * 124)) : 4;
                            @endphp
                            <div class="chart-col">
                                <div class="chart-pair">
                                    <div class="bar-blue" style="height: {{ $hSudah }}px;" title="Sudah Dibayar: Rp{{ number_format($valSudah, 0, ',', '.') }}"></div>
                                    <div class="bar-red" style="height: {{ $hBelum }}px;" title="Belum Dibayar: Rp{{ number_format($valBelum, 0, ',', '.') }}"></div>
                                </div>
                                <span class="chart-label">{{ $lbl }}</span>
                            </div>
                        @endforeach
                    </div>

                    <div class="chart-legend">
                        <span><span class="dot-blue"></span>Sudah Dibayar</span>
                        <span><span class="dot-red"></span>Belum Dibayar</span>
                    </div>
                </div>

                <div class="sipada-card panel-pad">
                    <div class="panel-head">
                        <h4>Persentase Pembayaran</h4>
                    </div>

                    <div class="donut-center">
                        <div class="donut-ring" style="background: conic-gradient(#2563eb 0deg {{ $degBayar }}deg, #ef4444 {{ $degBayar }}deg 360deg);">
                            <div class="donut-hole">
                                <div class="donut-pct">{{ number_format($pctBayar, 1) }}%</div>
                                <div class="donut-sub">Sudah Dibayar</div>
                            </div>
                        </div>

                        <div class="donut-legend-row">
                            <span><span class="dot-blue"></span>Sudah Dibayar</span>
                            <strong>{{ number_format($pctBayar, 1) }}%</strong>
                        </div>
                        <div class="donut-legend-row">
                            <span><span class="dot-red"></span>Belum Dibayar</span>
                            <strong>{{ number_format($pctBelum, 1) }}%</strong>
                        </div>
                    </div>
                </div>

                <div class="sipada-card panel-pad">
                    <div class="panel-head">
                        <h4>Notifikasi</h4>
                        <a href="{{ route('tagihan.index') }}" class="panel-link">Lihat semua</a>
                    </div>

                    @forelse ($notifikasiTerbaru ?? [] as $notif)
                        <div class="list-row">
                            <div>
                                <div class="list-title">{{ $notif['judul'] ?? ($notif->judul ?? 'Informasi Sistem') }}</div>
                                <div class="list-sub">{{ $notif['pesan'] ?? ($notif->pesan ?? '') }}</div>
                            </div>
                            <span class="list-sub" style="white-space:nowrap;">{{ $notif['waktu'] ?? '' }}</span>
                        </div>
                    @empty
                        <div class="list-row">
                            <div>
                                <div class="list-title">{{ number_format($belumDibayarCount ?? 0) }} tagihan belum dibayar</div>
                                <div class="list-sub">Segera lakukan penagihan</div>
                            </div>
                            <span class="list-sub" style="white-space:nowrap;">Hari ini</span>
                        </div>
                        <div class="list-row">
                            <div>
                                <div class="list-title">Pantau pembayaran warga</div>
                                <div class="list-sub">Cek status iuran air Desa Cibuntu</div>
                            </div>
                            <span class="list-sub" style="white-space:nowrap;">Aktif</span>
                        </div>
                    @endforelse
                </div>
            </div>

            <div class="admin-bot-2">
                <div class="sipada-card panel-pad">
                    <div class="panel-head">
                        <h4>Pembayaran Terbaru</h4>
                        <a href="{{ route('pembayaran.index') }}" class="panel-link">Lihat semua</a>
                    </div>

                    <div class="tbl-wrap">
                        <table class="tbl-data">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama</th>
                                    <th>RT</th>
                                    <th>Tanggal Bayar</th>
                                    <th>Nominal</th>
                                    <th>Metode</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($pembayaranTerbaru ?? [] as $idx => $bayar)
                                    @php
                                        $st = strtolower((string) ($bayar->status ?? ''));
                                        $isPaidRow = in_array($st, ['berhasil', 'lunas', 'settlement', 'paid'], true);
                                        $isWaitRow = in_array($st, ['pending', 'menunggu'], true);
                                        $wargaRow = $bayar->tagihan->warga ?? ($bayar->warga ?? null);
                                        $tglRow = $bayar->waktu_bayar ?? $bayar->created_at;
                                    @endphp
                                    <tr>
                                        <td>{{ $idx + 1 }}</td>
                                        <td style="font-weight:600;">{{ $wargaRow->nama_kepala_keluarga ?? '-' }}</td>
                                        <td>{{ $wargaRow->rt ?? '-' }}</td>
                                        <td>{{ $tglRow ? \Illuminate\Support\Carbon::parse($tglRow)->translatedFormat('d M Y H:i') : '-' }}</td>
                                        <td style="font-weight:600;">Rp{{ number_format((float) ($bayar->jumlah_bayar ?? ($bayar->nominal ?? 0)), 0, ',', '.') }}</td>
                                        <td>{{ strtoupper((string) ($bayar->metode ?? 'Tunai')) === 'QRIS' ? 'QRIS' : ucfirst((string) ($bayar->metode ?? 'Tunai')) }}</td>
                                        <td>
                                            @if ($isPaidRow)
                                                <span class="st-pill st-ok">Berhasil</span>
                                            @elseif ($isWaitRow)
                                                <span class="st-pill st-warn">Menunggu</span>
                                            @else
                                                <span class="st-pill st-bad">Gagal</span>
                                            @endif
                                        </td>
                                        <td>
                                            <a href="{{ route('pembayaran.index') }}" class="btn-eye" title="Lihat Pembayaran">&#128065;</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" style="text-align:center; color:#64748b; padding:18px;">
                                            Belum ada data pembayaran terbaru.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="right-stack">
                    <div class="sipada-card panel-pad">
                        <div class="panel-head">
                            <h4>Aksi Cepat</h4>
                        </div>
                        <div class="quick-grid-2">
                            <a href="{{ route('warga.create') }}" class="quick-tile">
                                <span class="quick-tile-icon" style="background:#dbeafe; color:#2563eb;">&#128100;</span>
                                <span>Tambah Warga</span>
                            </a>
                            <a href="{{ route('tagihan.create') }}" class="quick-tile">
                                <span class="quick-tile-icon" style="background:#dcfce7; color:#16a34a;">&#128196;</span>
                                <span>Buat Tagihan</span>
                            </a>
                            <a href="{{ route('pembayaran.create') }}" class="quick-tile">
                                <span class="quick-tile-icon" style="background:#e0f2fe; color:#0284c7;">&#128179;</span>
                                <span>Input Pembayaran</span>
                            </a>
                            <a href="{{ $laporanUrl }}" class="quick-tile">
                                <span class="quick-tile-icon" style="background:#fef3c7; color:#d97706;">&#128202;</span>
                                <span>Laporan</span>
                            </a>
                        </div>
                    </div>

                    <div class="sipada-card tarif-card">
                        <div class="tarif-label">Informasi Tarif</div>
                        <div class="tarif-sub" style="margin-top:8px;">Tarif Iuran Air</div>
                        <div class="tarif-amount">Rp{{ number_format((float) ($tarifIuran ?? 5000), 0, ',', '.') }}</div>
                        <div class="tarif-sub">/ Bulan / KK</div>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection