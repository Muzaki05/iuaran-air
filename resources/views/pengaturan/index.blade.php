@extends('layouts.app')

@section('title', 'Pengaturan Sistem')
@section('subtitle', 'Kelola pengaturan aplikasi sesuai kebutuhan Desa Cibuntu')

@section('content')
<style>
    .pengaturan-page { color: #0f172a; font-family: inherit; }

    .pengaturan-page__banner {
        display: flex;
        align-items: center;
        gap: 1rem;
        background: #eff6ff;
        border: 1px solid #dbeafe;
        border-radius: 0.75rem;
        padding: 1.15rem 1.5rem;
        margin-bottom: 1.25rem;
    }
    .pengaturan-page__banner-icon {
        width: 3rem;
        height: 3rem;
        border-radius: 0.65rem;
        background: #2563eb;
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .pengaturan-page__banner h2 {
        margin: 0;
        font-size: 1.25rem;
        font-weight: 700;
        color: #0f172a;
    }
    .pengaturan-page__banner p {
        margin: 0.2rem 0 0;
        font-size: 0.875rem;
        color: #475569;
    }

    .pengaturan-page__grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 1.25rem;
        align-items: start;
    }

    .pengaturan-page__card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 0.75rem;
        padding: 1.35rem 1.5rem;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
    }

    .pengaturan-page__card-head {
        display: flex;
        align-items: flex-start;
        gap: 0.875rem;
        margin-bottom: 1.1rem;
    }
    .pengaturan-page__card-icon {
        width: 2.6rem;
        height: 2.6rem;
        border-radius: 0.6rem;
        background: #eff6ff;
        color: #2563eb;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .pengaturan-page__card-title {
        margin: 0;
        font-size: 1.05rem;
        font-weight: 700;
        color: #0f172a;
    }
    .pengaturan-page__card-sub {
        margin: 0.2rem 0 0;
        font-size: 0.813rem;
        color: #64748b;
    }

    .pengaturan-page__info-list {
        display: grid;
        grid-template-columns: 150px 1fr;
        gap: 0.55rem 0.75rem;
        font-size: 0.875rem;
        margin-bottom: 1.1rem;
        padding: 0.85rem 1rem;
        background: #f8fafc;
        border: 1px solid #f1f5f9;
        border-radius: 0.6rem;
    }
    .pengaturan-page__info-label {
        color: #475569;
        font-weight: 600;
    }
    .pengaturan-page__info-val {
        color: #0f172a;
        font-weight: 600;
    }

    .pengaturan-page__form-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.75rem;
        margin-bottom: 1rem;
    }
    .pengaturan-page__field label {
        display: block;
        font-size: 0.781rem;
        font-weight: 600;
        color: #475569;
        margin-bottom: 0.3rem;
    }
    .pengaturan-page__field input,
    .pengaturan-page__field select {
        width: 100%;
        padding: 0.5rem 0.7rem;
        border: 1px solid #cbd5e1;
        border-radius: 0.45rem;
        font-size: 0.84rem;
        color: #0f172a;
        background: #fff;
    }
    .pengaturan-page__hint {
        display: block;
        font-size: 0.75rem;
        color: #64748b;
        margin-top: 0.25rem;
    }

    .pengaturan-page__btn-primary {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0.55rem 1rem;
        background: #2563eb;
        color: #fff;
        border: 0;
        border-radius: 0.5rem;
        font-size: 0.84rem;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
    }
    .pengaturan-page__btn-primary:hover { background: #1d4ed8; }

    .pengaturan-page__btn-outline {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0.55rem 1rem;
        background: #fff;
        color: #0f172a;
        border: 1px solid #cbd5e1;
        border-radius: 0.5rem;
        font-size: 0.84rem;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
    }
    .pengaturan-page__btn-outline:hover {
        background: #f8fafc;
        border-color: #94a3b8;
    }

    .pengaturan-page__table-wrap { overflow-x: auto; margin-bottom: 1rem; }
    .pengaturan-page table { width: 100%; border-collapse: collapse; font-size: 0.84rem; }
    .pengaturan-page th,
    .pengaturan-page td {
        padding: 0.65rem 0.6rem;
        border-bottom: 1px solid #f1f5f9;
        text-align: left;
        vertical-align: middle;
    }
    .pengaturan-page th {
        color: #475569;
        font-weight: 700;
        font-size: 0.781rem;
        background: #f8fafc;
    }

    .pengaturan-page__backup-box {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 0.75rem;
        padding: 0.85rem 1rem;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 0.6rem;
        margin-bottom: 1.1rem;
        flex-wrap: wrap;
    }
    .pengaturan-page__badge-aman {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        padding: 0.25rem 0.7rem;
        border-radius: 9999px;
        font-size: 0.75rem;
        font-weight: 700;
        background: #dcfce7;
        color: #166534;
    }

    .pengaturan-modal {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.45);
        z-index: 1050;
        align-items: center;
        justify-content: center;
        padding: 1rem;
    }
    .pengaturan-modal.active { display: flex; }
    .pengaturan-modal__box {
        width: 100%;
        max-width: 460px;
        background: #fff;
        border-radius: 0.75rem;
        padding: 1.35rem 1.5rem;
        box-shadow: 0 20px 35px rgba(15, 23, 42, 0.2);
    }

    @media (max-width: 960px) {
        .pengaturan-page__grid { grid-template-columns: 1fr; }
    }
    @media (max-width: 640px) {
        .pengaturan-page__form-grid { grid-template-columns: 1fr; }
    }
