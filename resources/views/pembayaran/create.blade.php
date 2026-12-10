@extends('layouts.app')

@section('title', 'Tambah Pembayaran')

@section('content')
@php
    $isWarga = auth()->user()?->role === 'warga';
    $selectedTagihanId = old('tagihan_id', request('tagihan_id'));
@endphp
<style>
    /* CSS khusus halaman Create Pembayaran */
    #pembayaran-create-page {
        width: 100%;
        padding: 24px 28px;
        color: #172554;
        background: #f8fafc;
        box-sizing: border-box;
    }

    #pembayaran-create-page * {
        box-sizing: border-box;
    }

    #pembayaran-create-page .form-container {
        width: 100%;
        max-width: 1300px;
        margin: 0 auto;
    }

    #pembayaran-create-page .page-heading {
        margin-bottom: 24px;
    }

    #pembayaran-create-page .page-heading h2 {
        margin: 0;
        color: #102a63;
        font-size: 25px;
        line-height: 1.3;
        font-weight: 700;
    }

    #pembayaran-create-page .page-heading p {
        margin: 5px 0 0;
        color: #64748b;
        font-size: 13px;
    }

    #pembayaran-create-page .grid-layout {
        display: grid;
        grid-template-columns: 1fr;
        gap: 20px;
    }

    @media (min-width: 992px) {
        #pembayaran-create-page .grid-layout {
            grid-template-columns: 1.1fr 0.9fr;
        }
    }

    #pembayaran-create-page .form-card,
    #pembayaran-create-page .qris-card {
        background: #fff;
        border: 1px solid #e8eef7;
        border-radius: 13px;
        box-shadow: 0 2px 7px rgba(15, 42, 90, .035);
        padding: 24px;
    }

    #pembayaran-create-page .form-group {
        margin-bottom: 18px;
    }

    #pembayaran-create-page .form-group label {
        display: block;
        margin-bottom: 6px;
        color: #52627d;
        font-size: 12px;
        font-weight: 600;
    }

    #pembayaran-create-page .form-control {
        display: block;
        width: 100%;
        height: 42px;
        padding: 8px 12px;
        color: #263b63;
        background: #fff;
        border: 1px solid #d5dfed;
        border-radius: 8px;
        outline: none;
        font-size: 13px;
    }

    #pembayaran-create-page .form-control:focus {
        border-color: #4385f5;
        box-shadow: 0 0 0 3px rgba(67, 133, 245, .12);
    }

    #pembayaran-create-page .form-actions {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 12px;
        margin-top: 24px;
        border-top: 1px solid #edf1f7;
        padding-top: 18px;
    }

    #pembayaran-create-page .btn-submit,
    #pembayaran-create-page .btn-qris {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 42px;
        padding: 10px 20px;
        color: #fff;
        background: #1260e8;
        border: 1px solid #1260e8;
        border-radius: 9px;
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
        transition: .2s ease;
        text-decoration: none;
    }

    #pembayaran-create-page .btn-submit:hover,
    #pembayaran-create-page .btn-qris:hover {
        background: #084fc9;
    }

    #pembayaran-create-page .btn-cancel {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 42px;
        padding: 10px 20px;
        color: #64748b;
        background: #fff;
        border: 1px solid #cbdcf7;
        border-radius: 9px;
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
        transition: .2s ease;
        text-decoration: none;
    }

    #pembayaran-create-page .btn-cancel:hover {
        background: #f1f5f9;
    }

    #pembayaran-create-page .alert-error {
        margin-bottom: 20px;
        padding: 12px 15px;
        color: #991b1b;
        background: #fee2e2;
        border: 1px solid #fecaca;
        border-radius: 9px;
        font-size: 13px;
    }

    /* Style khusus Panel QRIS */
    .qris-box-container {
        display: none; /* Muncul jika metode QRIS dipilih */
        text-align: center;
        border-left: 2px dashed #e2e8f0;
        padding-left: 20px;
    }
    .qris-box-container.active {
        display: block;
    }
</style>

