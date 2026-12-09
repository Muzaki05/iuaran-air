@extends('layouts.app')

@section('content')
<div class="tagihan-page" style="max-width: 900px; margin: 0 auto; padding: 1.5rem;">
    
    <!-- Header Halaman -->
    <div class="tagihan-page__header" style="margin-bottom: 1.5rem; display: flex; justify-content: space-between; align-items: center;">
        <div>
            <h2 style="font-size: 1.5rem; font-weight: 700; color: #0f172a; margin: 0;">Generate Tagihan Bulanan</h2>
            <p style="color: #64748b; font-size: 0.875rem; margin: 0;">Buat tagihan bulanan secara massal dan pilih warga yang akan dikenakan tagihan.</p>
        </div>
        <div>
            <a href="{{ route('tagihan.index') }}" class="tagihan-page__button tagihan-page__button-secondary" style="text-decoration: none; padding: 0.5rem 1rem; background: #e2e8f0; color: #334155; border-radius: 0.5rem; font-weight: 600; font-size: 0.875rem;">
                &larr; Kembali
            </a>
        </div>
    </div>

    <!-- Tampilkan Error Validasi Jika Ada -->
    @if ($errors->any())
        <div style="margin-bottom: 1.25rem; padding: 1rem; color: #991b1b; background: #fee2e2; border: 1px solid #fecaca; border-radius: 0.5rem; font-size: 0.875rem;">
            <ul style="margin: 0; padding-left: 1.2rem;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('tagihan.generate.store') }}" method="POST">
        @csrf

        <!-- 1. Pengaturan Informasi Tagihan -->
        <div class="tagihan-page__table-panel" style="background: #fff; padding: 1.5rem; border-radius: 0.75rem; box-shadow: 0 1px 3px rgba(0,0,0,0.1); margin-bottom: 1.5rem;">
            <h3 style="font-size: 1rem; font-weight: 700; color: #0f172a; margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                <span style="background: #2563eb; color: #fff; width: 24px; height: 24px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 0.75rem;">1</span>
                Pengaturan Informasi Tagihan
            </h3>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div>
                    <label style="display: block; font-size: 0.85rem; font-weight: 600; color: #475569; margin-bottom: 0.4rem;">Bulan Periode</label>
                    <select name="bulan" style="width: 100%; padding: 0.5rem; border: 1px solid #cbd5e1; border-radius: 0.5rem; font-size: 0.875rem;">
                        @foreach (['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'] as $index => $namaBulan)
                            <option value="{{ $index + 1 }}" @selected($bulan == $index + 1)>{{ $namaBulan }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label style="display: block; font-size: 0.85rem; font-weight: 600; color: #475569; margin-bottom: 0.4rem;">Tahun</label>
                    <input type="number" name="tahun" value="{{ $tahun }}" style="width: 100%; padding: 0.5rem; border: 1px solid #cbd5e1; border-radius: 0.5rem; font-size: 0.875rem;" required>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-top: 1rem;">
                <div>
                    <label style="display: block; font-size: 0.85rem; font-weight: 600; color: #475569; margin-bottom: 0.4rem;">Tanggal Jatuh Tempo</label>
                    <input type="date" name="jatuh_tempo" value="{{ date('Y-m-10', strtotime('+1 month')) }}" style="width: 100%; padding: 0.5rem; border: 1px solid #cbd5e1; border-radius: 0.5rem; font-size: 0.875rem;" required>
                </div>
                <div>
                    <label style="display: block; font-size: 0.85rem; font-weight: 600; color: #475569; margin-bottom: 0.4rem;">Nominal Tagihan (Rp)</label>
                    <input type="number" name="nominal" value="{{ old('nominal', $tarifDefault ?? 5000) }}" style="width: 100%; padding: 0.5rem; border: 1px solid #cbd5e1; border-radius: 0.5rem; font-size: 0.875rem;" required>
                </div>
            </div>

            <div style="margin-top: 1rem;">
                <label style="display: block; font-size: 0.85rem; font-weight: 600; color: #475569; margin-bottom: 0.4rem;">Keterangan (Opsional)</label>
                <input type="text" name="keterangan" placeholder="Contoh: Tagihan iuran air bulanan" style="width: 100%; padding: 0.5rem; border: 1px solid #cbd5e1; border-radius: 0.5rem; font-size: 0.875rem;">
            </div>
        </div>

        <!-- 2. Pilih Warga -->
        <div class="tagihan-page__table-panel" style="background: #fff; padding: 1.5rem; border-radius: 0.75rem; box-shadow: 0 1px 3px rgba(0,0,0,0.1); margin-bottom: 1.5rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                <h3 style="font-size: 1rem; font-weight: 700; color: #0f172a; margin: 0; display: flex; align-items: center; gap: 0.5rem;">
                    <span style="background: #2563eb; color: #fff; width: 24px; height: 24px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 0.75rem;">2</span>
                    Pilih Warga
                </h3>
                <div>
                    <label style="font-size: 0.85rem; cursor: pointer; color: #2563eb; font-weight: 600;">
                        <input type="checkbox" id="select-all" onclick="toggleSelectAll(this)" style="margin-right: 4px;"> Pilih Semua
                    </label>
                </div>
            </div>

            <p style="font-size: 0.85rem; color: #64748b; margin-bottom: 1rem;">Centang warga yang akan dibuatkan tagihan pada periode ini.</p>

            <div style="max-height: 350px; overflow-y: auto; border: 1px solid #e2e8f0; border-radius: 0.5rem;">
                <table style="width: 100%; border-collapse: collapse; font-size: 0.875rem;">
                    <thead>
                        <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; text-align: left;">
                            <th style="padding: 0.75rem 1rem; width: 40px;">Pilih</th>
                            <th style="padding: 0.75rem 1rem;">Nama Kepala Keluarga</th>
                            <th style="padding: 0.75rem 1rem;">NIK / RT</th>
                            <th style="padding: 0.75rem 1rem;">Tagihan Terakhir</th>
                            <th style="padding: 0.75rem 1rem;">Status Periode Ini</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($wargas as $warga)
                            <tr style="border-bottom: 1px solid #f1f5f9;">
                                <td style="padding: 0.75rem 1rem;">
                                    <input type="checkbox" name="warga_ids[]" value="{{ $warga->id }}" class="warga-checkbox" @checked(!$warga->sudah_ada_periode)>
                                </td>
                                <td style="padding: 0.75rem 1rem; font-weight: 600; color: #0f172a;">{{ $warga->nama_kepala_keluarga }}</td>
                                <td style="padding: 0.75rem 1rem; color: #64748b;">{{ $warga->nik }} (RT {{ $warga->rt }})</td>
                                <td style="padding: 0.75rem 1rem; color: #64748b;">{{ $warga->tagihan_terakhir_label }}</td>
                                <td style="padding: 0.75rem 1rem;">
                                    @if($warga->sudah_ada_periode)
                                        <span style="background: #fef3c7; color: #92400e; padding: 2px 8px; border-radius: 4px; font-size: 0.75rem; font-weight: 600;">Sudah ada</span>
                                    @else
                                        <span style="background: #dcfce7; color: #166534; padding: 2px 8px; border-radius: 4px; font-size: 0.75rem; font-weight: 600;">Belum ada</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" style="padding: 1.5rem; text-align: center; color: #64748b;">Belum ada data warga terdaftar.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tombol Submit -->
        <div style="display: flex; justify-content: flex-end; gap: 1rem;">
            <a href="{{ route('tagihan.index') }}" class="tagihan-page__button tagihan-page__button-secondary" style="text-decoration: none; padding: 0.6rem 1.2rem; background: #e2e8f0; color: #334155; border-radius: 0.5rem; font-weight: 600; font-size: 0.875rem;">Batal</a>
            <button type="submit" style="padding: 0.6rem 1.2rem; background: #2563eb; color: #fff; border: none; border-radius: 0.5rem; font-weight: 600; font-size: 0.875rem; cursor: pointer;">Generate Tagihan</button>
        </div>
    </form>
</div>

<script>
    function toggleSelectAll(source) {
        let checkboxes = document.getElementsByClassName('warga-checkbox');
        for(let i=0, n=checkboxes.length; i<n; i++) {
            checkboxes[i].checked = source.checked;
        }
    }
</script>
@endsection