@extends('layouts.app')

@section('title', 'Detail Pembayaran')

@section('content')
@php
    $showQrisConfirmation = $pembayaran->status === 'berhasil'
        && $pembayaran->metode === 'qris'
        && request()->query('tahap') !== 'bukti';
@endphp
<style>
    /* CSS khusus halaman Show / Detail Pembayaran */
    #pembayaran-show-page {
        width: 100%;
        padding: 24px 28px;
        color: #172554;
        background: #f8fafc;
        box-sizing: border-box;
    }

    #pembayaran-show-page * {
        box-sizing: border-box;
    }

    #pembayaran-show-page .detail-container {
        width: 100%;
        max-width: 1300px;
        margin: 0 auto;
    }

    #pembayaran-show-page .page-heading {
        margin-bottom: 24px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    #pembayaran-show-page .page-heading h2 {
        margin: 0;
        color: #102a63;
        font-size: 25px;
        line-height: 1.3;
        font-weight: 700;
    }

    /* ======================================================= */
    /* CSS TAMPILAN RINCIAN PEMBAYARAN BERHASIL (ALA TOP-UP)   */
    /* ======================================================= */
    .success-receipt-wrapper {
        max-width: 480px;
        margin: 0 auto 32px;
    }

    .success-top-banner {
        background: linear-gradient(135deg, #1260e8 0%, #102a63 100%);
        color: #ffffff;
        padding: 22px 20px 68px;
        border-radius: 16px 16px 0 0;
        text-align: center;
    }

    .success-top-banner h3 {
        margin: 0;
        font-size: 18px;
        font-weight: 700;
        letter-spacing: 0.3px;
    }

    .success-float-card {
        background: #ffffff;
        margin: -46px 18px 0;
        padding: 40px 24px 22px;
        border-radius: 14px 14px 0 0;
        box-shadow: 0 4px 15px rgba(15, 42, 90, 0.06);
        text-align: center;
        position: relative;
        border-bottom: 1px dashed #cbdcf7;
    }

    .success-check-badge {
        width: 62px;
        height: 62px;
        background: #16a34a;
        color: #ffffff;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: -71px auto 14px;
        border: 4px solid #ffffff;
        box-shadow: 0 4px 10px rgba(22, 163, 74, 0.25);
    }

    .success-amount {
        color: #102a63;
        font-weight: 800;
        display: flex;
        align-items: baseline;
        justify-content: center;
        gap: 4px;
    }

    .success-amount .currency {
        font-size: 16px;
        font-weight: 700;
    }

    .success-amount .nominal {
        font-size: 32px;
        line-height: 1.1;
    }

    .success-status-text {
        margin: 6px 0 0;
        color: #16a34a;
        font-size: 14px;
        font-weight: 700;
    }

    .success-detail-list {
        background: #ffffff;
        margin: 0 18px;
        padding: 8px 22px 14px;
        border-radius: 0 0 14px 14px;
        box-shadow: 0 6px 15px rgba(15, 42, 90, 0.06);
    }

    .success-detail-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 12px 0;
        border-bottom: 1px solid #f1f5f9;
        font-size: 13px;
        gap: 12px;
    }

    .success-detail-item:last-child {
        border-bottom: none;
    }

    .success-detail-item .label {
        color: #64748b;
        font-weight: 500;
    }

    .success-detail-item .val {
        color: #183363;
        font-weight: 700;
        text-align: right;
        word-break: break-all;
    }

    .success-actions {
        margin: 18px 18px 0;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .btn-selesai-full {
        display: block;
        width: 100%;
        padding: 13px;
        background: #1260e8;
        color: #ffffff;
        text-align: center;
        font-size: 14px;
        font-weight: 700;
        border-radius: 10px;
        text-decoration: none;
        transition: .2s ease;
        border: none;
        cursor: pointer;
    }

    .btn-selesai-full:hover {
        background: #084fc9;
    }

    /* ======================================================= */
    /* CSS DETAIL & KUITANSI BAWAAN                            */
    /* ======================================================= */
    #pembayaran-show-page .grid-detail {
        display: grid;
        grid-template-columns: 1fr;
        gap: 20px;
    }

    @media (min-width: 992px) {
        #pembayaran-show-page .grid-detail {
            grid-template-columns: 1fr 1fr;
        }
    }

    #pembayaran-show-page .card-box {
        background: #fff;
        border: 1px solid #e8eef7;
        border-radius: 13px;
        box-shadow: 0 2px 7px rgba(15, 42, 90, .035);
        padding: 24px;
    }

    #pembayaran-show-page .card-title {
        margin: 0 0 16px;
        color: #102a63;
        font-size: 16px;
        font-weight: 700;
        border-bottom: 1px solid #edf1f7;
        padding-bottom: 12px;
    }

    .info-row {
        display: flex;
        justify-content: space-between;
        margin-bottom: 12px;
        font-size: 13px;
    }

    .info-label {
        color: #64748b;
        font-weight: 500;
    }

    .info-value {
        color: #183363;
        font-weight: 700;
        text-align: right;
    }

    .badge-status {
        display: inline-block;
        padding: 4px 10px;
        background: #dcfce7;
        color: #166534;
        border-radius: 6px;
        font-size: 11px;
        font-weight: 700;
    }

    /* Kuitansi / Bukti Pembayaran Styling */
    .receipt-box {
        background: #fff;
        border: 1px dashed #cbdcf7;
        border-radius: 10px;
        padding: 20px;
        text-align: center;
        position: relative;
    }

    .receipt-header {
        border-bottom: 2px solid #1260e8;
        padding-bottom: 12px;
        margin-bottom: 15px;
    }

    .receipt-header h4 {
        margin: 0;
        color: #102a63;
        font-size: 14px;
        font-weight: 700;
        text-transform: uppercase;
    }

    .receipt-header p {
        margin: 2px 0 0;
        color: #64748b;
        font-size: 11px;
    }

    .receipt-body {
        text-align: left;
        font-size: 12px;
        margin-bottom: 15px;
    }

    .receipt-row {
        display: flex;
        justify-content: space-between;
        margin-bottom: 8px;
    }

    .receipt-footer {
        border-top: 1px solid #edf1f7;
        padding-top: 10px;
        font-size: 10px;
        color: #94a3b8;
        font-style: italic;
    }

    /* Tombol Aksi Bawah */
    .action-bottom {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        margin-top: 20px;
    }

    .btn-action-custom {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 18px;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
        text-decoration: none;
        transition: .2s ease;
    }

    .btn-back {
        background: #fff;
        color: #64748b;
        border: 1px solid #cbdcf7;
    }

    .btn-back:hover {
        background: #f1f5f9;
    }

    .btn-print {
        background: #1260e8;
        color: #fff;
        border: 1px solid #1260e8;
    }

    .btn-print:hover {
        background: #084fc9;
    }

    .btn-midtrans {
        background: #0369a1;
        color: #fff;
        border: 1px solid #0369a1;
    }

    .btn-midtrans:hover {
        background: #0284c7;
    }

    /* CSS Khusus Saat Cetak / Print Struk */
    @media print {
        body * {
            visibility: hidden;
        }
        #printable-receipt, #printable-receipt * {
            visibility: visible;
        }
        #printable-receipt {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            border: none;
            box-shadow: none;
        }
        .no-print {
            display: none !important;
        }
    }
