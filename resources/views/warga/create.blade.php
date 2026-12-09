@extends('layouts.app')

@section('title', 'Tambah Warga')
@section('subtitle', 'Masukkan data warga baru')

@section('content')

<div class="warga-page">

    <!-- Tombol Kembali dengan gaya kotak biru muda -->
    <div style="margin-bottom: 1.25rem;">
        <a href="{{ route('warga.index') }}" style="display: inline-flex; align-items: center; gap: 0.5rem; text-decoration: none; color: #2563eb; font-weight: 600; background: #eff6ff; padding: 0.5rem 1rem; border-radius: 0.5rem; font-size: 0.9rem;">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Data Warga
        </a>
    </div>

    <!-- Kotak Kartu Putih Utama -->
    <div class="warga-page__card" style="background: #ffffff; border-radius: 1rem; box-shadow: 0 10px 30px rgba(15, 23, 42, 0.06); padding: 2rem;">
        
        <h4 style="font-size: 1.1rem; font-weight: 700; color: #0f172a; margin-bottom: 1.5rem;">Data Pribadi</h4>

        <form action="{{ route('warga.store') }}" method="POST">
            @csrf

            <!-- Menggunakan Flexbox / Grid 2 Kolom Sejajar -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.25rem;">
                
                <!-- Kolom Kiri: NIK -->
                <div>
                    <label style="display: block; font-weight: 600; font-size: 0.875rem; margin-bottom: 0.5rem; color: #334155;">
                        NIK <span style="color: #ef4444;">*</span>
                    </label>
                    <input type="text" name="nik" value="{{ old('nik') }}" placeholder="Masukkan NIK" required style="width: 100%; padding: 0.65rem 1rem; border: 1px solid #cbd5e1; border-radius: 0.5rem; outline: none; background: #ffffff;">
                    @error('nik')
                        <span style="color: #ef4444; font-size: 0.75rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Kolom Kanan: RT -->
                <div>
                    <label style="display: block; font-weight: 600; font-size: 0.875rem; margin-bottom: 0.5rem; color: #334155;">
                        RT <span style="color: #ef4444;">*</span>
                    </label>
                    <select name="rt" required style="width: 100%; padding: 0.65rem 1rem; border: 1px solid #cbd5e1; border-radius: 0.5rem; outline: none; background: #ffffff; color: #64748b;">
                        <option value="">Pilih RT</option>
                        <option value="01" {{ old('rt') == '01' ? 'selected' : '' }}>01</option>
                        <option value="02" {{ old('rt') == '02' ? 'selected' : '' }}>02</option>
                        <option value="03" {{ old('rt') == '03' ? 'selected' : '' }}>03</option>
                    </select>
                </div>

            </div>

            <!-- Baris Kedua -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.25rem;">
                
                <!-- Kolom Kiri: Nama Kepala Keluarga -->
                <div>
                    <label style="display: block; font-weight: 600; font-size: 0.875rem; margin-bottom: 0.5rem; color: #334155;">
                        Nama Kepala Keluarga <span style="color: #ef4444;">*</span>
                    </label>
                    <input type="text" name="nama_kepala_keluarga" value="{{ old('nama_kepala_keluarga') }}" placeholder="Masukkan nama kepala keluarga" required style="width: 100%; padding: 0.65rem 1rem; border: 1px solid #cbd5e1; border-radius: 0.5rem; outline: none; background: #ffffff;">
                </div>

                <!-- Kolom Kanan: RW -->
                <div>
                    <label style="display: block; font-weight: 600; font-size: 0.875rem; margin-bottom: 0.5rem; color: #334155;">
                        RW <span style="color: #ef4444;">*</span>
                    </label>
                    <select name="rw" required style="width: 100%; padding: 0.65rem 1rem; border: 1px solid #cbd5e1; border-radius: 0.5rem; outline: none; background: #ffffff; color: #64748b;">
                        <option value="">Pilih RW</option>
                        <option value="01" {{ old('rw') == '01' ? 'selected' : '' }}>01</option>
                        <option value="02" {{ old('rw') == '02' ? 'selected' : '' }}>02</option>
                    </select>
                </div>

            </div>

            <!-- Baris Ketiga -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem;">
                
                <!-- Kolom Kiri: Alamat -->
                <div>
                    <label style="display: block; font-weight: 600; font-size: 0.875rem; margin-bottom: 0.5rem; color: #334155;">
                        Alamat <span style="color: #ef4444;">*</span>
                    </label>
                    <textarea name="alamat" rows="3" placeholder="Masukkan alamat lengkap" required style="width: 100%; padding: 0.65rem 1rem; border: 1px solid #cbd5e1; border-radius: 0.5rem; outline: none; background: #ffffff; resize: none;">{{ old('alamat') }}</textarea>
                </div>

                <!-- Kolom Kanan: No. HP -->
                <div>
                    <label style="display: block; font-weight: 600; font-size: 0.875rem; margin-bottom: 0.5rem; color: #334155;">
                        No. HP <span style="color: #ef4444;">*</span>
                    </label>
                    <input type="text" name="no_hp" value="{{ old('no_hp') }}" placeholder="08xxxxxxx" required style="width: 100%; padding: 0.65rem 1rem; border: 1px solid #cbd5e1; border-radius: 0.5rem; outline: none; background: #ffffff;">
                </div>

            </div>

            <!-- Status -->
            <div style="margin-bottom: 2rem;">
                <label style="display: block; font-weight: 600; font-size: 0.875rem; margin-bottom: 0.75rem; color: #334155;">Status</label>
                <div style="display: flex; gap: 2rem;">
                    <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer; font-size: 0.9rem; color: #334155;">
                        <input type="radio" name="status" value="Aktif" checked style="accent-color: #2563eb; width: 1rem; height: 1rem;"> Aktif
                    </label>
                    <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer; font-size: 0.9rem; color: #334155;">
                        <input type="radio" name="status" value="Tidak Aktif" {{ old('status') == 'Tidak Aktif' ? 'checked' : '' }} style="accent-color: #2563eb; width: 1rem; height: 1rem;"> Tidak Aktif
                    </label>
                </div>
            </div>

            <!-- Tombol Aksi Batal & Simpan -->
            <div style="display: flex; justify-content: flex-end; gap: 0.75rem; border-top: 1px solid #f1f5f9; padding-top: 1.5rem;">
                <a href="{{ route('warga.index') }}" style="background: #ffffff; color: #334155; border: 1px solid #cbd5e1; padding: 0.65rem 1.75rem; border-radius: 0.5rem; text-decoration: none; font-weight: 600; font-size: 0.9rem;">
                    Batal
                </a>
                <button type="submit" style="background: #2563eb; color: #ffffff; padding: 0.65rem 2rem; border-radius: 0.5rem; border: none; font-weight: 600; font-size: 0.9rem; cursor: pointer;">
                    Simpan
                </button>
            </div>

        </form>

    </div>

</div>

@endsection