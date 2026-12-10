@extends('layouts.app')

@section('title', 'Data Warga')
@section('subtitle', 'Kelola data warga Desa Cibuntu')

@section('content')

@php
    $isPetugas = auth()->user()?->role === 'petugas';
    $rtLabel = $petugasRt ?? (auth()->user()?->rt ?? '-');

    $wargaCollection = $warga ?? collect();
    $isPaginated = is_object($wargaCollection) && method_exists($wargaCollection, 'total');
    $wargaTotalCount = $isPaginated ? $wargaCollection->total() : $wargaCollection->count();
    $wargaBaseOffset = ($isPaginated && method_exists($wargaCollection, 'currentPage'))
        ? (($wargaCollection->currentPage() - 1) * $wargaCollection->perPage())
        : 0;

    $totalWargaVal = $totalWarga ?? $wargaTotalCount;
    $wargaAktifVal = $wargaAktif ?? 0;
    $wargaNonaktifVal = $wargaNonaktif ?? max(0, $totalWargaVal - $wargaAktifVal);
    $totalRtVal = $totalRt ?? (is_countable($rtList ?? null) ? count($rtList) : 0);

    $aktifPctVal = $wargaAktifPct ?? ($totalWargaVal > 0 ? round(($wargaAktifVal / $totalWargaVal) * 100, 1) : 0);
    $nonaktifPctVal = $wargaNonaktifPct ?? ($totalWargaVal > 0 ? round(($wargaNonaktifVal / $totalWargaVal) * 100, 1) : 0);

    $selectedStatus = strtolower(str_replace(' ', '_', trim((string) request('status', ''))));
    $modalWargaList = ($semuaWargaAkun ?? collect())->isNotEmpty() ? $semuaWargaAkun : $wargaCollection;
@endphp

