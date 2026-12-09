@extends('layouts.app')

@section('title', 'Laporan Keuangan')

@section('content')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
    #laporan-page { width: 100%; padding: 24px 28px; color: #172554; background: #f8fafc; box-sizing: border-box; }
    #laporan-page * { box-sizing: border-box; }
    #laporan-page .container-laporan { width: 100%; max-width: 1600px; margin: 0 auto; }

    .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; background: #fff; padding: 20px 24px; border: 1px solid #e8eef7; border-radius: 14px; box-shadow: 0 2px 7px rgba(15, 42, 90, .03); flex-wrap: wrap; gap: 15px; }
    .page-header h2 { margin: 0; color: #102a63; font-size: 22px; font-weight: 700; }
    .page-header p { margin: 4px 0 0; color: #64748b; font-size: 13px; }

    .filter-action-group { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
    .filter-form { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; margin: 0; }
    .filter-box { display: flex; align-items: center; gap: 8px; background: #f8fafc; border: 1px solid #d5dfed; padding: 7px 12px; border-radius: 8px; font-size: 12px; font-weight: 600; color: #475569; position: relative; z-index: 2; }
    .filter-box select { border: none; background: transparent; outline: none; font-weight: 600; color: #1e293b; font-size: 12px; cursor: pointer; padding-right: 4px; }

    .btn-action-top { display: inline-flex; align-items: center; gap: 8px; padding: 9px 15px; border-radius: 8px; font-size: 12px; font-weight: 700; text-decoration: none; cursor: pointer; transition: .2s; border: none; }
    .btn-excel { background: #059669; color: #fff; }
    .btn-excel:hover { background: #047857; }
    .btn-pdf { background: #dc2626; color: #fff; }
    .btn-pdf:hover { background: #b91c1c; }

    /* Kartu Statistik */
    .stats-grid-laporan { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; margin-bottom: 20px; }
    .stat-card-laporan { display: flex; align-items: center; padding: 18px; background: #fff; border: 1px solid #e8eef7; border-radius: 13px; box-shadow: 0 2px 7px rgba(15, 42, 90, .035); }
    .stat-icon-laporan { display: flex; align-items: center; justify-content: center; width: 48px; height: 48px; margin-right: 14px; border-radius: 10px; font-size: 18px; flex-shrink: 0; }

    .bg-blue-soft { color: #1260e8; background: #e8f1ff; }
    .bg-green-soft { color: #0d9f91; background: #e1f8f3; }
    .bg-yellow-soft { color: #d97706; background: #fef3c7; }
    .bg-purple-soft { color: #7c3aed; background: #f3e8ff; }

    .stat-label-laporan { margin: 0 0 4px; color: #64748b; font-size: 11px; font-weight: 600; text-transform: uppercase; }
    .stat-value-laporan { margin: 0 0 2px; color: #142b59; font-size: 16px; font-weight: 700; }
    .stat-desc-laporan { margin: 0; color: #059669; font-size: 11px; font-weight: 600; }

    /* Panel Grafik */
    .charts-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 16px; margin-bottom: 20px; }
    .chart-panel { background: #fff; border: 1px solid #e8eef7; border-radius: 13px; padding: 20px; box-shadow: 0 2px 7px rgba(15, 42, 90, .035); }
    .chart-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; border-bottom: 1px solid #f1f5f9; padding-bottom: 12px; flex-wrap: wrap; gap: 10px; }
    .chart-header h3 { margin: 0; font-size: 14px; color: #102a63; font-weight: 700; display: flex; align-items: center; gap: 8px; }

    .periode-switcher { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; font-size: 12px; color: #64748b; font-weight: 600; }
    .periode-btn { padding: 5px 12px; border-radius: 999px; border: 1px solid #e2e8f0; background: #f8fafc; color: #475569; font-size: 11px; font-weight: 700; cursor: pointer; transition: .15s; }
    .periode-btn:hover { background: #eff6ff; color: #1260e8; border-color: #bfdbfe; }
    .periode-btn.active { background: #1260e8; color: #fff; border-color: #1260e8; }

    .chart-legend-custom { display: flex; justify-content: center; gap: 20px; margin-bottom: 10px; font-size: 12px; font-weight: 600; color: #334155; }
    .legend-item { display: inline-flex; align-items: center; gap: 6px; }
    .legend-dot { width: 10px; height: 10px; border-radius: 2px; display: inline-block; }

    /* Tabel Rincian */
    .table-panel-laporan { background: #fff; border: 1px solid #e8eef7; border-radius: 13px; box-shadow: 0 2px 7px rgba(15, 42, 90, .035); overflow: hidden; }
    .table-panel-laporan table { width: 100%; border-collapse: collapse; text-align: left; }
    .table-panel-laporan th { background: #f5f8fd; padding: 13px 16px; color: #52627d; font-size: 11px; font-weight: 700; text-transform: uppercase; border-bottom: 1px solid #e6edf6; }
    .table-panel-laporan td { padding: 14px 16px; color: #52627d; font-size: 12px; border-bottom: 1px solid #edf1f7; white-space: nowrap; }
    .table-panel-laporan tbody tr:hover { background: #f8fbff; }

    @media(max-width: 1024px) {
        .stats-grid-laporan { grid-template-columns: repeat(2, 1fr); }
        .charts-grid { grid-template-columns: 1fr; }
    }
</style>

<div id="laporan-page">
    <div class="container-laporan">

        <!-- Header, Filter & Tombol Export -->
        <div class="page-header">
            <div>
                <h2>Laporan Keuangan</h2>
                <p>Rekapitulasi pemasukan iuran air Desa Cibuntu.</p>
            </div>
            <div class="filter-action-group">
                <form id="filterLaporanForm" method="GET" action="{{ route('laporan.index') }}" class="filter-form">
                    <input type="hidden" name="periode" id="inputPeriode" value="{{ $periode }}">

                    <div class="filter-box">
                        <i class="fa-solid fa-calendar-days text-primary"></i>
                        <label for="selectBulan" style="margin: 0; cursor: pointer;">Bulan:</label>
                        <select id="selectBulan" name="bulan">
                            <option value="all" {{ (string) $bulan === 'all' ? 'selected' : '' }}>Semua Bulan</option>
                            @foreach(range(1, 12) as $m)
                                <option value="{{ $m }}" {{ (int) $bulan === $m && (string) $bulan !== 'all' ? 'selected' : '' }}>
                                    {{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="filter-box">
                        <i class="fa-solid fa-calendar text-primary"></i>
                        <label for="selectTahun" style="margin: 0; cursor: pointer;">Tahun:</label>
                        <select id="selectTahun" name="tahun">
                            @foreach(range(date('Y') + 1, date('Y') - 3) as $y)
                                <option value="{{ $y }}" {{ (int) $tahun === $y ? 'selected' : '' }}>{{ $y }}</option>
                            @endforeach
                        </select>
                    </div>
                </form>

                <a href="{{ route('laporan.export.excel', request()->query()) }}" class="btn-action-top btn-excel">
                    <i class="fa-solid fa-file-excel"></i> Export Excel
                </a>
                <a href="{{ route('laporan.export.pdf', request()->query()) }}" class="btn-action-top btn-pdf">
                    <i class="fa-solid fa-file-pdf"></i> Export PDF
                </a>
            </div>
        </div>

        <!-- 4 Kartu Statistik -->
        <div class="stats-grid-laporan">
            <div class="stat-card-laporan">
                <div class="stat-icon-laporan bg-blue-soft">
                    <i class="fa-solid fa-wallet"></i>
                </div>
                <div>
                    <p class="stat-label-laporan">Total Pemasukan</p>
                    <h4 class="stat-value-laporan">Rp {{ number_format($totalPemasukan, 0, ',', '.') }}</h4>
                    <p class="stat-desc-laporan">Periode terpilih</p>
                </div>
            </div>

            <div class="stat-card-laporan">
                <div class="stat-icon-laporan bg-green-soft">
                    <i class="fa-solid fa-users"></i>
                </div>
                <div>
                    <p class="stat-label-laporan">Sudah Dibayar</p>
                    <h4 class="stat-value-laporan">{{ $sudahBayarKK }} KK</h4>
                    <p class="stat-desc-laporan">Warga lunas</p>
                </div>
            </div>

            <div class="stat-card-laporan">
                <div class="stat-icon-laporan bg-yellow-soft">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>
                <div>
                    <p class="stat-label-laporan">Belum Dibayar</p>
                    <h4 class="stat-value-laporan">{{ $belumBayarTagihanCount ?? 0 }} Tagihan</h4>
                    <p class="stat-desc-laporan" style="color: #dc2626;">Perlu ditagih</p>
                </div>
            </div>

            <div class="stat-card-laporan">
                <div class="stat-icon-laporan bg-purple-soft">
                    <i class="fa-solid fa-file-invoice-dollar"></i>
                </div>
                <div>
                    <p class="stat-label-laporan">Total Tagihan</p>
                    <h4 class="stat-value-laporan">Rp {{ number_format($totalTagihanBulanIni, 0, ',', '.') }}</h4>
                    <p class="stat-desc-laporan" style="color: #7c3aed;">Target periode ini</p>
                </div>
            </div>
        </div>

        <!-- Panel Grafik & Ringkasan Status -->
        <div class="charts-grid">
            <div class="chart-panel">
                <div class="chart-header">
                    <h3><i class="fa-solid fa-chart-column text-primary"></i> Ringkasan Keuangan</h3>
                    <div class="periode-switcher">
                        <span>Tampilkan periode:</span>
                        @foreach([1, 3, 6, 12] as $p)
                            <button type="button"
                                class="periode-btn {{ (int) $periode === $p ? 'active' : '' }}"
                                data-periode="{{ $p }}">
                                {{ $p }} Bulan
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="chart-legend-custom">
                    <span class="legend-item">
                        <span class="legend-dot" style="background: #1260e8;"></span> Pemasukan
                    </span>
                    <span class="legend-item">
                        <span class="legend-dot" style="background: #bfdbfe;"></span> Tunggakan
                    </span>
                </div>

                <div style="position: relative; height: 240px; width: 100%;">
                    <canvas id="barChart"></canvas>
                </div>
            </div>

            <div class="chart-panel">
                <div class="chart-header">
                    <h3><i class="fa-solid fa-chart-pie text-primary"></i> Ringkasan Status</h3>
                </div>
                <div style="position: relative; height: 200px; width: 100%; display: flex; justify-content: center;">
                    <canvas id="doughnutChart"></canvas>
                </div>
                <div style="text-align: center; margin-top: 10px;">
                    <span style="font-size: 13px; font-weight: 700; color: #1260e8;">{{ $persentaseLunas }}% Tingkat Pelunasan</span>
                </div>
            </div>
        </div>

        <!-- Tabel Rincian Pembayaran -->
        <div class="table-panel-laporan">
            <div style="padding: 16px 20px; border-bottom: 1px solid #e8eef7; font-weight: 700; color: #102a63; font-size: 14px; display: flex; align-items: center; gap: 8px;">
                <i class="fa-solid fa-table-list text-primary"></i> Rincian Transaksi Pembayaran
            </div>
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tanggal Bayar</th>
                            <th>Nama Warga</th>
                            <th>NIK</th>
                            <th>Bulan / Periode</th>
                            <th>Tahun</th>
                            <th>Jumlah</th>
                            <th>Metode</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($pembayarans as $item)
                            <tr>
                                <td>{{ $loop->iteration + ($pembayarans->currentPage() - 1) * $pembayarans->perPage() }}</td>
                                <td>{{ $item->waktu_bayar ? \Carbon\Carbon::parse($item->waktu_bayar)->translatedFormat('d-m-Y') : '-' }}</td>
                                <td style="font-weight: 700; color: #1e293b;">{{ $item->tagihan->warga->nama_kepala_keluarga ?? '-' }}</td>
                                <td>{{ $item->tagihan->warga->nik ?? '-' }}</td>
                                <td>{{ $item->tagihan->bulan_label ?? ($item->tagihan->bulan ?? '-') }}</td>
                                <td>{{ $item->tagihan->tahun ?? '-' }}</td>
                                <td style="font-weight: 700; color: #1260e8;">Rp {{ number_format($item->jumlah_bayar, 0, ',', '.') }}</td>
                                <td>{{ strtoupper($item->metode) }}</td>
                                <td>
                                    <span style="background: #dcfce7; color: #166534; padding: 4px 10px; border-radius: 6px; font-weight: 700; font-size: 11px;">
                                        Lunas
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" style="text-align: center; padding: 30px; color: #64748b;">
                                    Tidak ada data transaksi pembayaran pada periode ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div style="padding: 15px 20px; border-top: 1px solid #e8eef7;">
                {{ $pembayarans->links() }}
            </div>
        </div>

    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const filterForm = document.getElementById('filterLaporanForm');
    const selectBulan = document.getElementById('selectBulan');
    const selectTahun = document.getElementById('selectTahun');
    const inputPeriode = document.getElementById('inputPeriode');

    function submitFilter() {
        if (filterForm) {
            filterForm.submit();
        }
    }

    if (selectBulan) {
        selectBulan.addEventListener('change', submitFilter);
    }

    if (selectTahun) {
        selectTahun.addEventListener('change', submitFilter);
    }

    document.querySelectorAll('.periode-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (inputPeriode) {
                inputPeriode.value = this.getAttribute('data-periode');
            }
            submitFilter();
        });
    });

    const barCanvas = document.getElementById('barChart');
    if (barCanvas && typeof Chart !== 'undefined') {
        new Chart(barCanvas.getContext('2d'), {
            type: 'bar',
            data: {
                labels: @json($grafikBulan),
                datasets: [
                    {
                        label: 'Pemasukan',
                        data: @json($grafikPemasukan),
                        backgroundColor: '#1260e8',
                        borderRadius: 6,
                        maxBarThickness: 36
                    },
                    {
                        label: 'Tunggakan',
                        data: @json($grafikTunggakan),
                        backgroundColor: '#bfdbfe',
                        borderRadius: 6,
                        maxBarThickness: 36
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function (ctx) {
                                const val = Number(ctx.raw || 0).toLocaleString('id-ID');
                                return ctx.dataset.label + ': Rp ' + val;
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: '#f1f5f9' },
                        ticks: {
                            callback: function (value) {
                                return 'Rp ' + Number(value).toLocaleString('id-ID');
                            }
                        }
                    },
                    x: {
                        grid: { display: false }
                    }
                }
            }
        });
    }

    const doughnutCanvas = document.getElementById('doughnutChart');
    if (doughnutCanvas && typeof Chart !== 'undefined') {
        const lunas = @json($persentaseLunas);
        new Chart(doughnutCanvas.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: ['Lunas', 'Belum Lunas'],
                datasets: [{
                    data: [lunas, Math.max(0, 100 - lunas)],
                    backgroundColor: ['#1260e8', '#e2e8f0'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                cutout: '75%'
            }
        });
    }
});
</script>
@endsection