<div id="pembayaran-create-page">
    <div class="form-container">
        
        <!-- Judul Halaman -->
        <div class="page-heading">
            <h2>Tambah Pembayaran Baru</h2>
            <p>Catat transaksi pembayaran iuran air warga Desa Cibuntu.</p>
        </div>

        <!-- Tampilkan Error Validasi jika ada -->
        @if ($errors->any())
            <div class="alert-error">
                <ul style="margin: 0; padding-left: 18px;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid-layout">
            <!-- Card Form Utama -->
            <div class="form-card">
                <form action="{{ route('pembayaran.store') }}" method="POST" id="form-pembayaran">
                    @csrf

                    <!-- Pilih Tagihan -->
                    <div class="form-group">
                        <label for="tagihan_id">Pilih Tagihan Warga</label>
                        <select name="tagihan_id" id="tagihan_id" class="form-control" required>
                            <option value="">-- Pilih Tagihan Belum Bayar --</option>
                            @foreach($tagihans ?? [] as $tagihan)
                                <option value="{{ $tagihan->id }}" data-nominal="{{ $tagihan->nominal }}" @selected((string) $selectedTagihanId === (string) $tagihan->id)>
                                    {{ $tagihan->warga->nama_kepala_keluarga ?? 'Warga' }} - Periode: {{ $tagihan->bulan_label }} {{ $tagihan->tahun }} (Rp {{ number_format($tagihan->nominal, 0, ',', '.') }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Jumlah Bayar -->
                    <div class="form-group">
                        <label for="jumlah_bayar">Jumlah Bayar (Rp)</label>
                        <input type="number" name="jumlah_bayar" id="jumlah_bayar" class="form-control" placeholder="Masukkan nominal pembayaran..." required readonly>
                    </div>

                    <!-- Waktu Bayar -->
                    <div class="form-group">
                        <label for="waktu_bayar">Tanggal & Waktu Bayar</label>
                        <input type="datetime-local" name="waktu_bayar" id="waktu_bayar" class="form-control" value="{{ date('Y-m-d\TH:i') }}" required>
                    </div>

                    <!-- Metode Pembayaran -->
                    <div class="form-group">
                        <label for="metode_pembayaran">Metode Pembayaran</label>
                        <select name="metode_pembayaran" id="metode_pembayaran" class="form-control" required>
                            @unless ($isWarga)
                                <option value="Tunai">Tunai</option>
                            @endunless
                            <option value="QRIS" @selected($isWarga || old('metode_pembayaran') === 'QRIS')>QRIS (Midtrans)</option>
                        </select>
                    </div>

                    <!-- Keterangan -->
                    <div class="form-group">
                        <label for="keterangan">Keterangan (Opsional)</label>
                        <textarea name="keterangan" id="keterangan" class="form-control" style="height: 80px; resize: vertical;" placeholder="Contoh: pembayaran via QRIS..."></textarea>
                    </div>

                    <!-- Tombol Aksi -->
                    <div class="form-actions">
                        <a href="{{ route('pembayaran.index') }}" class="btn-cancel">Batal</a>
                        <button type="submit" class="btn-submit" id="btn-submit-action">Simpan Pembayaran</button>
                    </div>

                </form>
            </div>

            <!-- Card Panel Preview QRIS (Sesuai Mockup Kanan) -->
            <div class="qris-card qris-box-container" id="panel-qris">
                <h3 style="margin-top: 0; color: #102a63; font-size: 16px; font-weight: 700;">Pembayaran QRIS Midtrans</h3>
                <p style="color: #64748b; font-size: 12px; margin-bottom: 15px;">
                    Setelah disimpan, buka detail pembayaran dan pilih Bayar Online untuk menampilkan QRIS dari Midtrans.
                </p>
            </div>
        </div>

    </div>
</div>

<script>
    var tagihanSelect = document.getElementById('tagihan_id');
    tagihanSelect.addEventListener('change', function() {
        var selectedOption = this.options[this.selectedIndex];
        var nominal = selectedOption.getAttribute('data-nominal');
        if (nominal) {
            document.getElementById('jumlah_bayar').value = nominal;
        } else {
            document.getElementById('jumlah_bayar').value = '';
        }
    });
    tagihanSelect.dispatchEvent(new Event('change'));

    var metodeSelect = document.getElementById('metode_pembayaran');
    metodeSelect.addEventListener('change', function() {
        var panelQris = document.getElementById('panel-qris');
        var btnSubmit = document.getElementById('btn-submit-action');
        
        if (this.value === 'QRIS') {
            panelQris.classList.add('active');
            btnSubmit.innerText = 'Simpan & Lanjutkan ke Midtrans';
        } else {
            panelQris.classList.remove('active');
            btnSubmit.innerText = 'Simpan Pembayaran';
        }
    });
    metodeSelect.dispatchEvent(new Event('change'));
</script>
@endsection