<div class="warga-page">

    @if ($errors->any())
        <div role="alert" style="margin-bottom: 1rem; padding: 0.85rem 1.1rem; color: #991b1b; background: #fef2f2; border: 1px solid #fca5a5; border-radius: 0.65rem; font-size: 0.875rem;">
            <ul style="margin: 0; padding-left: 1.2rem;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- 4 KARTU RINGKASAN -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
        <div style="background: #ffffff; border: 1px solid #bfdbfe; border-left: 4px solid #2563eb; border-radius: 0.85rem; padding: 1.15rem 1.25rem; box-shadow: 0 4px 14px rgba(15, 23, 42, 0.05); display: flex; align-items: center; gap: 1rem;">
            <div style="width: 46px; height: 46px; border-radius: 9999px; background: #dbeafe; color: #1d4ed8; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; flex-shrink: 0;">
                <i class="fa-solid fa-users"></i>
            </div>
            <div>
                <div style="font-size: 0.82rem; color: #475569; font-weight: 600;">Total Warga</div>
                <div style="font-size: 1.6rem; font-weight: 700; color: #0f172a; line-height: 1.2;">{{ $totalWargaVal }}</div>
            </div>
        </div>

        <div style="background: #ffffff; border: 1px solid #a7f3d0; border-left: 4px solid #059669; border-radius: 0.85rem; padding: 1.15rem 1.25rem; box-shadow: 0 4px 14px rgba(15, 23, 42, 0.05); display: flex; align-items: center; gap: 1rem;">
            <div style="width: 46px; height: 46px; border-radius: 9999px; background: #059669; color: #ffffff; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; flex-shrink: 0;">
                <i class="fa-solid fa-user-check"></i>
            </div>
            <div>
                <div style="font-size: 0.82rem; color: #475569; font-weight: 600;">Warga Aktif</div>
                <div style="font-size: 1.6rem; font-weight: 700; color: #0f172a; line-height: 1.2;">{{ $wargaAktifVal }}</div>
                <span style="display: inline-block; margin-top: 0.25rem; background: #dcfce7; color: #166534; font-size: 0.75rem; font-weight: 700; padding: 0.1rem 0.55rem; border-radius: 9999px;">
                    {{ $aktifPctVal }}%
                </span>
            </div>
        </div>

        <div style="background: #ffffff; border: 1px solid #fed7aa; border-left: 4px solid #ea580c; border-radius: 0.85rem; padding: 1.15rem 1.25rem; box-shadow: 0 4px 14px rgba(15, 23, 42, 0.05); display: flex; align-items: center; gap: 1rem;">
            <div style="width: 46px; height: 46px; border-radius: 9999px; background: #ea580c; color: #ffffff; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; flex-shrink: 0;">
                <i class="fa-solid fa-user-xmark"></i>
            </div>
            <div>
                <div style="font-size: 0.82rem; color: #475569; font-weight: 600;">Tidak Aktif</div>
                <div style="font-size: 1.6rem; font-weight: 700; color: #0f172a; line-height: 1.2;">{{ $wargaNonaktifVal }}</div>
                <span style="display: inline-block; margin-top: 0.25rem; background: #ffedd5; color: #9a3412; font-size: 0.75rem; font-weight: 700; padding: 0.1rem 0.55rem; border-radius: 9999px;">
                    {{ $nonaktifPctVal }}%
                </span>
            </div>
        </div>

        <div style="background: #ffffff; border: 1px solid #ddd6fe; border-left: 4px solid #7c3aed; border-radius: 0.85rem; padding: 1.15rem 1.25rem; box-shadow: 0 4px 14px rgba(15, 23, 42, 0.05); display: flex; align-items: center; gap: 1rem;">
            <div style="width: 46px; height: 46px; border-radius: 9999px; background: #7c3aed; color: #ffffff; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; flex-shrink: 0;">
                <i class="fa-solid fa-map-location-dot"></i>
            </div>
            <div>
                <div style="font-size: 0.82rem; color: #475569; font-weight: 600;">Total RT</div>
                <div style="font-size: 1.6rem; font-weight: 700; color: #0f172a; line-height: 1.2;">{{ $totalRtVal }}</div>
            </div>
        </div>
    </div>

    <!-- HEADER AKSI ADMIN / INFO WILAYAH PETUGAS -->
    <div class="warga-page__header" style="display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap; margin-bottom: 1rem;">
        <div style="display: flex; gap: 0.65rem; align-items: center; flex-wrap: wrap;">
            @unless ($isPetugas)
                <a href="{{ route('warga.create') }}" style="text-decoration: none; display: inline-flex; align-items: center; gap: 0.5rem; background: #2563eb; color: #ffffff; padding: 0.68rem 1rem; border-radius: 0.5rem; font-weight: 600; font-size: 0.875rem;">
                    <i class="fa-solid fa-plus"></i> Tambah Warga
                </a>

                <button type="button" onclick="openImportModal()" style="background: #15803d; color: #ffffff; padding: 0.68rem 1rem; border-radius: 0.5rem; border: none; font-weight: 600; font-size: 0.875rem; cursor: pointer; display: inline-flex; align-items: center; gap: 0.5rem;">
                    <i class="fa-solid fa-file-excel"></i> Import Excel
                </button>

                <button type="button" onclick="openPopUpGenerateMassal()" style="background: #1d4ed8; color: #ffffff; padding: 0.68rem 1rem; border-radius: 0.5rem; border: none; font-weight: 600; font-size: 0.875rem; cursor: pointer; display: inline-flex; align-items: center; gap: 0.5rem; box-shadow: 0 3px 10px rgba(29, 78, 216, 0.25);">
                    <i class="fa-solid fa-user-plus"></i> Generate Akun
                </button>

                <a href="{{ route('warga.template-excel') }}" style="text-decoration: none; display: inline-flex; align-items: center; gap: 0.5rem; background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; padding: 0.68rem 1rem; border-radius: 0.5rem; font-weight: 600; font-size: 0.875rem;">
                    <i class="fa-solid fa-download"></i> Download Template Excel
                </a>
            @else
                <div style="background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; padding: 0.65rem 0.95rem; border-radius: 0.5rem; font-size: 0.85rem; font-weight: 500; display: inline-flex; align-items: center; gap: 0.5rem;">
                    <i class="fa-solid fa-circle-info"></i>
                    <span>Data warga di bawah ini hanya untuk wilayah RT Anda (RT {{ $rtLabel }}).</span>
                </div>
            @endunless
        </div>

        @unless ($isPetugas)
            <div style="background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; padding: 0.55rem 0.9rem; border-radius: 0.6rem; font-size: 0.8rem; font-weight: 500; display: inline-flex; align-items: center; gap: 0.45rem;">
                <i class="fa-solid fa-circle-info"></i>
                <span>Klik <strong>Generate Akun</strong> untuk membuat akun warga dengan password berbeda.</span>
            </div>
        @endunless
    </div>

    <!-- KARTU FILTER & TABEL DATA WARGA -->
    <div class="warga-page__card" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 0.85rem; padding: 1.25rem; box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);">

        <!-- BAR PENCARIAN & FILTER -->
        <form action="{{ route('warga.index') }}" method="GET" style="display: flex; flex-wrap: wrap; gap: 0.75rem; align-items: center; justify-content: space-between; margin-bottom: 1.25rem;">
            <div style="position: relative; flex: 1; min-width: 240px; max-width: 360px;">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama kepala keluarga atau NIK..." style="width: 100%; padding: 0.62rem 1rem 0.62rem 2.4rem; border: 1px solid #94a3b8; border-radius: 0.5rem; outline: none; background: #ffffff; color: #0f172a; font-size: 0.875rem;">
                <i class="fa-solid fa-search" style="position: absolute; left: 0.85rem; top: 50%; transform: translateY(-50%); color: #64748b;"></i>
            </div>

            <div style="display: flex; gap: 0.65rem; align-items: center; flex-wrap: wrap;">
                <select name="status" onchange="this.form.submit()" style="padding: 0.62rem 0.9rem; border: 1px solid #94a3b8; border-radius: 0.5rem; background: #f8fafc; color: #0f172a; font-weight: 600; font-size: 0.85rem; cursor: pointer; outline: none;">
                    <option value="">Semua Status</option>
                    <option value="aktif" {{ $selectedStatus === 'aktif' ? 'selected' : '' }}>Aktif</option>
                    <option value="tidak_aktif" {{ $selectedStatus === 'tidak_aktif' ? 'selected' : '' }}>Tidak Aktif</option>
                </select>

                @unless ($isPetugas)
                    <select name="rt" onchange="this.form.submit()" style="padding: 0.62rem 0.9rem; border: 1px solid #94a3b8; border-radius: 0.5rem; background: #f8fafc; color: #0f172a; font-weight: 600; font-size: 0.85rem; cursor: pointer; outline: none;">
                        <option value="">Semua RT</option>
                        @foreach ($rtList ?? [] as $rtOption)
                            <option value="{{ $rtOption }}" {{ request('rt') == $rtOption ? 'selected' : '' }}>RT {{ $rtOption }}</option>
                        @endforeach
                    </select>
                @endunless

                @if (request()->hasAny(['search', 'status', 'rt']) && (request('search') || request('status') || request('rt')))
                    <a href="{{ route('warga.index') }}" style="text-decoration: none; padding: 0.62rem 0.9rem; border-radius: 0.5rem; border: 1px solid #cbd5e1; background: #ffffff; color: #334155; font-size: 0.85rem; font-weight: 600;">
                        Reset
                    </a>
                @endif
            </div>
        </form>

        <div class="warga-page__table-wrapper">
            <table class="warga-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>NIK</th>
                        <th>Nama Kepala Keluarga</th>
                        <th>Alamat</th>
                        <th>RT</th>
                        <th>RW</th>
                        <th>No. HP</th>
                        <th>Status</th>
                        @unless ($isPetugas)
                            <th>Akun Warga</th>
                        @endunless
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($wargaCollection as $item)
                        @php
                            $isItemAktif = strtolower(trim((string) ($item->status ?? ''))) === 'aktif';
                            $statusLabel = $isItemAktif ? 'Aktif' : 'Tidak Aktif';
                            $hasAccount = (bool) ($item->punya_akun ?? false);
                        @endphp
                        <tr>
                            <td>{{ $wargaBaseOffset + $loop->iteration }}</td>
                            <td>{{ $item->nik }}</td>
                            <td><strong>{{ $item->nama_kepala_keluarga }}</strong></td>
                            <td>{{ $item->alamat }}</td>
                            <td><span class="warga-rt-pill">{{ $item->rt }}</span></td>
                            <td>{{ $item->rw }}</td>
                            <td>{{ $item->no_hp ?? '-' }}</td>
                            <td>
                                @if ($isItemAktif)
                                    <span style="display: inline-block; background: #dcfce7; color: #166534; border: 1px solid #86efac; padding: 0.2rem 0.65rem; border-radius: 9999px; font-size: 0.78rem; font-weight: 700;">
                                        Aktif
                                    </span>
                                @else
                                    <span style="display: inline-block; background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; padding: 0.2rem 0.65rem; border-radius: 9999px; font-size: 0.78rem; font-weight: 700;">
                                        Tidak Aktif
                                    </span>
                                @endif
                            </td>
                            @unless ($isPetugas)
                                <td>
                                    @if ($hasAccount)
                                        <div style="display: grid; gap: 0.3rem;">
                                            <span style="display: inline-flex; align-items: center; gap: 0.3rem; background: #dcfce7; color: #166534; border: 1px solid #86efac; padding: 0.2rem 0.65rem; border-radius: 9999px; font-size: 0.76rem; font-weight: 700; white-space: nowrap; width: fit-content;">
                                                <i class="fa-solid fa-user-check"></i> Aktif
                                            </span>
                                            <span style="font-size: 0.75rem; color: #475569; overflow-wrap: anywhere;">
                                                {{ $item->akun_email ?? '-' }}
                                            </span>
                                        </div>
                                    @else
                                        <span style="display: inline-flex; align-items: center; gap: 0.3rem; background: #ffedd5; color: #9a3412; border: 1px solid #fdba74; padding: 0.2rem 0.65rem; border-radius: 9999px; font-size: 0.76rem; font-weight: 700; white-space: nowrap;">
                                            <i class="fa-solid fa-user-clock"></i> Belum Dibuat
                                        </span>
                                    @endif
                                </td>
                            @endunless
                            <td>
                                @if ($isPetugas)
                                    @php
                                        $wargaPayload = [
                                            'id' => $item->id,
                                            'nik' => $item->nik,
                                            'nama' => $item->nama_kepala_keluarga,
                                            'alamat' => $item->alamat,
                                            'rt' => $item->rt,
                                            'rw' => $item->rw,
                                            'no_hp' => $item->no_hp ?? '-',
                                            'status' => $statusLabel,
                                            'detail_url' => route('warga.show', $item->id),
                                            'tagihan_url' => route('tagihan.index', ['search' => $item->nik]),
                                        ];
                                    @endphp

                                    <div style="position: relative; display: inline-flex; gap: 0.4rem; align-items: center;">
                                        <button type="button" title="Lihat Detail" onclick='openDetailModal(@json($wargaPayload))' style="background: #0284c7; color: #ffffff; border: none; width: 34px; height: 34px; border-radius: 0.5rem; cursor: pointer; display: inline-flex; align-items: center; justify-content: center;">
                                            <i class="fa-solid fa-eye"></i>
                                        </button>

                                        <button type="button" title="Opsi Lainnya" onclick="toggleActionMenu(event, {{ $item->id }})" style="background: #ffffff; color: #334155; border: 1px solid #cbd5e1; width: 34px; height: 34px; border-radius: 0.5rem; cursor: pointer; display: inline-flex; align-items: center; justify-content: center;">
                                            <i class="fa-solid fa-ellipsis-vertical"></i>
                                        </button>

                                        <div id="actionMenu-{{ $item->id }}" class="petugas-action-menu" style="display: none; position: fixed; min-width: 215px; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 0.75rem; box-shadow: 0 12px 28px rgba(15, 23, 42, 0.14); padding: 0.4rem; z-index: 999; text-align: left;">
                                            <button type="button" onclick='openRequestChangeModal(@json($wargaPayload))' style="width: 100%; background: transparent; border: none; padding: 0.55rem 0.7rem; border-radius: 0.5rem; display: flex; align-items: center; gap: 0.6rem; color: #1e293b; font-size: 0.875rem; cursor: pointer; text-align: left;">
                                                <i class="fa-regular fa-pen-to-square" style="color: #475569; width: 16px;"></i>
                                                <span>Ajukan perubahan data</span>
                                            </button>

                                            <a href="{{ route('tagihan.index', ['search' => $item->nik]) }}" style="width: 100%; text-decoration: none; padding: 0.55rem 0.7rem; border-radius: 0.5rem; display: flex; align-items: center; gap: 0.6rem; color: #1e293b; font-size: 0.875rem;">
                                                <i class="fa-solid fa-clock-rotate-left" style="color: #475569; width: 16px;"></i>
                                                <span>Riwayat tagihan</span>
                                            </a>

                                            <button type="button" onclick="copyPhoneNumber('{{ $item->no_hp ?? '' }}')" style="width: 100%; background: transparent; border: none; padding: 0.55rem 0.7rem; border-radius: 0.5rem; display: flex; align-items: center; gap: 0.6rem; color: #1e293b; font-size: 0.875rem; cursor: pointer; text-align: left;">
                                                <i class="fa-regular fa-copy" style="color: #475569; width: 16px;"></i>
                                                <span>Salin nomor HP</span>
                                            </button>
                                        </div>
                                    </div>
                                @else
                                    @php
                                        $wargaBuatAkunPayload = [
                                            'id' => $item->id,
                                            'nama' => $item->nama_kepala_keluarga,
                                            'nik' => $item->nik,
                                            'rt' => $item->rt,
                                            'email' => $item->akun_email ?? ($item->email ?? '-'),
                                        ];
                                    @endphp
                                    <div style="display: flex; gap: 0.35rem; align-items: center;">
                                        <a href="{{ route('warga.show', $item->id) }}" title="Detail" style="background: #0284c7; color: white; padding: 0.4rem 0.6rem; border-radius: 0.375rem; text-decoration: none;">
                                            <i class="fa-solid fa-eye"></i>
                                        </a>
                                        <a href="{{ route('warga.edit', $item->id) }}" title="Edit" style="background: #2563eb; color: white; padding: 0.4rem 0.6rem; border-radius: 0.375rem; text-decoration: none;">
                                            <i class="fa-solid fa-pen"></i>
                                        </a>
                                        @unless ($hasAccount)
                                            <button type="button" title="Buat Akun Warga" onclick='openPopUpBuatAkunWarga(@json($wargaBuatAkunPayload))' style="background: #059669; color: white; border: none; padding: 0.4rem 0.6rem; border-radius: 0.375rem; cursor: pointer;">
                                                <i class="fa-solid fa-user-plus"></i>
                                            </button>
                                        @endunless
                                        <form action="{{ route('warga.destroy', $item->id) }}" method="POST" style="display: inline;" onsubmit="return confirm('Yakin ingin menghapus data ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="Hapus" style="background: #dc2626; color: white; border: none; padding: 0.4rem 0.6rem; border-radius: 0.375rem; cursor: pointer;">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $isPetugas ? 9 : 10 }}" class="warga-table__empty">
                                <i class="fa-solid fa-users" style="font-size: 2rem; color: #94a3b8; margin-bottom: 0.5rem; display: block;"></i>
                                <strong>Belum ada data warga</strong><br>
                                <span style="color: #64748b;">Data warga belum tersedia.</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($isPaginated && method_exists($wargaCollection, 'hasPages') && $wargaCollection->hasPages())
            <div class="warga-page__pagination">
                {{ $wargaCollection->links() }}
            </div>
        @endif

    </div>