</style>

<div class="pengaturan-page">
    <!-- Banner Judul -->
    <div class="pengaturan-page__banner">
        <div class="pengaturan-page__banner-icon">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
        </div>
        <div>
            <h2>Pengaturan Sistem</h2>
            <p>Kelola pengaturan aplikasi sesuai kebutuhan Desa Cibuntu.</p>
        </div>
    </div>

    <!-- Validasi -->
    @if ($errors->any())
        <div role="alert" style="margin-bottom: 1.15rem; padding: 0.85rem 1rem; color: #991b1b; background: #fee2e2; border: 1px solid #fecaca; border-radius: 0.5rem; font-size: 0.84rem;">
            <ul style="margin: 0; padding-left: 1.2rem;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="pengaturan-page__grid">
        <!-- KARTU 1: INFORMASI DESA & PENGELOLA -->
        <div class="pengaturan-page__card">
            <div class="pengaturan-page__card-head">
                <div class="pengaturan-page__card-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>
                </div>
                <div>
                    <h3 class="pengaturan-page__card-title">Informasi Desa &amp; Pengelola</h3>
                    <p class="pengaturan-page__card-sub">Kelola informasi dasar desa dan kontak pengelola sistem.</p>
                </div>
            </div>

            <div class="pengaturan-page__info-list">
                <span class="pengaturan-page__info-label">Nama Desa</span>
                <span class="pengaturan-page__info-val">: {{ $pengaturan->nama_desa }}</span>

                <span class="pengaturan-page__info-label">Kecamatan</span>
                <span class="pengaturan-page__info-val">: {{ $pengaturan->kecamatan }}</span>

                <span class="pengaturan-page__info-label">Kabupaten</span>
                <span class="pengaturan-page__info-val">: {{ $pengaturan->kabupaten }}</span>

                <span class="pengaturan-page__info-label">Nama Pengelola</span>
                <span class="pengaturan-page__info-val">: {{ $pengaturan->nama_pengelola }}</span>

                <span class="pengaturan-page__info-label">Kontak Pengelola</span>
                <span class="pengaturan-page__info-val">: {{ $pengaturan->kontak_pengelola ?? '-' }}</span>
            </div>

            <form action="{{ route('pengaturan.desa.update') }}" method="POST">
                @csrf
                @method('PUT')

                <div class="pengaturan-page__form-grid">
                    <div class="pengaturan-page__field">
                        <label for="nama_desa">Nama Desa</label>
                        <input id="nama_desa" type="text" name="nama_desa" value="{{ old('nama_desa', $pengaturan->nama_desa) }}" required>
                    </div>
                    <div class="pengaturan-page__field">
                        <label for="kecamatan">Kecamatan</label>
                        <input id="kecamatan" type="text" name="kecamatan" value="{{ old('kecamatan', $pengaturan->kecamatan) }}" required>
                    </div>
                    <div class="pengaturan-page__field">
                        <label for="kabupaten">Kabupaten</label>
                        <input id="kabupaten" type="text" name="kabupaten" value="{{ old('kabupaten', $pengaturan->kabupaten) }}" required>
                    </div>
                    <div class="pengaturan-page__field">
                        <label for="nama_pengelola">Nama Pengelola</label>
                        <input id="nama_pengelola" type="text" name="nama_pengelola" value="{{ old('nama_pengelola', $pengaturan->nama_pengelola) }}" required>
                    </div>
                    <div class="pengaturan-page__field">
                        <label for="kontak_pengelola">Kontak Pengelola</label>
                        <input id="kontak_pengelola" type="text" name="kontak_pengelola" value="{{ old('kontak_pengelola', $pengaturan->kontak_pengelola) }}">
                    </div>
                    <div class="pengaturan-page__field">
                        <label for="tarif_iuran_air">Tarif Iuran Air (Rp)</label>
                        <input id="tarif_iuran_air" type="number" name="tarif_iuran_air" value="{{ old('tarif_iuran_air', $pengaturan->tarif_iuran_air) }}">
                    </div>
                </div>

                <button type="submit" class="pengaturan-page__btn-primary">
                    Simpan Perubahan
                </button>
            </form>
        </div>

        <!-- KARTU 2: PENGGUNA & HAK AKSES -->
        <div class="pengaturan-page__card">
            <div class="pengaturan-page__card-head">
                <div class="pengaturan-page__card-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                </div>
                <div>
                    <h3 class="pengaturan-page__card-title">Pengguna &amp; Hak Akses</h3>
                    <p class="pengaturan-page__card-sub">Kelola pengguna dan atur hak akses berdasarkan peran.</p>
                </div>
            </div>

            <div class="pengaturan-page__table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Role</th>
                            <th>Deskripsi Hak Akses</th>
                            <th style="text-align: right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td style="font-weight: 700;">Admin ({{ $roleCounts['admin'] ?? 0 }})</td>
                            <td style="color: #475569;">Akses penuh terhadap semua fitur.</td>
                            <td style="text-align: right;">
                                <button type="button" class="pengaturan-page__btn-outline" style="padding: 0.35rem 0.65rem; font-size: 0.781rem;" onclick="openHakAksesModal('admin')">
                                    Kelola
                                </button>
                            </td>
                        </tr>
                        <tr>
                            <td style="font-weight: 700;">Petugas ({{ $roleCounts['petugas'] ?? 0 }})</td>
                            <td style="color: #475569;">Kelola data warga, tagihan, dan pembayaran sesuai RT.</td>
                            <td style="text-align: right;">
                                <button type="button" class="pengaturan-page__btn-outline" style="padding: 0.35rem 0.65rem; font-size: 0.781rem;" onclick="openHakAksesModal('petugas')">
                                    Kelola
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <button type="button" class="pengaturan-page__btn-primary" onclick="openTambahUserModal()">
                + Tambah Pengguna
            </button>
        </div>

        <!-- KARTU 3: BACKUP & PEMELIHARAAN SISTEM -->
        <div class="pengaturan-page__card" style="grid-column: 1 / -1;">
            <div class="pengaturan-page__card-head">
                <div class="pengaturan-page__card-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><ellipse cx="12" cy="5" rx="9" ry="3"></ellipse><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"></path><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"></path></svg>
                </div>
                <div>
                    <h3 class="pengaturan-page__card-title">Backup &amp; Pemeliharaan Sistem</h3>
                    <p class="pengaturan-page__card-sub">Lakukan backup database secara berkala untuk menjaga keamanan data.</p>
                </div>
            </div>

            <div class="pengaturan-page__backup-box">
                <div>
                    <div style="font-weight: 700; font-size: 0.875rem; color: #0f172a;">Backup Database Terakhir</div>
                    <div style="font-size: 0.813rem; color: #64748b; margin-top: 0.15rem;">
                        {{ $pengaturan->last_backup_at ? $pengaturan->last_backup_at->translatedFormat('d M Y, H:i') . ' WIB' : 'Belum pernah dilakukan' }}
                        @if ($pengaturan->last_backup_file)
                            &middot; <span style="color: #334155;">{{ $pengaturan->last_backup_file }}</span>
                        @endif
                    </div>
                </div>
                <span class="pengaturan-page__badge-aman">&#10003; Aman</span>
            </div>

            <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                <form action="{{ route('pengaturan.backup') }}" method="POST" style="margin: 0;">
                    @csrf
                    <button type="submit" class="pengaturan-page__btn-primary">
                        Backup Sekarang
                    </button>
                </form>

                <form action="{{ route('pengaturan.clear-cache') }}" method="POST" style="margin: 0;">
                    @csrf
                    <button type="submit" class="pengaturan-page__btn-outline">
                        Bersihkan Cache
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- MODAL TAMBAH PENGGUNA -->
<div id="modalTambahUser" class="pengaturan-modal" onclick="if(event.target===this) closeModal('modalTambahUser')">
    <div class="pengaturan-modal__box">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1rem;">
            <h4 style="margin:0; font-size:1rem; font-weight:700;">Tambah Pengguna Baru</h4>
            <button type="button" onclick="closeModal('modalTambahUser')" style="background:none; border:0; font-size:1.25rem; cursor:pointer; color:#64748b;">&times;</button>
        </div>

        <form action="{{ route('pengaturan.pengguna.store') }}" method="POST">
            @csrf
            <div style="display:flex; flex-direction:column; gap:0.75rem;">
                <div class="pengaturan-page__field">
                    <label for="user_name">Nama Lengkap</label>
                    <input id="user_name" type="text" name="name" value="{{ old('name') }}" required>
                </div>
                <div class="pengaturan-page__field">
                    <label for="user_email">Email</label>
                    <input id="user_email" type="email" name="email" value="{{ old('email') }}" required>
                </div>
                @if ($hasRoleColumn ?? false)
                    <div class="pengaturan-page__field">
                        <label for="user_role">Role</label>
                        <select id="user_role" name="role" onchange="toggleRtField('user_role', 'fieldTambahRt', 'user_rt')">
                            <option value="admin" {{ old('role') === 'admin' ? 'selected' : '' }}>Admin</option>
                            <option value="petugas" {{ old('role', 'petugas') === 'petugas' ? 'selected' : '' }}>Petugas</option>
                        </select>
                    </div>
                @endif
                @if ($hasRtColumn ?? false)
                    <div id="fieldTambahRt" class="pengaturan-page__field">
                        <label for="user_rt">Wilayah RT (Khusus Petugas / RT)</label>
                        <input id="user_rt" type="text" name="rt" value="{{ old('rt') }}" placeholder="Contoh: 01 atau 001" maxlength="10">
                        <span class="pengaturan-page__hint">Samakan format RT dengan data warga (misal: 01 atau 001).</span>
                    </div>
                @endif
                <div class="pengaturan-page__field">
                    <label for="user_password">Password</label>
                    <input id="user_password" type="password" name="password" required>
                </div>
                <div class="pengaturan-page__field">
                    <label for="user_password_confirmation">Konfirmasi Password</label>
                    <input id="user_password_confirmation" type="password" name="password_confirmation" required>
                </div>
            </div>

            <div style="display:flex; justify-content:flex-end; gap:0.5rem; margin-top:1.15rem;">
                <button type="button" class="pengaturan-page__btn-outline" onclick="closeModal('modalTambahUser')">Batal</button>
                <button type="submit" class="pengaturan-page__btn-primary">Simpan Pengguna</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL KELOLA HAK AKSES -->
