@extends('layouts.app')

@section('content')
<div class="tagihan-page" style="max-width: 980px; margin: 0 auto; padding: 1.5rem;">
    <div style="margin-bottom: 1.5rem; display: flex; justify-content: space-between; align-items: center; gap: 1rem;">
        <div>
            <h2 style="font-size: 1.5rem; font-weight: 700; color: #0f172a; margin: 0;">Generate Tagihan Tahunan</h2>
            <p style="color: #64748b; font-size: 0.875rem; margin: 0.25rem 0 0;">Buat tagihan Januari sampai Desember dalam satu proses.</p>
        </div>
        <a href="{{ route('tagihan.index') }}" style="text-decoration: none; padding: 0.5rem 1rem; background: #e2e8f0; color: #334155; border-radius: 0.5rem; font-weight: 600; font-size: 0.875rem; white-space: nowrap;">
            &larr; Kembali
        </a>
    </div>

    @if ($errors->any())
        <div style="margin-bottom: 1.25rem; padding: 1rem; color: #991b1b; background: #fee2e2; border: 1px solid #fecaca; border-radius: 0.5rem; font-size: 0.875rem;">
            <ul style="margin: 0; padding-left: 1.2rem;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (session('error'))
        <div style="margin-bottom: 1.25rem; padding: 1rem; color: #991b1b; background: #fee2e2; border: 1px solid #fecaca; border-radius: 0.5rem;">
            {{ session('error') }}
        </div>
    @endif

    <form action="{{ route('tagihan.generate-tahunan.store') }}" method="POST" id="generateTahunanForm">
        @csrf

        <div style="background: #fff; padding: 1.5rem; border-radius: 0.75rem; box-shadow: 0 1px 3px rgba(0,0,0,0.1); margin-bottom: 1.5rem;">
            <h3 style="font-size: 1rem; font-weight: 700; color: #0f172a; margin: 0 0 1rem; display: flex; align-items: center; gap: 0.5rem;">
                <span style="background: #059669; color: #fff; width: 24px; height: 24px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 0.75rem;">1</span>
                Pengaturan Informasi Tagihan
            </h3>

            <div class="generate-tahunan-form-grid" style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem;">
                <div>
                    <label style="display: block; font-size: 0.85rem; font-weight: 600; color: #475569; margin-bottom: 0.4rem;">Tahun Periode</label>
                    <input type="number" id="tahun" name="tahun" min="2000" max="2100" value="{{ old('tahun', $tahun) }}" style="width: 100%; padding: 0.5rem; border: 1px solid #cbd5e1; border-radius: 0.5rem; font-size: 0.875rem;" required>
                </div>
                <div>
                    <label style="display: block; font-size: 0.85rem; font-weight: 600; color: #475569; margin-bottom: 0.4rem;">Nominal Tagihan Per Bulan (Rp)</label>
                    <input type="number" id="nominal" name="nominal" min="1" max="100000000" value="{{ old('nominal', $tarifDefault ?? 5000) }}" style="width: 100%; padding: 0.5rem; border: 1px solid #cbd5e1; border-radius: 0.5rem; font-size: 0.875rem;" required>
                </div>
            </div>

            <div style="margin-top: 1rem;">
                <label style="display: block; font-size: 0.85rem; font-weight: 600; color: #475569; margin-bottom: 0.4rem;">Keterangan (Opsional)</label>
                <input type="text" name="keterangan" maxlength="255" value="{{ old('keterangan') }}" placeholder="Contoh: Tagihan iuran air tahunan" style="width: 100%; padding: 0.5rem; border: 1px solid #cbd5e1; border-radius: 0.5rem; font-size: 0.875rem;">
            </div>
        </div>

        <div style="background: #fff; padding: 1.5rem; border-radius: 0.75rem; box-shadow: 0 1px 3px rgba(0,0,0,0.1); margin-bottom: 1.5rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; gap: 1rem; flex-wrap: wrap;">
                <h3 style="font-size: 1rem; font-weight: 700; color: #0f172a; margin: 0; display: flex; align-items: center; gap: 0.5rem;">
                    <span style="background: #059669; color: #fff; width: 24px; height: 24px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 0.75rem;">2</span>
                    Pilih Warga
                </h3>
                <div style="display: flex; gap: 1rem;">
                    <label style="font-size: 0.85rem; cursor: pointer; color: #059669; font-weight: 600;">
                        <input type="checkbox" id="select-all" style="margin-right: 4px;"> Pilih Semua
                    </label>
                    <button type="button" id="clear-all" style="border: 0; background: transparent; color: #64748b; cursor: pointer; font-size: 0.85rem; font-weight: 600;">Batalkan pilihan</button>
                </div>
            </div>

            <div style="overflow-x: auto; max-height: 350px; border: 1px solid #e2e8f0; border-radius: 0.5rem;">
                <table style="width: 100%; min-width: 720px; border-collapse: collapse; font-size: 0.875rem;">
                    <thead>
                        <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; text-align: left;">
                            <th style="padding: 0.75rem 1rem; width: 40px;">Pilih</th>
                            <th style="padding: 0.75rem 1rem;">Nama Kepala Keluarga</th>
                            <th style="padding: 0.75rem 1rem;">NIK</th>
                            <th style="padding: 0.75rem 1rem;">RT</th>
                            <th style="padding: 0.75rem 1rem;">Tagihan Terakhir</th>
                            <th style="padding: 0.75rem 1rem;">Status Periode</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($wargas as $warga)
                            <tr style="border-bottom: 1px solid #f1f5f9;">
                                <td style="padding: 0.75rem 1rem;">
                                    <input type="checkbox" name="warga_ids[]" value="{{ $warga->id }}" class="warga-checkbox">
                                </td>
                                <td style="padding: 0.75rem 1rem; font-weight: 600; color: #0f172a;">{{ $warga->nama_kepala_keluarga }}</td>
                                <td style="padding: 0.75rem 1rem; color: #64748b;">{{ $warga->nik }}</td>
                                <td style="padding: 0.75rem 1rem; color: #64748b;">{{ $warga->rt }}</td>
                                <td style="padding: 0.75rem 1rem; color: #64748b;">{{ $warga->tagihan_terakhir_label }}</td>
                                <td style="padding: 0.75rem 1rem;">
                                    @if ($warga->jumlah_periode_tersedia >= 12)
                                        <span style="background: #fef3c7; color: #92400e; padding: 2px 8px; border-radius: 4px; font-size: 0.75rem; font-weight: 600;">12 bulan tersedia</span>
                                    @elseif ($warga->jumlah_periode_tersedia > 0)
                                        <span style="background: #dbeafe; color: #1e40af; padding: 2px 8px; border-radius: 4px; font-size: 0.75rem; font-weight: 600;">{{ $warga->jumlah_periode_tersedia }} dari 12 tersedia</span>
                                    @else
                                        <span style="background: #dcfce7; color: #166534; padding: 2px 8px; border-radius: 4px; font-size: 0.75rem; font-weight: 600;">Belum ada</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="padding: 1.5rem; text-align: center; color: #64748b;">Belum ada data warga aktif.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div style="background: #eff6ff; border: 1px solid #bfdbfe; padding: 1.25rem; border-radius: 0.75rem; margin-bottom: 1.5rem;">
            <h3 style="font-size: 1rem; font-weight: 700; color: #0f172a; margin: 0 0 0.85rem;">Ringkasan Generate</h3>
            <div class="generate-tahunan-summary" style="display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 0.75rem; font-size: 0.875rem;">
                <div><strong>Tahun periode:</strong> <span id="summary-year">{{ $tahun }}</span></div>
                <div><strong>Jumlah warga:</strong> <span id="summary-warga">0</span></div>
                <div><strong>Jumlah bulan:</strong> 12</div>
                <div><strong>Nominal per bulan:</strong> Rp <span id="summary-nominal">0</span></div>
                <div><strong>Total per warga:</strong> Rp <span id="summary-per-warga">0</span></div>
                <div><strong>Total data tagihan:</strong> <span id="summary-total">0</span></div>
            </div>
        </div>

        <div style="display: flex; justify-content: flex-end; gap: 0.75rem; flex-wrap: wrap;">
            <a href="{{ route('tagihan.index') }}" style="text-decoration: none; padding: 0.6rem 1.2rem; background: #e2e8f0; color: #334155; border-radius: 0.5rem; font-weight: 600; font-size: 0.875rem;">Batal</a>
            <button type="submit" style="padding: 0.6rem 1.2rem; background: #059669; color: #fff; border: none; border-radius: 0.5rem; font-weight: 600; font-size: 0.875rem; cursor: pointer;">Generate Tagihan Tahunan</button>
        </div>
    </form>
