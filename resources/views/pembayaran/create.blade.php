@extends('layouts.app')

@section('title', 'Tambah Pembayaran')

@section('content')
@php
    $isWarga = auth()->user()?->role === 'warga';
    $isPetugas = auth()->user()?->role === 'petugas';
    $selectedTagihanId = old('tagihan_id', request('tagihan_id'));
    $selectedWargaId = old('warga_id', request('warga_id'));
    $selectedTahun = old('tahun', request('tahun'));
    $selectedJenisPembayaran = old('jenis_pembayaran', request('jenis_pembayaran', 'bulanan'));
    $annualData = ($annualTagihans ?? collect())->map(function ($tagihan) {
        return [
            'warga_id' => $tagihan->warga_id,
            'tahun' => (int) $tagihan->tahun,
            'bulan' => (int) $tagihan->bulan,
            'bulan_label' => $tagihan->bulan_label,
            'nominal' => (int) $tagihan->nominal,
            'status' => $tagihan->status,
        ];
    })->values();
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

    #pembayaran-create-page .grid-layout.warga-payment-layout {
        grid-template-columns: minmax(0, 780px);
        justify-content: center;
    }

    @media (max-width: 640px) {
        #pembayaran-create-page {
            padding: 16px 12px;
        }

        #pembayaran-create-page .form-card,
        #pembayaran-create-page .qris-card {
            padding: 16px;
        }

        #pembayaran-create-page .form-actions {
            flex-wrap: wrap;
        }

        #pembayaran-create-page .form-actions > * {
            flex: 1 1 140px;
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

        <div class="grid-layout {{ $isWarga ? 'warga-payment-layout' : '' }}">
            <!-- Card Form Utama -->
            <div class="form-card">
                <form action="{{ route('pembayaran.store') }}" method="POST" id="form-pembayaran">
                    @csrf

                    <div class="form-group">
                        <label>Pilih Jenis Pembayaran</label>
                        <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;">
                            <label style="display:flex;gap:8px;align-items:flex-start;border:1px solid #d5dfed;border-radius:9px;padding:12px;margin:0;cursor:pointer;">
                                <input type="radio" name="jenis_pembayaran" value="bulanan" @checked($selectedJenisPembayaran === 'bulanan')>
                                <span>
                                    <strong style="display:block;color:#102a63;">Pembayaran Bulanan</strong>
                                    <span style="color:#64748b;font-size:12px;">Bayar satu periode tagihan.</span>
                                </span>
                            </label>
                            <label style="display:flex;gap:8px;align-items:flex-start;border:1px solid #d5dfed;border-radius:9px;padding:12px;margin:0;cursor:pointer;">
                                <input type="radio" name="jenis_pembayaran" value="tahunan" @checked($selectedJenisPembayaran === 'tahunan')>
                                <span>
                                    <strong style="display:block;color:#102a63;">Pembayaran Tahunan</strong>
                                    <span style="color:#64748b;font-size:12px;">Bayar seluruh tagihan belum lunas dalam satu tahun.</span>
                                </span>
                            </label>
                        </div>
                    </div>

                    <!-- Pilih Tagihan -->
                    <div class="form-group" id="monthly-panel">
                        @if ($isPetugas)
                            <label for="monthly-warga">Pilih Warga</label>
                            <select name="warga_id" id="monthly-warga" class="form-control" style="margin-bottom:10px;">
                                <option value="">-- Pilih Warga --</option>
                                @foreach ($wargas ?? [] as $warga)
                                    <option value="{{ $warga->id }}" @selected((string) $selectedWargaId === (string) $warga->id)>{{ $warga->nama_kepala_keluarga }} - RT {{ $warga->rt }}</option>
                                @endforeach
                            </select>
                        @endif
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

                    <div id="annual-panel" style="display:none;">
                        @unless ($isWarga)
                            <div class="form-group">
                                <label for="annual-warga">Pilih Warga</label>
                                <select name="warga_id" id="annual-warga" class="form-control">
                                    <option value="">-- Pilih Warga --</option>
                                    @foreach ($wargas ?? [] as $warga)
                                        <option value="{{ $warga->id }}">{{ $warga->nama_kepala_keluarga }} - RT {{ $warga->rt }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endunless
                        <div class="form-group">
                            <label for="annual-tahun">Tahun Pembayaran</label>
                            <select name="tahun" id="annual-tahun" class="form-control">
                                <option value="">-- Pilih Tahun --</option>
                                @foreach ($tahunOptions ?? [] as $tahun)
                                    <option value="{{ $tahun }}" @selected((string) $selectedTahun === (string) $tahun)>{{ $tahun }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div style="overflow-x:auto;border:1px solid #e2e8f0;border-radius:9px;margin-bottom:14px;">
                            <table style="width:100%;min-width:520px;border-collapse:collapse;font-size:12px;">
                                <thead>
                                    <tr style="background:#f8fafc;text-align:left;">
                                        <th style="padding:9px 10px;">Bulan</th>
                                        <th style="padding:9px 10px;">Nominal</th>
                                        <th style="padding:9px 10px;">Status</th>
                                    </tr>
                                </thead>
                                <tbody id="annual-bill-table">
                                    <tr><td colspan="3" style="padding:18px;text-align:center;color:#64748b;">Pilih warga dan tahun terlebih dahulu.</td></tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="annual-payment-summary" style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin-bottom:14px;">
                            <div style="background:#eff6ff;border-radius:8px;padding:10px;">
                                <span style="display:block;color:#64748b;font-size:11px;">Bulan belum lunas</span>
                                <strong id="annual-unpaid-count">0</strong>
                            </div>
                            <div style="background:#fef3c7;border-radius:8px;padding:10px;">
                                <span style="display:block;color:#64748b;font-size:11px;">Tagihan lunas</span>
                                <strong id="annual-paid-count">0</strong>
                            </div>
                            <div style="background:#dcfce7;border-radius:8px;padding:10px;">
                                <span style="display:block;color:#64748b;font-size:11px;">Total harus dibayar</span>
                                <strong id="annual-total">Rp0</strong>
                            </div>
                        </div>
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

    var annualData = @json($annualData);
    var annualPanel = document.getElementById('annual-panel');
    var monthlyPanel = document.getElementById('monthly-panel');
    var annualWarga = document.getElementById('annual-warga');
    var annualYear = document.getElementById('annual-tahun');
    var annualTable = document.getElementById('annual-bill-table');
    var monthlyWarga = document.getElementById('monthly-warga');

    @if ($isWarga)
    var currentWargaId = '{{ auth()->user()?->warga?->id ?? '' }}';
    @else
    var currentWargaId = '';
    @endif

    function rupiah(value) {
        return 'Rp' + new Intl.NumberFormat('id-ID').format(Number(value) || 0);
    }

    function updateAnnualSummary() {
        var wargaId = annualWarga ? annualWarga.value : currentWargaId;
        var year = annualYear ? annualYear.value : '';
        var rows = annualData.filter(function (item) {
            return String(item.warga_id) === String(wargaId) && String(item.tahun) === String(year);
        });

        if (!wargaId || !year) {
            annualTable.innerHTML = '<tr><td colspan="3" style="padding:18px;text-align:center;color:#64748b;">Pilih warga dan tahun terlebih dahulu.</td></tr>';
            document.getElementById('annual-unpaid-count').textContent = '0';
            document.getElementById('annual-paid-count').textContent = '0';
            document.getElementById('annual-total').textContent = 'Rp0';
            document.getElementById('jumlah_bayar').value = '';
            return;
        }

        var monthNames = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
        var html = '';
        var paidCount = 0;
        var unpaidCount = 0;
        var total = 0;

        monthNames.forEach(function (name, index) {
            var month = index + 1;
            var item = rows.find(function (entry) { return entry.bulan === month; });
            if (item) {
                var isPaid = item.status === 'lunas';
                if (isPaid) {
                    paidCount++;
                } else {
                    unpaidCount++;
                    total += item.nominal;
                }
                html += '<tr style="border-top:1px solid #f1f5f9;"><td style="padding:9px 10px;">' + name + '</td><td style="padding:9px 10px;">' + rupiah(item.nominal) + '</td><td style="padding:9px 10px;">' + (isPaid ? 'Lunas' : 'Belum Bayar') + '</td></tr>';
            } else {
                html += '<tr style="border-top:1px solid #f1f5f9;color:#94a3b8;"><td style="padding:9px 10px;">' + name + '</td><td style="padding:9px 10px;">-</td><td style="padding:9px 10px;">Periode belum tersedia</td></tr>';
            }
        });

        annualTable.innerHTML = html;
        document.getElementById('annual-unpaid-count').textContent = unpaidCount;
        document.getElementById('annual-paid-count').textContent = paidCount;
        document.getElementById('annual-total').textContent = rupiah(total);
        document.getElementById('jumlah_bayar').value = total || '';
    }

    document.querySelectorAll('input[name="jenis_pembayaran"]').forEach(function (radio) {
        radio.addEventListener('change', function () {
            var annual = radio.value === 'tahunan';
            annualPanel.style.display = annual ? 'block' : 'none';
            monthlyPanel.style.display = annual ? 'none' : 'block';
            tagihanSelect.required = !annual;
            tagihanSelect.disabled = annual;
            if (annualWarga) {
                annualWarga.required = annual;
                annualWarga.disabled = false;
            }
            if (annualYear) {
                annualYear.required = annual;
            }
            if (monthlyWarga) {
                monthlyWarga.disabled = annual;
                monthlyWarga.required = !annual;
            }
            if (annualWarga) {
                annualWarga.disabled = !annual;
            }
            if (annual) {
                document.getElementById('jumlah_bayar').value = '';
                updateAnnualSummary();
            } else {
                tagihanSelect.dispatchEvent(new Event('change'));
            }
        });
    });

    if (annualWarga) annualWarga.addEventListener('change', updateAnnualSummary);
    if (annualYear) annualYear.addEventListener('change', updateAnnualSummary);

    document.querySelector('input[name="jenis_pembayaran"]:checked').dispatchEvent(new Event('change'));

    @if ($isWarga)
    updateAnnualSummary();
    @endif
</script>
<style>
    @media (max-width: 640px) {
        #pembayaran-create-page .annual-payment-summary {
            grid-template-columns: 1fr !important;
        }

        #pembayaran-create-page .form-group > div[style*="repeat(2"] {
            grid-template-columns: 1fr !important;
        }
    }
</style>
@endsection