<div id="modalHakAkses" class="pengaturan-modal" onclick="if(event.target===this) closeModal('modalHakAkses')">
    <div class="pengaturan-modal__box">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1rem;">
            <h4 style="margin:0; font-size:1rem; font-weight:700;">Kelola Hak Akses Pengguna</h4>
            <button type="button" onclick="closeModal('modalHakAkses')" style="background:none; border:0; font-size:1.25rem; cursor:pointer; color:#64748b;">&times;</button>
        </div>

        <form action="{{ route('pengaturan.hak-akses.update') }}" method="POST">
            @csrf
            @method('PUT')
            <div style="display:flex; flex-direction:column; gap:0.75rem;">
                <div class="pengaturan-page__field">
                    <label for="akses_user_id">Pilih Pengguna</label>
                    <select id="akses_user_id" name="user_id" required onchange="syncUserRt()">
                        @foreach ($users as $u)
                            <option
                                value="{{ $u->id }}"
                                data-role="{{ $u->role ?? 'petugas' }}"
                                data-rt="{{ $u->rt ?? '' }}"
                            >
                                {{ $u->name }} ({{ $u->email }}){{ !empty($u->rt) ? ' - RT ' . $u->rt : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="pengaturan-page__field">
                    <label for="akses_role">Role Hak Akses</label>
                    <select id="akses_role" name="role" required onchange="toggleRtField('akses_role', 'fieldEditRt', 'akses_rt')">
                        <option value="admin">Admin</option>
                        <option value="petugas">Petugas</option>
                    </select>
                </div>
                @if ($hasRtColumn ?? false)
                    <div id="fieldEditRt" class="pengaturan-page__field">
                        <label for="akses_rt">Wilayah RT (Khusus Petugas / RT)</label>
                        <input id="akses_rt" type="text" name="rt" value="" placeholder="Contoh: 01 atau 001" maxlength="10">
                        <span class="pengaturan-page__hint">Isi nomor RT yang dipegang oleh petugas ini.</span>
                    </div>
                @endif
            </div>

            <div style="display:flex; justify-content:flex-end; gap:0.5rem; margin-top:1.15rem;">
                <button type="button" class="pengaturan-page__btn-outline" onclick="closeModal('modalHakAkses')">Batal</button>
                <button type="submit" class="pengaturan-page__btn-primary">Update Hak Akses</button>
            </div>
        </form>
    </div>
</div>

<script>
    function toggleRtField(roleSelectId, wrapperId, inputId) {
        const roleSelect = document.getElementById(roleSelectId);
        const wrapper = document.getElementById(wrapperId);
        const input = document.getElementById(inputId);

        if (!roleSelect || !wrapper) return;

        const isPetugas = roleSelect.value === 'petugas';
        wrapper.style.display = isPetugas ? 'block' : 'none';

        if (input && !isPetugas) {
            input.value = '';
        }
    }

    function syncUserRt() {
        const userSelect = document.getElementById('akses_user_id');
        const roleSelect = document.getElementById('akses_role');
        const rtInput = document.getElementById('akses_rt');

        if (!userSelect) return;
        const selectedOption = userSelect.options[userSelect.selectedIndex];
        if (!selectedOption) return;

        const userRole = selectedOption.getAttribute('data-role');
        const userRt = selectedOption.getAttribute('data-rt') || '';

        if (roleSelect && userRole) {
            roleSelect.value = userRole;
        }
        if (rtInput) {
            rtInput.value = userRt;
        }

        toggleRtField('akses_role', 'fieldEditRt', 'akses_rt');
    }

    function openTambahUserModal() {
        toggleRtField('user_role', 'fieldTambahRt', 'user_rt');
        document.getElementById('modalTambahUser').classList.add('active');
    }

    function openHakAksesModal(role) {
        const userSelect = document.getElementById('akses_user_id');
        const roleSelect = document.getElementById('akses_role');

        if (userSelect && role) {
            const matchingOption = Array.from(userSelect.options).find(
                opt => opt.getAttribute('data-role') === role
            );
            if (matchingOption) {
                userSelect.value = matchingOption.value;
                syncUserRt();
            } else if (roleSelect) {
                roleSelect.value = role;
                toggleRtField('akses_role', 'fieldEditRt', 'akses_rt');
            }
        } else {
            syncUserRt();
        }

        document.getElementById('modalHakAkses').classList.add('active');
    }

    function closeModal(id) {
        document.getElementById(id).classList.remove('active');
    }

    document.addEventListener('DOMContentLoaded', function () {
        toggleRtField('user_role', 'fieldTambahRt', 'user_rt');
        syncUserRt();
    });
</script>
@endsection