</style>

<div id="pembayaran-show-page">
    <div class="detail-container">

        @if ($pembayaran->status === 'berhasil' && ! ($pembayaran->metode === 'qris' && request()->query('tahap') === 'bukti'))
            {{-- ========================================================= --}}
            {{-- 1. TAMPILAN RINCIAN PEMBAYARAN BERHASIL (ALA TOP-UP)      --}}
            {{-- ========================================================= --}}
            <div class="success-receipt-wrapper no-print">
                <div class="success-top-banner">
                    <h3>Rincian Pembayaran</h3>
                </div>

                <div class="success-float-card">
                    <div class="success-check-badge">
                        <svg fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24" width="32" height="32">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path>
                        </svg>
                    </div>

                    <div class="success-amount">
                        <span class="currency">Rp</span>
                        <span class="nominal">{{ number_format($pembayaran->jumlah_bayar, 0, ',', '.') }}</span>
                    </div>
                    <p class="success-status-text">Berhasil</p>
                </div>

                <div class="success-detail-list">
                    <div class="success-detail-item">
                        <span class="label">Ke</span>
                        <span class="val">Iuran Air Desa Cibuntu</span>
                    </div>
                    <div class="success-detail-item">
                        <span class="label">Nama Warga</span>
                        <span class="val">{{ $pembayaran->tagihan->warga->nama_kepala_keluarga ?? '-' }}</span>
                    </div>
                    <div class="success-detail-item">
                        <span class="label">Periode Tagihan</span>
                        <span class="val">
                            @if ($pembayaran->jenis_pembayaran === 'tahunan')
                                Pembayaran Tahunan {{ $pembayaran->tahun_pembayaran }}
                                ({{ $pembayaran->tagihanTahunan->count() }} bulan)
                            @else
                                {{ $pembayaran->tagihan->bulan_label ?? '-' }} {{ $pembayaran->tagihan->tahun ?? '-' }}
                            @endif
                        </span>
                    </div>
                    <div class="success-detail-item">
                        <span class="label">Metode Pembayaran</span>
                        <span class="val">{{ $pembayaran->metode === 'qris' ? 'QRIS' : 'Tunai' }}</span>
                    </div>
                    <div class="success-detail-item">
                        <span class="label">Biaya Tagihan</span>
                        <span class="val">Rp{{ number_format($pembayaran->jumlah_bayar, 0, ',', '.') }}</span>
                    </div>
                    <div class="success-detail-item">
                        <span class="label">No. Transaksi</span>
                        <span class="val" style="font-family: monospace; font-size: 12px;">
                            {{ $pembayaran->midtrans_transaction_id ?? 'INV-' . ($pembayaran->waktu_bayar ? date('Ymd', strtotime($pembayaran->waktu_bayar)) : date('Ymd')) . '00' . $pembayaran->id }}
                        </span>
                    </div>
                    <div class="success-detail-item">
                        <span class="label">No. Referensi</span>
                        <span class="val" style="font-family: monospace; font-size: 12px;">
                            {{ $pembayaran->midtrans_order_id ?? 'REF-' . str_pad($pembayaran->id, 10, '0', STR_PAD_LEFT) }}
                        </span>
                    </div>
                    <div class="success-detail-item">
                        <span class="label">Waktu Selesai</span>
                        <span class="val">
                            {{ $pembayaran->waktu_bayar ? \Illuminate\Support\Carbon::parse($pembayaran->waktu_bayar)->format('d-m-Y H:i') : now()->format('d-m-Y H:i') }}
                        </span>
                    </div>
                </div>

                <div class="success-actions">
                    <a href="{{ $pembayaran->metode === 'qris'
                        ? route('pembayaran.show', ['pembayaran' => $pembayaran->id, 'tahap' => 'bukti'])
                        : route('pembayaran.index') }}" class="btn-selesai-full">
                        Selesai
                    </a>
                </div>
            </div>
        @endif

        {{-- ========================================================= --}}
        {{-- 2. TAMPILAN DETAIL & KUITANSI RESMI (BAWAAN ANDA)         --}}
        {{-- ========================================================= --}}
        @if ($pembayaran->status !== 'berhasil')
            <!-- Judul Halaman & Tombol Kembali (No Print) -->
            <div class="page-heading no-print">
                <div>
                    <h2>Detail Pembayaran</h2>
                    <p>Informasi lengkap transaksi dan kuitansi pembayaran iuran air warga.</p>
                </div>
                <a href="{{ route('pembayaran.index') }}" class="btn-action-custom btn-back">
                    &larr; Kembali
                </a>
            </div>
        @endif

        @if (! $showQrisConfirmation)
        <div class="grid-detail" style="{{ $pembayaran->status === 'berhasil' ? 'max-width: 900px; margin: 0 auto;' : '' }}">
            <!-- Kolom Kiri: Informasi Transaksi -->
            <div class="card-box no-print">
                <h3 class="card-title">Informasi Transaksi</h3>
                
                <div class="info-row">
                    <span class="info-label">Nama Warga</span>
                    <span class="info-value">{{ $pembayaran->tagihan->warga->nama_kepala_keluarga ?? '-' }}</span>
                </div>
                <div class="info-row">
                    <span class="info-label">NIK</span>
                    <span class="info-value">{{ $pembayaran->tagihan->warga->nik ?? '-' }}</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Periode Tagihan</span>
                    <span class="info-value">
                        @if ($pembayaran->jenis_pembayaran === 'tahunan')
                            Pembayaran Tahunan {{ $pembayaran->tahun_pembayaran }}
                            ({{ $pembayaran->tagihanTahunan->count() }} bulan)
                        @else
                            {{ $pembayaran->tagihan->bulan_label ?? '-' }} {{ $pembayaran->tagihan->tahun ?? '-' }}
                        @endif
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label">Nominal Pembayaran</span>
                    <span class="info-value">Rp {{ number_format($pembayaran->jumlah_bayar, 0, ',', '.') }}</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Metode Pembayaran</span>
                    <span class="info-value">{{ $pembayaran->metode === 'qris' ? 'QRIS' : 'Tunai' }}</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Tanggal & Waktu Bayar</span>
                    <span class="info-value">{{ $pembayaran->waktu_bayar ? \Illuminate\Support\Carbon::parse($pembayaran->waktu_bayar)->translatedFormat('d M Y, H:i') . ' WIB' : 'Menunggu pembayaran' }}</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Petugas Penerima</span>
                    <span class="info-value">{{ $pembayaran->petugas->name ?? 'Administrator' }}</span>
                </div>
                <div class="info-row" style="align-items: center; margin-top: 15px; border-top: 1px solid #edf1f7; padding-top: 12px;">
                    <span class="info-label">Status Tagihan</span>
                    <span class="badge-status" style="{{ $pembayaran->status === 'berhasil' ? '' : 'background: #fef3c7; color: #92400e;' }}">{{ $pembayaran->status === 'berhasil' ? 'Lunas' : ($pembayaran->status === 'pending' ? 'Menunggu Pembayaran' : 'Gagal') }}</span>
                </div>
            </div>

            <!-- Kolom Kanan: Bukti Pembayaran / Kuitansi (Bisa Dicetak) -->
            <div class="card-box" id="printable-receipt">
                <h3 class="card-title no-print" style="margin-bottom: 12px;">Bukti Pembayaran (Kuitansi)</h3>
                
                <div class="receipt-box">
                    <div class="receipt-header">
                        <h4>PEMERINTAH DESA CIBUNTU</h4>
                        <p>Kecamatan Wanayasa, Kabupaten Purwakarta</p>
                        <strong style="display: block; margin-top: 8px; font-size: 13px; color: #102a63;">BUKTI PEMBAYARAN IURAN AIR</strong>
                    </div>

                    <div class="receipt-body">
                        <div class="receipt-row">
                            <span style="color: #64748b;">No. Transaksi</span>
                            <span style="font-weight: 700; color: #183363;">INV-{{ $pembayaran->waktu_bayar ? date('Ymd', strtotime($pembayaran->waktu_bayar)) : date('Ymd') }}00{{ $pembayaran->id }}</span>
                        </div>
                        <div class="receipt-row">
                            <span style="color: #64748b;">Nama Warga</span>
                            <span style="font-weight: 700; color: #183363;">{{ $pembayaran->tagihan->warga->nama_kepala_keluarga ?? '-' }}</span>
                        </div>
                        <div class="receipt-row">
                            <span style="color: #64748b;">NIK</span>
                            <span style="font-weight: 700; color: #183363;">{{ $pembayaran->tagihan->warga->nik ?? '-' }}</span>
                        </div>
                        <div class="receipt-row">
                            <span style="color: #64748b;">Periode</span>
                            <span style="font-weight: 700; color: #183363;">{{ $pembayaran->tagihan->bulan_label ?? '-' }} {{ $pembayaran->tagihan->tahun ?? '-' }}</span>
                        </div>
                        <div class="receipt-row">
                            <span style="color: #64748b;">Nominal</span>
                            <span style="font-weight: 700; color: #1260e8;">Rp {{ number_format($pembayaran->jumlah_bayar, 0, ',', '.') }}</span>
                        </div>
                        <div class="receipt-row">
                            <span style="color: #64748b;">Tanggal Bayar</span>
                            <span style="font-weight: 700; color: #183363;">{{ $pembayaran->waktu_bayar ? \Illuminate\Support\Carbon::parse($pembayaran->waktu_bayar)->translatedFormat('d M Y, H:i') . ' WIB' : '-' }}</span>
                        </div>
                        <div class="receipt-row">
                            <span style="color: #64748b;">Metode</span>
                            <span style="font-weight: 700; color: #183363;">{{ $pembayaran->metode === 'qris' ? 'QRIS' : 'Tunai' }}</span>
                        </div>
                    </div>

                    <div class="receipt-footer">
                        Terima kasih telah membayar iuran air Desa Cibuntu.
                    </div>
                </div>

                <!-- Tombol Aksi Bawah (Hanya muncul di layar, hilang saat dicetak) -->
                <div class="action-bottom no-print">
                    <!-- Tombol Bayar Online / QRIS Midtrans -->
                    @if ($pembayaran->metode === 'qris' && $pembayaran->status === 'pending')
                    <button type="button" onclick="bayarViaMidtrans({{ $pembayaran->id }})" class="btn-action-custom btn-midtrans">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" width="16" height="16">
                            <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                            <path stroke-linecap="round" d="M2 10h20"></path>
                        </svg>
                        Bayar Online (QRIS)
                    </button>
                    @endif

                    <!-- Tombol Cetak Kuitansi Resmi -->
                    @if ($pembayaran->status === 'berhasil')
                    <button type="button" onclick="window.print()" class="btn-action-custom btn-print">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" width="16" height="16">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v7H6z"></path>
                            <path stroke-linecap="round" d="M18 12h.01"></path>
                        </svg>
                        Cetak Kuitansi Resmi
                    </button>
                    @endif
                </div>
            </div>
        </div>
        @endif

    </div>
