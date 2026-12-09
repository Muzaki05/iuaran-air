@extends('layouts.app')

@section('title', 'Edit Tagihan')
@section('subtitle', 'Ubah data tagihan iuran air warga')

@section('content')

<div class="tagihan-edit-page" style="max-width: 1200px; margin: 0 auto;">

    <form action="{{ route('tagihan.update', $tagihan->id) }}" method="POST">
        @csrf
        @method('PUT')

        @if ($errors->any())
            <div style="background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 1rem; border-radius: 0.75rem; margin-bottom: 1.5rem; font-size: 0.9rem;">
                <ul style="margin: 0; padding-left: 1.25rem;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- SECTION 1: DATA WARGA -->
        <div style="background: #ffffff; border-radius: 0.75rem; box-shadow: 0 1px 3px rgba(0,0,0,0.05); margin-bottom: 1.5rem; overflow: hidden;">
            <div style="padding: 1rem 1.25rem; border-bottom: 1px solid #e2e8f0; font-weight: 700; font-size: 1rem; color: #0f172a; display: flex; justify-content: space-between; align-items: center; background: #f8fafc;">
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    <i class="fa-solid fa-pen-to-square" style="color: #2563eb;"></i> Data Warga
                </div>
                <a href="{{ route('tagihan.index') }}" style="color: #64748b; text-decoration: none; font-size: 0.875rem; font-weight: 600;">
                    <i class="fa-solid fa-arrow-left"></i> Kembali
                </a>
            </div>
            <div style="padding: 1.5rem; display: grid; grid-template-columns: 2fr 1fr 1fr; gap: 1.5rem; align-items: start;">

                <!-- Pilih Warga -->
                <div>
                    <label style="display: block; font-size: 0.8rem; font-weight: 600; color: #475569; margin-bottom: 0.4rem;">Pilih Warga (Kepala Keluarga) <span style="color: #ef4444;">*</span></label>
                    <select name="warga_id" id="wargaSelect" required style="width: 100%; padding: 0.65rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 0.5rem; outline: none; background: #fff; font-size: 0.9rem;">
                        @foreach($wargas as $w)
                            <option value="{{ $w->id }}"
                                    data-nama="{{ $w->nama_kepala_keluarga }}"
                                    data-nik="{{ $w->nik }}"
                                    data-rt="{{ $w->rt }}"
                                    data-rw="{{ $w->rw }}"
                                    {{ (int) old('warga_id', $tagihan->warga_id) === (int) $w->id ? 'selected' : '' }}>
                                {{ $w->nama_kepala_keluarga }} (NIK: {{ $w->nik }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- RT/RW (Readonly Info) -->
                <div>
                    <label style="display: block; font-size: 0.8rem; font-weight: 600; color: #475569; margin-bottom: 0.4rem;">RT/RW</label>
                    <input type="text" id="infoRtRw" readonly style="width: 100%; padding: 0.65rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 0.5rem; background: #f8fafc; color: #64748b; font-size: 0.9rem; outline: none;">
                </div>

                <!-- Status Warga -->
                <div>
                    <label style="display: block; font-size: 0.8rem; font-weight: 600; color: #475569; margin-bottom: 0.4rem;">Status</label>
                    <div>
                        <span style="display: inline-block; background: #dcfce7; color: #166534; padding: 0.35rem 1rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 600;">Aktif</span>
                    </div>
                </div>

            </div>
        </div>

        <!-- SECTION 2: DETAIL TAGIHAN -->
        <div style="background: #ffffff; border-radius: 0.75rem; box-shadow: 0 1px 3px rgba(0,0,0,0.05); margin-bottom: 1.5rem; overflow: hidden;">
            <div style="padding: 1rem 1.25rem; border-bottom: 1px solid #e2e8f0; font-weight: 700; font-size: 1rem; color: #0f172a; display: flex; align-items: center; gap: 0.5rem; background: #f8fafc;">
                <i class="fa-solid fa-file-invoice" style="color: #2563eb;"></i> Detail Tagihan
            </div>
            <div style="padding: 1.5rem;">

                <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 1rem; margin-bottom: 1.25rem;">

                    <!-- Periode Bulan & Tahun -->
                    <div>
                        <label style="display: block; font-size: 0.8rem; font-weight: 600; color: #475569; margin-bottom: 0.4rem;">Bulan &amp; Tahun <span style="color: #ef4444;">*</span></label>
                        <div style="display: grid; grid-template-columns: 1.4fr 1fr; gap: 0.5rem;">
                            <select name="bulan" id="bulanSelect" required style="width: 100%; padding: 0.65rem 0.6rem; border: 1px solid #cbd5e1; border-radius: 0.5rem; outline: none; background: #fff; font-size: 0.9rem;">
                                @php
                                    $daftarBulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
                                @endphp
                                @foreach($daftarBulan as $index => $b)
                                    <option value="{{ $index + 1 }}" data-bulan-nama="{{ $b }}" {{ (int) old('bulan', $tagihan->bulan) === $index + 1 ? 'selected' : '' }}>{{ $b }}</option>
                                @endforeach
                            </select>
                            <input type="number" name="tahun" id="tahunInput" value="{{ old('tahun', $tagihan->tahun) }}" required style="width: 100%; padding: 0.65rem 0.6rem; border: 1px solid #cbd5e1; border-radius: 0.5rem; outline: none; font-size: 0.9rem;">
                        </div>
                    </div>

                    <!-- Tanggal Jatuh Tempo -->
                    <div>
                        <label style="display: block; font-size: 0.8rem; font-weight: 600; color: #475569; margin-bottom: 0.4rem;">Tanggal Jatuh Tempo <span style="color: #ef4444;">*</span></label>
                        @php
                            $tglVal = old('jatuh_tempo', $tagihan->jatuh_tempo ? \Illuminate\Support\Carbon::parse($tagihan->jatuh_tempo)->format('Y-m-d') : '');
                        @endphp
                        <input type="date" name="jatuh_tempo" id="jatuhTempoInput" value="{{ $tglVal }}" required style="width: 100%; padding: 0.65rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 0.5rem; outline: none; font-size: 0.9rem; background: #fff;">
                    </div>

                    <!-- Nominal Tagihan -->
                    <div>
                        <label style="display: block; font-size: 0.8rem; font-weight: 600; color: #475569; margin-bottom: 0.4rem;">Nominal Tagihan <span style="color: #ef4444;">*</span></label>
                        <div style="position: relative;">
                            <span style="position: absolute; left: 0.75rem; top: 50%; transform: translateY(-50%); color: #64748b; font-size: 0.9rem; font-weight: 500;">Rp</span>
                            <input type="number" name="nominal" id="nominalInput" value="{{ old('nominal', $tagihan->nominal) }}" required style="width: 100%; padding: 0.65rem 0.75rem 0.65rem 2.25rem; border: 1px solid #cbd5e1; border-radius: 0.5rem; outline: none; font-size: 0.9rem;">
                        </div>
                    </div>

                    <!-- Status Tagihan -->
                    <div>
                        <label style="display: block; font-size: 0.8rem; font-weight: 600; color: #475569; margin-bottom: 0.4rem;">Status Tagihan <span style="color: #ef4444;">*</span></label>
                        <select name="status" id="statusSelect" required style="width: 100%; padding: 0.65rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 0.5rem; outline: none; background: #fff; font-size: 0.9rem;">
                            <option value="belum_bayar" {{ old('status', $tagihan->status) == 'belum_bayar' ? 'selected' : '' }}>Belum Bayar</option>
                            <option value="lunas" {{ old('status', $tagihan->status) == 'lunas' ? 'selected' : '' }}>Lunas</option>
                            <option value="terlambat" {{ old('status', $tagihan->status) == 'terlambat' ? 'selected' : '' }}>Terlambat</option>
                        </select>
                    </div>

                </div>

                <!-- Keterangan -->
                <div>
                    <label style="display: block; font-size: 0.8rem; font-weight: 600; color: #475569; margin-bottom: 0.4rem;">Keterangan (Opsional)</label>
                    <textarea name="keterangan" rows="3" placeholder="Contoh: Tagihan bulan Oktober 2026" style="width: 100%; padding: 0.65rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 0.5rem; outline: none; font-size: 0.9rem;">{{ old('keterangan', $tagihan->keterangan) }}</textarea>
                </div>

            </div>
        </div>

        <!-- SECTION 3: INFORMASI TAGIHAN (PRATINJAU REALTIME) -->
        <div style="background: #ffffff; border-radius: 0.75rem; box-shadow: 0 1px 3px rgba(0,0,0,0.05); margin-bottom: 1.5rem; overflow: hidden;">
            <div style="padding: 1rem 1.25rem; border-bottom: 1px solid #e2e8f0; font-weight: 700; font-size: 1rem; color: #0f172a; display: flex; align-items: center; gap: 0.5rem; background: #f8fafc;">
                <i class="fa-solid fa-file-invoice" style="color: #2563eb;"></i> Informasi Tagihan
            </div>
            <div>
                <table style="width: 100%; border-collapse: collapse; font-size: 0.9rem;">
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td style="padding: 0.85rem 1.25rem; color: #64748b; width: 25%; font-weight: 600;">Nama Warga</td>
                        <td style="padding: 0.85rem 1.25rem; color: #0f172a; font-weight: 600;" id="previewNama">-</td>
                    </tr>
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td style="padding: 0.85rem 1.25rem; color: #64748b; font-weight: 600;">NIK</td>
                        <td style="padding: 0.85rem 1.25rem; color: #0f172a;" id="previewNik">-</td>
                    </tr>
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td style="padding: 0.85rem 1.25rem; color: #64748b; font-weight: 600;">RT/RW</td>
                        <td style="padding: 0.85rem 1.25rem; color: #0f172a;" id="previewRtRw">-</td>
                    </tr>
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td style="padding: 0.85rem 1.25rem; color: #64748b; font-weight: 600;">Periode</td>
                        <td style="padding: 0.85rem 1.25rem; color: #0f172a;" id="previewPeriode">-</td>
                    </tr>
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td style="padding: 0.85rem 1.25rem; color: #64748b; font-weight: 600;">Jatuh Tempo</td>
                        <td style="padding: 0.85rem 1.25rem; color: #0f172a;" id="previewJatuhTempo">-</td>
                    </tr>
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td style="padding: 0.85rem 1.25rem; color: #64748b; font-weight: 600;">Nominal</td>
                        <td style="padding: 0.85rem 1.25rem; color: #0f172a; font-weight: 700;" id="previewNominal">Rp0</td>
                    </tr>
                    <tr>
                        <td style="padding: 0.85rem 1.25rem; color: #64748b; font-weight: 600;">Status</td>
                        <td style="padding: 0.85rem 1.25rem;">
                            <span id="previewStatus" style="background: #fef9c3; color: #854d0e; padding: 0.25rem 0.75rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 600;">Belum Bayar</span>
                        </td>
                    </tr>
                </table>
            </div>
        </div>

        <!-- FOOTER: TOMBOL AKSI -->
        <div style="display: flex; justify-content: flex-end; gap: 0.75rem; background: #ffffff; padding: 1.25rem; border-radius: 0.75rem; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
            <a href="{{ route('tagihan.index') }}" style="background: #e2e8f0; color: #475569; padding: 0.75rem 1.25rem; border-radius: 0.5rem; text-decoration: none; font-weight: 600; font-size: 0.9rem;">Batal</a>
            <button type="submit" style="background: #2563eb; color: white; border: none; padding: 0.75rem 1.5rem; border-radius: 0.5rem; font-weight: 600; font-size: 0.9rem; cursor: pointer;">Simpan Perubahan</button>
        </div>

    </form>

</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const wargaSelect = document.getElementById('wargaSelect');
        const bulanSelect = document.getElementById('bulanSelect');
        const tahunInput = document.getElementById('tahunInput');
        const jatuhTempoInput = document.getElementById('jatuhTempoInput');
        const nominalInput = document.getElementById('nominalInput');
        const statusSelect = document.getElementById('statusSelect');

        const previewNama = document.getElementById('previewNama');
        const previewNik = document.getElementById('previewNik');
        const previewRtRw = document.getElementById('previewRtRw');
        const infoRtRw = document.getElementById('infoRtRw');
        const previewPeriode = document.getElementById('previewPeriode');
        const previewJatuhTempo = document.getElementById('previewJatuhTempo');
        const previewNominal = document.getElementById('previewNominal');
        const previewStatus = document.getElementById('previewStatus');

        function formatTanggalIndo(isoDate) {
            if (!isoDate) return '-';
            const parts = isoDate.split('-');
            if (parts.length !== 3) return isoDate;
            const year = parseInt(parts[0], 10);
            const month = parseInt(parts[1], 10) - 1;
            const day = parseInt(parts[2], 10);
            const bulanSingkat = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            if (isNaN(year) || isNaN(month) || isNaN(day) || !bulanSingkat[month]) return isoDate;
            return day + ' ' + bulanSingkat[month] + ' ' + year;
        }

        function formatRupiah(angka) {
            const cleaned = String(angka || '0').replace(/[^0-9]/g, '');
            const num = cleaned ? parseInt(cleaned, 10) : 0;
            return 'Rp' + num.toLocaleString('id-ID');
        }

        function updateWargaPreview() {
            const selectedOption = wargaSelect.options[wargaSelect.selectedIndex];
            if (wargaSelect.value && selectedOption) {
                const nama = selectedOption.getAttribute('data-nama') || selectedOption.text.split(' (NIK:')[0];
                const nik = selectedOption.getAttribute('data-nik') || '-';
                const rt = selectedOption.getAttribute('data-rt') || '-';
                const rw = selectedOption.getAttribute('data-rw') || '-';

                previewNama.textContent = nama;
                previewNik.textContent = nik;
                previewRtRw.textContent = rt + ' / ' + rw;
                infoRtRw.value = rt + ' / ' + rw;
            } else {
                previewNama.textContent = '-';
                previewNik.textContent = '-';
                previewRtRw.textContent = '-';
                infoRtRw.value = '-';
            }
        }

        function updateDetailPreview() {
            const selectedBulan = bulanSelect.options[bulanSelect.selectedIndex];
            const namaBulan = selectedBulan ? (selectedBulan.getAttribute('data-bulan-nama') || selectedBulan.text) : '';
            const tahun = tahunInput ? tahunInput.value.trim() : '';
            previewPeriode.textContent = namaBulan ? (namaBulan + (tahun ? ' ' + tahun : '')) : '-';

            previewJatuhTempo.textContent = formatTanggalIndo(jatuhTempoInput.value);
            previewNominal.textContent = formatRupiah(nominalInput.value);

            const statusVal = statusSelect.value;
            let label = 'Belum Bayar';
            let bg = '#fef9c3';
            let color = '#854d0e';

            if (statusVal === 'lunas') {
                label = 'Lunas';
                bg = '#dcfce7';
                color = '#166534';
            } else if (statusVal === 'terlambat') {
                label = 'Terlambat';
                bg = '#fee2e2';
                color = '#991b1b';
            }

            previewStatus.textContent = label;
            previewStatus.style.background = bg;
            previewStatus.style.color = color;
        }

        wargaSelect.addEventListener('change', updateWargaPreview);
        bulanSelect.addEventListener('change', updateDetailPreview);
        tahunInput.addEventListener('input', updateDetailPreview);
        tahunInput.addEventListener('change', updateDetailPreview);
        jatuhTempoInput.addEventListener('change', updateDetailPreview);
        jatuhTempoInput.addEventListener('input', updateDetailPreview);
        nominalInput.addEventListener('input', updateDetailPreview);
        nominalInput.addEventListener('change', updateDetailPreview);
        statusSelect.addEventListener('change', updateDetailPreview);

        updateWargaPreview();
        updateDetailPreview();
    });
</script>

@endsection