</div>

<!-- TOAST NOTIFIKASI KECIL -->
<div id="wargaToast" style="display: none; position: fixed; bottom: 1.5rem; right: 1.5rem; background: #0f172a; color: #ffffff; padding: 0.75rem 1.1rem; border-radius: 0.65rem; font-size: 0.875rem; font-weight: 500; box-shadow: 0 10px 25px rgba(15, 23, 42, 0.25); z-index: 2000;"></div>

@if ($isPetugas)
    <!-- MODAL POP-UP DETAIL WARGA (TOMBOL MATA) -->
    <div id="detailWargaModal" onclick="if(event.target === this) closeDetailModal()" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.45); z-index: 1500; align-items: center; justify-content: center; padding: 1rem;">
        <div style="background: #ffffff; border-radius: 1rem; width: 100%; max-width: 460px; box-shadow: 0 20px 40px rgba(15, 23, 42, 0.2); overflow: hidden;">
            <div style="padding: 1.15rem 1.5rem; border-bottom: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between;">
                <div style="display: flex; align-items: center; gap: 0.6rem;">
                    <span style="width: 34px; height: 34px; border-radius: 0.5rem; background: #e0f2fe; color: #0284c7; display: inline-flex; align-items: center; justify-content: center;">
                        <i class="fa-solid fa-eye"></i>
                    </span>
                    <h3 style="margin: 0; font-size: 1.05rem; font-weight: 700; color: #0f172a;">Detail Data Warga</h3>
                </div>
                <button type="button" onclick="closeDetailModal()" style="background: transparent; border: none; font-size: 1.15rem; color: #64748b; cursor: pointer;">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div style="padding: 1.25rem 1.5rem; display: grid; gap: 0.75rem; font-size: 0.9rem;">
                <div style="display: flex; justify-content: space-between; gap: 1rem; border-bottom: 1px dashed #e2e8f0; padding-bottom: 0.5rem;">
                    <span style="color: #64748b;">NIK</span>
                    <strong id="detailNik" style="color: #0f172a;">-</strong>
                </div>
                <div style="display: flex; justify-content: space-between; gap: 1rem; border-bottom: 1px dashed #e2e8f0; padding-bottom: 0.5rem;">
                    <span style="color: #64748b;">Nama Kepala Keluarga</span>
                    <strong id="detailNama" style="color: #0f172a;">-</strong>
                </div>
                <div style="display: flex; justify-content: space-between; gap: 1rem; border-bottom: 1px dashed #e2e8f0; padding-bottom: 0.5rem;">
                    <span style="color: #64748b;">Alamat</span>
                    <strong id="detailAlamat" style="color: #0f172a; text-align: right;">-</strong>
                </div>
                <div style="display: flex; justify-content: space-between; gap: 1rem; border-bottom: 1px dashed #e2e8f0; padding-bottom: 0.5rem;">
                    <span style="color: #64748b;">RT / RW</span>
                    <strong id="detailRtRw" style="color: #1d4ed8;">-</strong>
                </div>
                <div style="display: flex; justify-content: space-between; gap: 1rem; border-bottom: 1px dashed #e2e8f0; padding-bottom: 0.5rem;">
                    <span style="color: #64748b;">Nomor HP</span>
                    <strong id="detailHp" style="color: #0f172a;">-</strong>
                </div>
                <div style="display: flex; justify-content: space-between; gap: 1rem;">
                    <span style="color: #64748b;">Status Warga</span>
                    <span id="detailStatus" style="display: inline-block; background: #dcfce7; color: #166534; padding: 0.2rem 0.65rem; border-radius: 9999px; font-size: 0.78rem; font-weight: 700;">Aktif</span>
                </div>
            </div>

            <div style="padding: 1rem 1.5rem; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end; gap: 0.65rem;">
                <a id="detailRiwayatLink" href="#" style="text-decoration: none; background: #eff6ff; color: #1d4ed8; padding: 0.55rem 0.9rem; border-radius: 0.5rem; font-size: 0.85rem; font-weight: 600;">
                    Riwayat Tagihan
                </a>
                <button type="button" onclick="closeDetailModal()" style="background: #2563eb; color: #ffffff; border: none; padding: 0.55rem 1rem; border-radius: 0.5rem; font-size: 0.85rem; font-weight: 600; cursor: pointer;">
                    Tutup
                </button>
            </div>
        </div>
    </div>

    <!-- MODAL POP-UP AJUKAN PERUBAHAN DATA -->
    <div id="requestChangeModal" onclick="if(event.target === this) closeRequestChangeModal()" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.45); z-index: 1500; align-items: center; justify-content: center; padding: 1rem;">
        <div style="background: #ffffff; border-radius: 1rem; width: 100%; max-width: 440px; box-shadow: 0 20px 40px rgba(15, 23, 42, 0.2); padding: 1.5rem;">
            <h3 style="margin: 0 0 0.35rem; font-size: 1.05rem; font-weight: 700; color: #0f172a;">Ajukan Perubahan Data Warga</h3>
            <p id="reqWargaSubtitle" style="margin: 0 0 1rem; font-size: 0.85rem; color: #64748b;">-</p>

            <div style="margin-bottom: 1rem;">
                <label style="display: block; font-size: 0.85rem; font-weight: 600; color: #334155; margin-bottom: 0.4rem;">Catatan Perubahan untuk Admin</label>
                <textarea id="reqCatatanText" rows="3" placeholder="Contoh: Perlu update nomor HP atau status warga..." style="width: 100%; padding: 0.65rem 0.8rem; border: 1px solid #cbd5e1; border-radius: 0.5rem; font-size: 0.875rem; outline: none;"></textarea>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 0.65rem;">
                <button type="button" onclick="closeRequestChangeModal()" style="background: #e2e8f0; color: #334155; border: none; padding: 0.55rem 0.95rem; border-radius: 0.5rem; font-size: 0.85rem; font-weight: 600; cursor: pointer;">
                    Batal
                </button>
                <button type="button" onclick="submitRequestChange()" style="background: #2563eb; color: #ffffff; border: none; padding: 0.55rem 1.1rem; border-radius: 0.5rem; font-size: 0.85rem; font-weight: 600; cursor: pointer;">
                    Catat Pengajuan
                </button>
            </div>
        </div>
    </div>

    <script>
        let activeMenuId = null;

        function showToast(message) {
            const toast = document.getElementById('wargaToast');
            toast.textContent = message;
            toast.style.display = 'block';
            clearTimeout(window._toastTimer);
            window._toastTimer = setTimeout(() => {
                toast.style.display = 'none';
            }, 2400);
        }

        function closeAllActionMenus() {
            document.querySelectorAll('.petugas-action-menu').forEach(menu => {
                menu.style.display = 'none';
            });
            activeMenuId = null;
        }

        function toggleActionMenu(event, id) {
            event.stopPropagation();
            const menu = document.getElementById('actionMenu-' + id);
            if (!menu) return;

            const isAlreadyOpen = menu.style.display === 'block' && activeMenuId === id;
            closeAllActionMenus();

            if (!isAlreadyOpen) {
                const rect = event.currentTarget.getBoundingClientRect();
                const menuWidth = 215;
                const left = Math.max(12, Math.min(window.innerWidth - menuWidth - 12, rect.right - menuWidth));
                const top = Math.min(window.innerHeight - 150, rect.bottom + 6);

                menu.style.left = left + 'px';
                menu.style.top = top + 'px';
                menu.style.display = 'block';
                activeMenuId = id;
            }
        }

        document.addEventListener('click', function (e) {
            if (!e.target.closest('.petugas-action-menu')) {
                closeAllActionMenus();
            }
        });

        window.addEventListener('scroll', closeAllActionMenus, true);

        function openDetailModal(data) {
            closeAllActionMenus();
            document.getElementById('detailNik').textContent = data.nik || '-';
            document.getElementById('detailNama').textContent = data.nama || '-';
            document.getElementById('detailAlamat').textContent = data.alamat || '-';
            document.getElementById('detailRtRw').textContent = 'RT ' + (data.rt || '-') + ' / RW ' + (data.rw || '-');
            document.getElementById('detailHp').textContent = data.no_hp || '-';

            const badge = document.getElementById('detailStatus');
            const isAktif = String(data.status || '').toLowerCase() === 'aktif';
            badge.textContent = isAktif ? 'Aktif' : 'Tidak Aktif';
            badge.style.background = isAktif ? '#dcfce7' : '#fee2e2';
            badge.style.color = isAktif ? '#166534' : '#991b1b';

            document.getElementById('detailRiwayatLink').href = data.tagihan_url || '#';
            document.getElementById('detailWargaModal').style.display = 'flex';
        }

        function closeDetailModal() {
            document.getElementById('detailWargaModal').style.display = 'none';
        }

        function openRequestChangeModal(data) {
            closeAllActionMenus();
            document.getElementById('reqWargaSubtitle').textContent =
                (data.nama || '-') + ' • NIK: ' + (data.nik || '-') + ' • RT ' + (data.rt || '-');
            document.getElementById('reqCatatanText').value = '';
            document.getElementById('requestChangeModal').style.display = 'flex';
        }

        function closeRequestChangeModal() {
            document.getElementById('requestChangeModal').style.display = 'none';
        }

        function submitRequestChange() {
            const catatan = document.getElementById('reqCatatanText').value.trim();
            if (!catatan) {
                showToast('Isi catatan perubahan terlebih dahulu.');
                return;
            }
            closeRequestChangeModal();
            showToast('Catatan pengajuan perubahan data siap disampaikan ke Admin.');
        }

        function copyPhoneNumber(phone) {
            closeAllActionMenus();
            if (!phone || phone === '-') {
                showToast('Nomor HP warga belum tersedia.');
                return;
            }

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(phone).then(() => {
                    showToast('Nomor HP disalin: ' + phone);
                }).catch(() => {
                    fallbackCopy(phone);
                });
            } else {
                fallbackCopy(phone);
            }
        }

        function fallbackCopy(text) {
            const tempInput = document.createElement('input');
            tempInput.value = text;
            document.body.appendChild(tempInput);
            tempInput.select();
            document.execCommand('copy');
            document.body.removeChild(tempInput);
            showToast('Nomor HP disalin: ' + text);
        }
    </script>