</div>

<script src="{{ config('midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}" data-client-key="{{ config('midtrans.client_key') }}"></script>

<script>
    // Tanyakan status ke Midtrans lewat server, lalu muat ulang jika sudah berubah.
    function syncStatusPembayaran(pembayaranId, reloadIfChanged = true) {
        return fetch(`/pembayaran/${pembayaranId}/sync-status`, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        })
        .then(r => r.json())
        .then(data => {
            if (reloadIfChanged && data.status && data.status !== 'pending') {
                location.reload();
            }
            return data;
        })
        .catch(() => null);
    }

    @if($pembayaran->metode === 'qris' && $pembayaran->status === 'pending' && $pembayaran->midtrans_order_id)
    // Pembayaran masih pending: cek ke Midtrans saat halaman dibuka, lalu tiap 5 detik.
    (function () {
        let tries = 0;
        const timer = setInterval(() => {
            if (++tries > 24) { clearInterval(timer); return; }
            syncStatusPembayaran({{ $pembayaran->id }});
        }, 5000);
        syncStatusPembayaran({{ $pembayaran->id }});
    })();
    @endif

    // Fungsi untuk Memanggil Midtrans Snap Pop-up (QRIS / Online Payment)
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
            if (!response.ok) {
                throw new Error(data.message || 'Gagal membuat token pembayaran.');
            }
            return data;
        })
        .then(data => {
            if (data.status === 'success') {
                window.snap.pay(data.snapToken, {
                    onSuccess: function(result){
                        syncStatusPembayaran(pembayaranId, false).finally(() => location.reload());
                    },
                    onPending: function(result){
                        syncStatusPembayaran(pembayaranId, false).finally(() => location.reload());
                    },
                    onError: function(result){
                        alert("Pembayaran Gagal!");
                    },
                    onClose: function(){
                        syncStatusPembayaran(pembayaranId);
                    }
                });
            } else {
                alert('Gagal memproses pembayaran: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert(error.message || 'Terjadi kesalahan pada koneksi server.');
        });
    }
</script>
@endsection