</div>

<style>
    @media (max-width: 640px) {
        .generate-tahunan-form-grid { grid-template-columns: 1fr !important; }
        .generate-tahunan-summary { grid-template-columns: 1fr 1fr !important; }
    }
</style>

<script>
    const wargaCheckboxes = document.querySelectorAll('.warga-checkbox');
    const selectAll = document.getElementById('select-all');
    const clearAll = document.getElementById('clear-all');
    const tahunInput = document.getElementById('tahun');
    const nominalInput = document.getElementById('nominal');

    function formatRupiah(value) {
        return new Intl.NumberFormat('id-ID').format(Number(value) || 0);
    }

    function updateSummary() {
        const selected = document.querySelectorAll('.warga-checkbox:checked').length;
        const nominal = Number(nominalInput.value) || 0;

        document.getElementById('summary-year').textContent = tahunInput.value || '-';
        document.getElementById('summary-warga').textContent = selected;
        document.getElementById('summary-nominal').textContent = formatRupiah(nominal);
        document.getElementById('summary-per-warga').textContent = formatRupiah(nominal * 12);
        document.getElementById('summary-total').textContent = selected * 12;
        selectAll.checked = wargaCheckboxes.length > 0 && selected === wargaCheckboxes.length;
    }

    selectAll.addEventListener('change', function () {
        wargaCheckboxes.forEach(function (checkbox) {
            checkbox.checked = selectAll.checked;
        });
        updateSummary();
    });

    clearAll.addEventListener('click', function () {
        wargaCheckboxes.forEach(function (checkbox) {
            checkbox.checked = false;
        });
        updateSummary();
    });

    wargaCheckboxes.forEach(function (checkbox) {
        checkbox.addEventListener('change', updateSummary);
    });
    tahunInput.addEventListener('input', updateSummary);
    nominalInput.addEventListener('input', updateSummary);
    updateSummary();
</script>
@endsection
