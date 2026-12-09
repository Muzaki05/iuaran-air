<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Keuangan - {{ $periodeLabel }} {{ $tahun }}</title>
    <style>
        @page { margin: 24px 28px; }
        body { color: #1e293b; font-family: "DejaVu Sans", sans-serif; font-size: 10px; }
        h1 { margin: 0 0 5px; color: #102a63; font-size: 20px; }
        .subtitle { margin: 0 0 18px; color: #64748b; font-size: 10px; }
        .summary { width: 100%; margin-bottom: 18px; border-collapse: separate; border-spacing: 8px 0; }
        .summary td { width: 33.33%; padding: 11px 12px; border: 1px solid #dbe5f1; }
        .summary-label { display: block; margin-bottom: 5px; color: #64748b; font-size: 9px; text-transform: uppercase; }
        .summary-value { color: #102a63; font-size: 14px; font-weight: bold; }
        .section-title { margin: 0 0 8px; color: #102a63; font-size: 12px; }
        table.transactions { width: 100%; border-collapse: collapse; }
        .transactions th { padding: 8px 6px; background: #eaf0f9; color: #334155; font-size: 8px; text-align: left; }
        .transactions td { padding: 7px 6px; border-bottom: 1px solid #e8eef7; font-size: 8px; }
        .transactions th.amount, .transactions td.amount { text-align: right; }
        .transactions thead { display: table-header-group; }
        .transactions tr { page-break-inside: avoid; }
        .total-row td { border-top: 2px solid #94a3b8; color: #102a63; font-weight: bold; }
        .footer { margin-top: 14px; color: #64748b; font-size: 8px; text-align: right; }
    </style>
</head>
<body>
    <h1>Laporan Keuangan Iuran Air</h1>
    <p class="subtitle">Periode: {{ $periodeLabel }} {{ $tahun }} &nbsp; | &nbsp; Dicetak: {{ $tanggalCetak }}</p>

    <table class="summary">
        <tr>
            <td>
                <span class="summary-label">Total Pemasukan</span>
                <span class="summary-value">Rp {{ number_format($totalPemasukan, 0, ',', '.') }}</span>
            </td>
            <td>
                <span class="summary-label">Jumlah Transaksi</span>
                <span class="summary-value">{{ number_format($pembayarans->count(), 0, ',', '.') }}</span>
            </td>
            <td>
                <span class="summary-label">Warga yang Membayar</span>
                <span class="summary-value">{{ number_format($sudahBayarKK, 0, ',', '.') }} KK</span>
            </td>
        </tr>
    </table>

    <h2 class="section-title">Rincian Transaksi Pembayaran</h2>
    <table class="transactions">
        <thead>
            <tr>
                <th>No</th>
                <th>Tanggal Bayar</th>
                <th>Nama Warga</th>
                <th>NIK</th>
                <th>Bulan / Periode</th>
                <th>Tahun</th>
                <th class="amount">Jumlah</th>
                <th>Metode</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($pembayarans as $item)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $item->waktu_bayar ? \Carbon\Carbon::parse($item->waktu_bayar)->format('d-m-Y') : '-' }}</td>
                    <td>{{ $item->tagihan->warga->nama_kepala_keluarga ?? '-' }}</td>
                    <td>{{ $item->tagihan->warga->nik ?? '-' }}</td>
                    <td>{{ $item->tagihan->bulan_label ?? '-' }}</td>
                    <td>{{ $item->tagihan->tahun ?? '-' }}</td>
                    <td class="amount">Rp {{ number_format($item->jumlah_bayar, 0, ',', '.') }}</td>
                    <td>{{ $item->metode === 'cash' ? 'Tunai' : 'QRIS' }}</td>
                    <td>Lunas</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" style="text-align: center;">Tidak ada transaksi pada periode ini.</td>
                </tr>
            @endforelse
            <tr class="total-row">
                <td colspan="6">Total Pemasukan</td>
                <td class="amount">Rp {{ number_format($totalPemasukan, 0, ',', '.') }}</td>
                <td colspan="2"></td>
            </tr>
        </tbody>
    </table>

    <p class="footer">Laporan ini dibuat secara otomatis oleh sistem.</p>
</body>
</html>