@else
    <!-- MODAL POP-UP IMPORT EXCEL -->
    <div id="importModal" onclick="if(event.target === this) closeImportModal()" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.5); z-index: 1500; align-items: center; justify-content: center; padding: 1rem;">
        <div style="background: #ffffff; padding: 1.6rem; border-radius: 1rem; width: 100%; max-width: 450px; box-shadow: 0 20px 40px rgba(15, 23, 42, 0.2);">
            <h3 style="font-size: 1.15rem; font-weight: 700; margin: 0 0 0.4rem; color: #0f172a;">Import Data Warga (Excel)</h3>
            <p style="font-size: 0.85rem; color: #64748b; margin: 0 0 1rem; line-height: 1.45;">
                Gunakan file <strong>.xlsx</strong> dari <strong>Download Template Excel</strong>. Hanya data warga yang diimpor; akun login dapat dibuat terpisah melalui tombol <strong>Generate Akun</strong>.
            </p>

            <form action="{{ route('warga.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div style="margin-bottom: 1.2rem;">
                    <input type="file" name="file_excel" accept=".xlsx,.xls" required style="width: 100%; padding: 0.55rem; border: 1px solid #cbd5e1; border-radius: 0.5rem; background: #f8fafc; font-size: 0.85rem;">
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 0.65rem;">
                    <button type="button" onclick="closeImportModal()" style="background: #e2e8f0; color: #334155; border: none; padding: 0.55rem 1rem; border-radius: 0.5rem; font-weight: 600; cursor: pointer;">
                        Batal
                    </button>
                    <button type="submit" style="background: #15803d; color: #ffffff; border: none; padding: 0.55rem 1.2rem; border-radius: 0.5rem; font-weight: 600; cursor: pointer;">
                        Upload & Import Excel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- POP-UP BUAT AKUN SATU WARGA -->
    <div id="popUpBuatAkunWarga" onclick="if(event.target === this) closePopUpBuatAkunWarga()" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.55); z-index: 1650; align-items: center; justify-content: center; padding: 1rem;">
        <div style="background: #ffffff; border-radius: 1rem; width: 100%; max-width: 450px; box-shadow: 0 24px 48px rgba(15, 23, 42, 0.25); overflow: hidden;">
            <div style="padding: 1.15rem 1.4rem; background: #ecfdf5; border-bottom: 1px solid #a7f3d0; display: flex; align-items: center; justify-content: space-between;">
                <div style="display: flex; align-items: center; gap: 0.7rem;">
                    <span style="width: 38px; height: 38px; border-radius: 0.65rem; background: #059669; color: #ffffff; display: inline-flex; align-items: center; justify-content: center;">
                        <i class="fa-solid fa-user-plus"></i>
                    </span>
                    <div>
                        <h3 style="margin: 0; font-size: 1.05rem; font-weight: 700; color: #064e3b;">Buat Akun Warga</h3>
                        <p style="margin: 0.1rem 0 0; font-size: 0.78rem; color: #047857;">Pembuatan akun khusus satu kepala keluarga</p>
                    </div>
                </div>
                <button type="button" onclick="closePopUpBuatAkunWarga()" style="background: transparent; border: none; font-size: 1.15rem; color: #047857; cursor: pointer;">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div style="padding: 1.25rem 1.4rem;">
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 0.75rem; padding: 0.9rem 1rem; display: grid; gap: 0.55rem; font-size: 0.86rem;">
                    <div style="display: flex; justify-content: space-between; gap: 0.75rem;">
                        <span style="color: #64748b;">Nama Kepala Keluarga</span>
                        <strong id="buatAkunNama" style="color: #0f172a;">-</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; gap: 0.75rem;">
                        <span style="color: #64748b;">NIK</span>
                        <strong id="buatAkunNik" style="color: #0f172a;">-</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; gap: 0.75rem;">
                        <span style="color: #64748b;">RT</span>
                        <strong id="buatAkunRt" style="color: #059669;">-</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; gap: 0.75rem;">
                        <span style="color: #64748b;">Email Akun</span>
                        <strong id="buatAkunEmail" style="color: #334155;">-</strong>
                    </div>
                </div>

                <div id="buatAkunHasilBox" style="display: none; margin-top: 1rem; background: #f0fdf4; border: 1px solid #86efac; border-radius: 0.75rem; padding: 0.9rem 1rem; font-size: 0.85rem; color: #166534;">
                    <div style="font-weight: 700; margin-bottom: 0.5rem;">
                        <i class="fa-solid fa-circle-check"></i> Akun warga berhasil dibuat
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; margin-bottom: 0.4rem;">
                        <span>Email:</span>
                        <strong id="buatAkunHasilEmail" style="color: #0f172a;">-</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.5rem;">
                        <span>Password Awal:</span>
                        <span style="display: inline-flex; align-items: center; gap: 0.4rem; background: #ffffff; border: 1px solid #86efac; padding: 0.2rem 0.55rem; border-radius: 0.4rem; font-family: monospace; font-weight: 700; color: #0f172a;">
                            <span id="buatAkunHasilPassword">-</span>
                            <button type="button" onclick="salinPasswordSatuWarga()" title="Salin Password" style="background: transparent; border: none; color: #059669; cursor: pointer; padding: 0;">
                                <i class="fa-regular fa-copy"></i>
                            </button>
                        </span>
                    </div>
                </div>
            </div>

            <div style="padding: 0.95rem 1.4rem; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end; gap: 0.65rem;">
                <button type="button" onclick="closePopUpBuatAkunWarga()" style="background: #e2e8f0; color: #334155; border: none; padding: 0.55rem 0.95rem; border-radius: 0.55rem; font-size: 0.85rem; font-weight: 600; cursor: pointer;">
                    Tutup
                </button>
                <button type="button" id="btnProsesBuatAkunSatu" onclick="prosesBuatAkunSatuWarga()" style="background: #059669; color: #ffffff; border: none; padding: 0.55rem 1.1rem; border-radius: 0.55rem; font-size: 0.85rem; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 0.4rem;">
                    <i class="fa-solid fa-user-check"></i> Buat Akun Sekarang
                </button>
            </div>
        </div>
    </div>

    <!-- POP-UP GENERATE AKUN MASSAL -->
    <div id="popUpGenerateMassal" onclick="if(event.target === this) closePopUpGenerateMassal()" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.55); z-index: 1600; align-items: center; justify-content: center; padding: 1rem; overflow-y: auto;">
        <div style="background: #ffffff; border-radius: 1rem; width: 100%; max-width: 820px; max-height: 90vh; overflow-y: auto; box-shadow: 0 24px 48px rgba(15, 23, 42, 0.25); padding: 1.5rem 1.75rem;">

            <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem; padding-bottom: 1rem; border-bottom: 1px solid #e2e8f0;">
                <div style="display: flex; align-items: center; gap: 0.85rem;">
                    <div style="width: 46px; height: 46px; border-radius: 0.75rem; background: #dbeafe; color: #1d4ed8; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; flex-shrink: 0;">
                        <i class="fa-solid fa-users"></i>
                    </div>
                    <div>
                        <h3 style="margin: 0; font-size: 1.2rem; font-weight: 700; color: #0f172a;">Generate Akun Warga</h3>
                        <p style="margin: 0.2rem 0 0; font-size: 0.85rem; color: #64748b;">
                            Buat akun login untuk warga yang dipilih dengan password berbeda untuk setiap akun.
                        </p>
                    </div>
                </div>
                <button type="button" onclick="closePopUpGenerateMassal()" style="background: transparent; border: none; font-size: 1.25rem; color: #64748b; cursor: pointer;">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div style="margin-top: 1rem; background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; padding: 0.7rem 1rem; border-radius: 0.65rem; font-size: 0.84rem; display: flex; align-items: center; gap: 0.6rem;">
                <i class="fa-solid fa-circle-info"></i>
                <span>Password lama tidak dapat ditampilkan kembali. Untuk akun yang sudah ada, pilih <strong>Ubah sandi</strong>; sandi baru bisa dilihat setelah berhasil disimpan.</span>
            </div>

            <div style="margin-top: 1rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; background: #f8fafc; border: 1px solid #e2e8f0; padding: 0.75rem 1rem; border-radius: 0.75rem;">
                <div style="display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap;">
                    <label style="display: inline-flex; align-items: center; gap: 0.5rem; font-weight: 700; font-size: 0.9rem; color: #0f172a; cursor: pointer;">
                        <input type="checkbox" id="massalSelectAllCheckbox" onchange="toggleMassalSelectAll(this.checked)" style="width: 16px; height: 16px; accent-color: #2563eb; cursor: pointer;">
                        <span>Pilih Warga</span>
                    </label>
                    <span id="massalSelectedCountBadge" style="background: #dbeafe; color: #1d4ed8; font-size: 0.78rem; font-weight: 700; padding: 0.2rem 0.65rem; border-radius: 9999px;">
                        0 warga terpilih
                    </span>
                </div>

                <div style="display: flex; gap: 0.6rem; flex-wrap: wrap;">
                    <button type="button" id="btnProsesGenerateMassal" onclick="prosesGenerateAkunMassal()" style="background: #2563eb; color: #ffffff; border: none; padding: 0.55rem 1rem; border-radius: 0.55rem; font-size: 0.85rem; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 0.45rem;">
                        <i class="fa-solid fa-bolt"></i> Generate Akun Massal
                    </button>

                    <button type="button" id="btnMassalExportKredensial" onclick="exportKredensialExcel()" disabled style="background: #ffffff; color: #2563eb; border: 1px solid #93c5fd; padding: 0.55rem 1rem; border-radius: 0.55rem; font-size: 0.85rem; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 0.45rem; opacity: 0.55;">
                        <i class="fa-solid fa-download"></i> Export Excel Kredensial
                    </button>
                </div>
            </div>

            <div style="margin-top: 0.9rem; border: 1px solid #e2e8f0; border-radius: 0.75rem; overflow-x: auto; max-height: 240px; overflow-y: auto;">
                <table style="width: 100%; border-collapse: collapse; font-size: 0.86rem;">
                    <thead style="background: #f8fafc; position: sticky; top: 0; z-index: 1;">
                        <tr style="border-bottom: 1px solid #e2e8f0; text-align: left; color: #475569;">
                            <th style="padding: 0.65rem 0.85rem; width: 42px;">
                                <input type="checkbox" id="massalHeaderCheckbox" onchange="toggleMassalSelectAll(this.checked)" style="width: 15px; height: 15px; accent-color: #2563eb; cursor: pointer;">
                            </th>
                            <th style="padding: 0.65rem 0.85rem;">No</th>
                            <th style="padding: 0.65rem 0.85rem;">Nama Kepala Keluarga</th>
                            <th style="padding: 0.65rem 0.85rem;">Email</th>
                            <th style="padding: 0.65rem 0.85rem;">Status Akun</th>
                            <th style="padding: 0.65rem 0.85rem;">Sandi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($modalWargaList as $mw)
                            @php
                                $mwHasAcc = (bool) ($mw->punya_akun ?? false);
                                $mwEmail = $mw->akun_email ?? ($mw->email ?? '-');
                                $mwAccountPayload = [
                                    'id' => $mw->id,
                                    'nama' => $mw->nama_kepala_keluarga,
                                    'email' => $mwEmail,
                                ];
                            @endphp
                            <tr style="border-bottom: 1px solid #f1f5f9;">
                                <td style="padding: 0.6rem 0.85rem;">
                                    <input type="checkbox" class="massal-warga-checkbox" data-has-account="{{ $mwHasAcc ? '1' : '0' }}" value="{{ $mw->id }}" onchange="updateMassalCounter()" style="width: 15px; height: 15px; accent-color: #2563eb; cursor: pointer;">
                                </td>
                                <td style="padding: 0.6rem 0.85rem; color: #64748b;">{{ $loop->iteration }}</td>
                                <td style="padding: 0.6rem 0.85rem; font-weight: 600; color: #0f172a;">
                                    {{ $mw->nama_kepala_keluarga }}
                                    <span style="font-size: 0.75rem; color: #64748b; font-weight: 400;">(RT {{ $mw->rt }})</span>
                                </td>
                                <td style="padding: 0.6rem 0.85rem; color: #334155;">{{ $mwEmail }}</td>
                                <td style="padding: 0.6rem 0.85rem;">
                                    @if ($mwHasAcc)
                                        <span style="display: inline-block; background: #dcfce7; color: #166534; padding: 0.18rem 0.6rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 700;">
                                            Sudah memiliki akun
                                        </span>
                                    @else
                                        <span style="display: inline-block; background: #fee2e2; color: #991b1b; padding: 0.18rem 0.6rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 700;">
                                            Belum memiliki akun
                                        </span>
                                    @endif
                                </td>
                                <td style="padding: 0.6rem 0.85rem;">
                                    @if ($mwHasAcc)
                                        <button type="button" onclick='openUbahSandiModal(@json($mwAccountPayload))' style="background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; padding: 0.35rem 0.65rem; border-radius: 0.45rem; font-size: 0.78rem; font-weight: 600; cursor: pointer; white-space: nowrap;">
                                            <i class="fa-solid fa-key"></i> Ubah sandi
                                        </button>
                                    @else
                                        <span style="color: #94a3b8;">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="padding: 1rem; text-align: center; color: #64748b;">
                                    Belum ada data warga untuk dipilih.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div id="massalHasilBox" style="display: none; margin-top: 1.15rem; border: 1px solid #bbf7d0; border-radius: 0.75rem; overflow: hidden;">
                <div style="background: #f0fdf4; border-bottom: 1px solid #bbf7d0; padding: 0.75rem 1rem; color: #166534;">
                    <div style="font-weight: 700; font-size: 0.92rem;">
                        <i class="fa-solid fa-circle-check"></i> Akun berhasil dibuat!
                    </div>
                    <div style="font-size: 0.8rem; margin-top: 0.15rem; color: #15803d;">
                        Berikut adalah daftar akun yang telah dibuat. Silakan download file Excel untuk dibagikan ke warga.
                    </div>
                </div>

                <div style="overflow-x: auto; max-height: 220px; overflow-y: auto; background: #ffffff;">
                    <table style="width: 100%; border-collapse: collapse; font-size: 0.85rem;">
                        <thead style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; text-align: left; color: #475569;">
                            <tr>
                                <th style="padding: 0.6rem 0.85rem;">No</th>
                                <th style="padding: 0.6rem 0.85rem;">Nama Kepala Keluarga</th>
                                <th style="padding: 0.6rem 0.85rem;">Email / Username</th>
                                <th style="padding: 0.6rem 0.85rem;">Password Awal</th>
                                <th style="padding: 0.6rem 0.85rem;">Status</th>
                            </tr>
                        </thead>
                        <tbody id="massalHasilBody"></tbody>
                    </table>
                </div>
            </div>

            <div style="margin-top: 1.15rem; padding-top: 0.9rem; border-top: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap;">
                <div style="background: #eff6ff; border: 1px solid #bfdbfe; color: #1e3a8a; padding: 0.55rem 0.85rem; border-radius: 0.55rem; font-size: 0.78rem; flex: 1; min-width: 240px;">
                    <strong>Catatan Penting:</strong> Simpan file Excel ini di tempat yang aman dan bagikan kepada warga secara pribadi.
                </div>
                <button type="button" onclick="closePopUpGenerateMassal()" style="background: #ffffff; color: #334155; border: 1px solid #cbd5e1; padding: 0.55rem 1.2rem; border-radius: 0.55rem; font-size: 0.875rem; font-weight: 600; cursor: pointer;">
                    Tutup
                </button>
            </div>
        </div>
    </div>

    <div id="ubahSandiModal" onclick="if(event.target === this) closeUbahSandiModal()" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.55); z-index: 1700; align-items: center; justify-content: center; padding: 1rem;">
        <div style="background: #ffffff; border-radius: 1rem; width: 100%; max-width: 460px; box-shadow: 0 24px 48px rgba(15, 23, 42, 0.25); overflow: hidden;">
            <div style="padding: 1.1rem 1.35rem; background: #eff6ff; border-bottom: 1px solid #bfdbfe; display: flex; align-items: center; justify-content: space-between;">
                <div>
                    <h3 style="margin: 0; color: #1e3a8a; font-size: 1.05rem;">Ubah Sandi Akun</h3>
                    <p id="ubahSandiNama" style="margin: 0.2rem 0 0; color: #475569; font-size: 0.82rem;">-</p>
                </div>
                <button type="button" onclick="closeUbahSandiModal()" aria-label="Tutup" style="background: transparent; border: 0; color: #64748b; font-size: 1.1rem; cursor: pointer;">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form onsubmit="submitUbahSandi(event)" style="padding: 1.25rem 1.35rem;">
                <div style="margin-bottom: 1rem;">
                    <label for="ubahSandiEmail" style="display: block; margin-bottom: 0.35rem; color: #475569; font-size: 0.82rem; font-weight: 600;">Email akun</label>
                    <input id="ubahSandiEmail" type="email" readonly style="width: 100%; padding: 0.65rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 0.5rem; background: #f8fafc; color: #334155;">
                </div>
                <div style="margin-bottom: 1rem;">
                    <label for="ubahSandiPassword" style="display: block; margin-bottom: 0.35rem; color: #475569; font-size: 0.82rem; font-weight: 600;">Sandi baru (minimal 8 karakter)</label>
                    <div style="display: flex; gap: 0.5rem;">
                        <input id="ubahSandiPassword" type="password" minlength="8" autocomplete="new-password" required style="width: 100%; min-width: 0; padding: 0.65rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 0.5rem;">
                        <button id="ubahSandiVisibility" type="button" onclick="toggleUbahSandiVisibility()" style="flex: 0 0 auto; padding: 0.55rem 0.7rem; border: 1px solid #cbd5e1; border-radius: 0.5rem; background: #ffffff; color: #334155; cursor: pointer;">Lihat</button>
                    </div>
                </div>
                <div style="margin-bottom: 1rem;">
                    <label for="ubahSandiConfirmation" style="display: block; margin-bottom: 0.35rem; color: #475569; font-size: 0.82rem; font-weight: 600;">Ulangi sandi baru</label>
                    <input id="ubahSandiConfirmation" type="password" minlength="8" autocomplete="new-password" required style="width: 100%; padding: 0.65rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 0.5rem;">
                </div>
                <p id="ubahSandiStatus" role="status" style="display: none; margin: 0 0 1rem; font-size: 0.82rem;"></p>
                <div style="display: flex; justify-content: flex-end; gap: 0.6rem;">
                    <button type="button" onclick="closeUbahSandiModal()" style="padding: 0.6rem 0.9rem; border: 1px solid #cbd5e1; border-radius: 0.5rem; background: #ffffff; color: #334155; font-weight: 600; cursor: pointer;">Batal</button>
                    <button id="ubahSandiSubmit" type="submit" style="padding: 0.6rem 0.95rem; border: 0; border-radius: 0.5rem; background: #2563eb; color: #ffffff; font-weight: 600; cursor: pointer;">Simpan sandi baru</button>
                </div>
            </form>
        </div>
    </div>

    <form id="exportKredensialForm" action="{{ route('warga.export-kredensial') }}" method="POST" style="display: none;">
        @csrf
        <input type="hidden" name="credentials" id="exportCredentialsInput">
    </form>

    <script>
        let dataWargaTerpilihTunggal = null;
        let wargaSandiAktif = null;
        let passwordHasilTunggal = '';
        let daftarKredensialMassal = [];
        let perluReloadHalaman = false;

        function tampilkanToastWarga(pesan) {
            const toast = document.getElementById('wargaToast');
            if (!toast) return;
            toast.textContent = pesan;
            toast.style.display = 'block';
            clearTimeout(window._wargaToastTimer);
            window._wargaToastTimer = setTimeout(() => {
                toast.style.display = 'none';
            }, 2500);
        }

        function openImportModal() {
            document.getElementById('importModal').style.display = 'flex';
        }

        function closeImportModal() {
            document.getElementById('importModal').style.display = 'none';
        }

        function openPopUpBuatAkunWarga(warga) {
            dataWargaTerpilihTunggal = warga;
            passwordHasilTunggal = '';

            document.getElementById('buatAkunNama').textContent = warga.nama || '-';
            document.getElementById('buatAkunNik').textContent = warga.nik || '-';
            document.getElementById('buatAkunRt').textContent = 'RT ' + (warga.rt || '-');
            document.getElementById('buatAkunEmail').textContent = warga.email || '-';

            document.getElementById('buatAkunHasilBox').style.display = 'none';
            document.getElementById('buatAkunHasilEmail').textContent = '-';
            document.getElementById('buatAkunHasilPassword').textContent = '-';

            const btn = document.getElementById('btnProsesBuatAkunSatu');
            btn.disabled = false;
            btn.style.display = 'inline-flex';
            btn.innerHTML = '<i class="fa-solid fa-user-check"></i> Buat Akun Sekarang';

            document.getElementById('popUpBuatAkunWarga').style.display = 'flex';
        }

        function closePopUpBuatAkunWarga() {
            document.getElementById('popUpBuatAkunWarga').style.display = 'none';
            if (perluReloadHalaman) {
                perluReloadHalaman = false;
                window.location.reload();
            }
        }

        function salinPasswordSatuWarga() {
            if (!passwordHasilTunggal) return;
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(passwordHasilTunggal).then(() => {
                    tampilkanToastWarga('Password disalin: ' + passwordHasilTunggal);
                }).catch(() => {
                    tampilkanToastWarga('Password: ' + passwordHasilTunggal);
                });
            } else {
                tampilkanToastWarga('Password: ' + passwordHasilTunggal);
            }
        }

        async function prosesBuatAkunSatuWarga() {
            if (!dataWargaTerpilihTunggal || !dataWargaTerpilihTunggal.id) return;

            const btn = document.getElementById('btnProsesBuatAkunSatu');
            const htmlAsli = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Membuat...';

            try {
                const res = await fetch("{{ route('warga.generate-akun') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        warga_id: dataWargaTerpilihTunggal.id,
                        warga_ids: [dataWargaTerpilihTunggal.id]
                    })
                });

                const hasil = await res.json();

                if (!res.ok || !hasil.success || !Array.isArray(hasil.credentials) || !hasil.credentials.length) {
                    tampilkanToastWarga(hasil.message || 'Gagal membuat akun warga.');
                    btn.disabled = false;
                    btn.innerHTML = htmlAsli;
                    return;
                }

                const akunBaru = hasil.credentials[0];
                passwordHasilTunggal = akunBaru.password_awal || '';
                document.getElementById('buatAkunHasilEmail').textContent = akunBaru.email || '-';
                document.getElementById('buatAkunHasilPassword').textContent = passwordHasilTunggal || '-';
                document.getElementById('buatAkunHasilBox').style.display = 'block';
                btn.style.display = 'none';
                perluReloadHalaman = true;
                tampilkanToastWarga('Akun warga berhasil dibuat.');
            } catch (err) {
                tampilkanToastWarga('Terjadi kesalahan jaringan saat membuat akun.');
                btn.disabled = false;
                btn.innerHTML = htmlAsli;
            }
        }

        function openPopUpGenerateMassal() {
            const checkboxes = document.querySelectorAll('.massal-warga-checkbox');
            const sudahDicentang = document.querySelectorAll('.massal-warga-checkbox:checked').length;

            if (sudahDicentang === 0) {
                const belumPunyaAkun = Array.from(checkboxes).filter(cb => cb.dataset.hasAccount === '0');
                const target = belumPunyaAkun.length > 0 ? belumPunyaAkun : Array.from(checkboxes);
                target.forEach(cb => {
                    cb.checked = true;
                });
            }

            updateMassalCounter();
            document.getElementById('popUpGenerateMassal').style.display = 'flex';
        }

        function closePopUpGenerateMassal() {
            document.getElementById('popUpGenerateMassal').style.display = 'none';
            if (perluReloadHalaman) {
                perluReloadHalaman = false;
                window.location.reload();
            }
        }

        function openUbahSandiModal(warga) {
            wargaSandiAktif = warga;
            document.getElementById('ubahSandiNama').textContent = warga.nama || '-';
            document.getElementById('ubahSandiEmail').value = warga.email || '';
            document.getElementById('ubahSandiPassword').value = '';
            document.getElementById('ubahSandiConfirmation').value = '';
            document.getElementById('ubahSandiPassword').type = 'password';
            document.getElementById('ubahSandiVisibility').textContent = 'Lihat';

            const status = document.getElementById('ubahSandiStatus');
            status.textContent = '';
            status.style.display = 'none';
            document.getElementById('ubahSandiModal').style.display = 'flex';
        }

        function closeUbahSandiModal() {
            document.getElementById('ubahSandiModal').style.display = 'none';
            document.getElementById('ubahSandiPassword').value = '';
            document.getElementById('ubahSandiConfirmation').value = '';
            document.getElementById('ubahSandiPassword').type = 'password';
            document.getElementById('ubahSandiVisibility').textContent = 'Lihat';
            wargaSandiAktif = null;
        }

        function toggleUbahSandiVisibility() {
            const input = document.getElementById('ubahSandiPassword');
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            document.getElementById('ubahSandiVisibility').textContent = isHidden ? 'Sembunyikan' : 'Lihat';
        }

        async function submitUbahSandi(event) {
            event.preventDefault();

            if (!wargaSandiAktif || !wargaSandiAktif.id) return;

            const submitButton = document.getElementById('ubahSandiSubmit');
            const status = document.getElementById('ubahSandiStatus');
            const password = document.getElementById('ubahSandiPassword').value;
            const confirmation = document.getElementById('ubahSandiConfirmation').value;

            submitButton.disabled = true;
            submitButton.textContent = 'Menyimpan...';
            status.style.display = 'block';
            status.style.color = '#475569';
            status.textContent = 'Memperbarui sandi akun...';

            try {
                const url = @json(url('warga')) + '/' + encodeURIComponent(wargaSandiAktif.id) + '/password';
                const response = await fetch(url, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': @json(csrf_token())
                    },
                    body: JSON.stringify({
                        password: password,
                        password_confirmation: confirmation
                    })
                });
                const result = await response.json();

                if (!response.ok || !result.success) {
                    const validationErrors = Object.values(result.errors || {}).flat();
                    status.style.color = '#b91c1c';
                    status.textContent = validationErrors.join(' ') || result.message || 'Sandi gagal diperbarui.';
                    return;
                }

                status.style.color = '#166534';
                status.textContent = result.message + ' Gunakan tombol Lihat untuk memeriksa sandi baru sebelum menutup.';
                tampilkanToastWarga('Sandi akun berhasil diubah.');
            } catch (error) {
                status.style.color = '#b91c1c';
                status.textContent = 'Terjadi kesalahan jaringan saat mengubah sandi.';
            } finally {
                submitButton.disabled = false;
                submitButton.textContent = 'Simpan sandi baru';
            }
        }

        function toggleMassalSelectAll(checked) {
            document.querySelectorAll('.massal-warga-checkbox').forEach(cb => {
                cb.checked = checked;
            });
            const topCb = document.getElementById('massalSelectAllCheckbox');
            const headCb = document.getElementById('massalHeaderCheckbox');
            if (topCb) topCb.checked = checked;
            if (headCb) headCb.checked = checked;
            updateMassalCounter();
        }

        function updateMassalCounter() {
            const semua = document.querySelectorAll('.massal-warga-checkbox');
            const terpilih = document.querySelectorAll('.massal-warga-checkbox:checked');
            const badge = document.getElementById('massalSelectedCountBadge');
            if (badge) {
                badge.textContent = terpilih.length + ' warga terpilih';
            }

            const semuaTerpilih = semua.length > 0 && terpilih.length === semua.length;
            const topCb = document.getElementById('massalSelectAllCheckbox');
            const headCb = document.getElementById('massalHeaderCheckbox');
            if (topCb) topCb.checked = semuaTerpilih;
            if (headCb) headCb.checked = semuaTerpilih;
        }

        function salinPasswordMassal(password) {
            if (!password) return;
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(password).then(() => {
                    tampilkanToastWarga('Password disalin: ' + password);
                }).catch(() => {
                    tampilkanToastWarga('Password: ' + password);
                });
            } else {
                tampilkanToastWarga('Password: ' + password);
            }
        }

        function renderHasilMassal(list) {
            daftarKredensialMassal = Array.isArray(list) ? list : [];
            const box = document.getElementById('massalHasilBox');
            const tbody = document.getElementById('massalHasilBody');
            const btnExport = document.getElementById('btnMassalExportKredensial');

            if (!daftarKredensialMassal.length) {
                box.style.display = 'none';
                btnExport.disabled = true;
                btnExport.style.opacity = '0.55';
                return;
            }

            tbody.innerHTML = '';
            daftarKredensialMassal.forEach((item, idx) => {
                const tr = document.createElement('tr');
                tr.style.borderBottom = '1px solid #f1f5f9';
                const safePass = String(item.password_awal || '').replace(/'/g, "\\'");

                tr.innerHTML = `
                    <td style="padding: 0.6rem 0.85rem; color: #64748b;">${idx + 1}</td>
                    <td style="padding: 0.6rem 0.85rem; font-weight: 600; color: #0f172a;">${item.nama || '-'}</td>
                    <td style="padding: 0.6rem 0.85rem; color: #334155;">${item.email || '-'}</td>
                    <td style="padding: 0.6rem 0.85rem;">
                        <span style="display: inline-flex; align-items: center; gap: 0.45rem; background: #f1f5f9; border: 1px solid #cbd5e1; padding: 0.22rem 0.55rem; border-radius: 0.4rem; font-family: monospace; font-size: 0.82rem; font-weight: 700; color: #0f172a;">
                            <span>${item.password_awal || '-'}</span>
                            <button type="button" title="Salin Password" onclick="salinPasswordMassal('${safePass}')" style="background: transparent; border: none; color: #475569; cursor: pointer; padding: 0;">
                                <i class="fa-regular fa-copy"></i>
                            </button>
                        </span>
                    </td>
                    <td style="padding: 0.6rem 0.85rem;">
                        <span style="display: inline-block; background: #dcfce7; color: #166534; padding: 0.18rem 0.6rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 700;">
                            ${item.status || 'Berhasil'}
                        </span>
                    </td>
                `;
                tbody.appendChild(tr);
            });

            box.style.display = 'block';
            btnExport.disabled = false;
            btnExport.style.opacity = '1';
        }

        async function prosesGenerateAkunMassal() {
            const ids = Array.from(document.querySelectorAll('.massal-warga-checkbox:checked'))
                .map(cb => cb.value);

            if (!ids.length) {
                tampilkanToastWarga('Pilih minimal satu warga terlebih dahulu.');
                return;
            }

            const btn = document.getElementById('btnProsesGenerateMassal');
            const htmlAsli = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Memproses...';

            try {
                const res = await fetch("{{ route('warga.generate-akun') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ warga_ids: ids })
                });

                const hasil = await res.json();

                if (!res.ok || !hasil.success) {
                    tampilkanToastWarga(hasil.message || 'Gagal membuat akun warga.');
                    return;
                }

                renderHasilMassal(hasil.credentials || []);
                perluReloadHalaman = true;
                tampilkanToastWarga(hasil.message || 'Akun warga berhasil dibuat.');
            } catch (err) {
                tampilkanToastWarga('Terjadi kesalahan jaringan saat membuat akun.');
            } finally {
                btn.disabled = false;
                btn.innerHTML = htmlAsli;
            }
        }

        function exportKredensialExcel() {
            if (!daftarKredensialMassal.length) {
                tampilkanToastWarga('Generate akun terlebih dahulu sebelum export.');
                return;
            }
            document.getElementById('exportCredentialsInput').value = JSON.stringify(daftarKredensialMassal);
            document.getElementById('exportKredensialForm').submit();
        }
    </script>
@endif

@endsection