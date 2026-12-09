@extends('layouts.app')

@section('title', 'Riwayat Hapus Tagihan')
@section('subtitle', 'Pulihkan tagihan yang pernah dihapus')

@section('content')
<style>
    .deleted-billing { color: #172554; }
    .deleted-billing__header,
    .deleted-billing__panel {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 0.75rem;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
    }
    .deleted-billing__header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 1rem;
        margin-bottom: 1.25rem;
        padding: 1.25rem 1.5rem;
    }
    .deleted-billing__header h2 { margin: 0; color: #0f172a; font-size: 1.25rem; font-weight: 700; }
    .deleted-billing__header p { margin: 0.25rem 0 0; color: #64748b; font-size: 0.875rem; }
    .deleted-billing__button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        padding: 0.625rem 1rem;
        border: 1px solid #dbeafe;
        border-radius: 0.5rem;
        background: #eff6ff;
        color: #2563eb;
        font-size: 0.875rem;
        font-weight: 600;
        text-decoration: none;
        white-space: nowrap;
    }
    .deleted-billing__button:hover { background: #dbeafe; color: #1d4ed8; }
    .deleted-billing__table-wrap { overflow-x: auto; }
    .deleted-billing table { width: 100%; border-collapse: collapse; text-align: left; }
    .deleted-billing th,
    .deleted-billing td { padding: 0.85rem 1rem; border-bottom: 1px solid #f1f5f9; white-space: nowrap; font-size: 0.875rem; }
    .deleted-billing th { background: #f8fafc; color: #475569; font-size: 0.75rem; font-weight: 600; letter-spacing: 0.05em; text-transform: uppercase; }
    .deleted-billing__restore {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        padding: 0.45rem 0.75rem;
        border: 0;
        border-radius: 0.45rem;
        background: #2563eb;
        color: #fff;
        font-weight: 600;
        cursor: pointer;
    }
    .deleted-billing__restore:hover { background: #1d4ed8; }
    .deleted-billing__empty { padding: 3rem; color: #64748b; text-align: center; }
    .deleted-billing__footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 0.75rem;
        flex-wrap: wrap;
        padding: 0.875rem 1.25rem;
        color: #64748b;
        font-size: 0.813rem;
    }
    @media (max-width: 640px) {
        .deleted-billing__header { align-items: flex-start; flex-direction: column; }
    }
</style>

<div class="deleted-billing">
    <div class="deleted-billing__header">
        <div>
            <h2>Riwayat Hapus Tagihan</h2>
            <p>Data yang dihapus tetap tersimpan dan dapat dipulihkan kapan saja.</p>
        </div>
        <a href="{{ route('tagihan.index') }}" class="deleted-billing__button">
            Kembali ke Data Tagihan
        </a>
    </div>

    <div class="deleted-billing__panel">
        <div class="deleted-billing__table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Nama Kepala Keluarga</th>
                        <th>NIK</th>
                        <th>RT/RW</th>
                        <th>Periode Tagihan</th>
                        <th>Nominal</th>
                        <th>Dihapus Oleh</th>
                        <th>Tanggal Penghapusan</th>
                        <th>Alasan Penghapusan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tagihans as $tagihan)
                        <tr>
                            <td>{{ $tagihan->warga->nama_kepala_keluarga ?? '-' }}</td>
                            <td>{{ $tagihan->warga->nik ?? '-' }}</td>
                            <td>{{ $tagihan->warga ? $tagihan->warga->rt . '/' . $tagihan->warga->rw : '-' }}</td>
                            <td>{{ $tagihan->bulan_label }} {{ $tagihan->tahun }}</td>
                            <td>Rp {{ number_format($tagihan->nominal, 0, ',', '.') }}</td>
                            <td>{{ $tagihan->deletedBy?->name ?? '-' }}</td>
                            <td>{{ $tagihan->deleted_at?->translatedFormat('d M Y H:i') ?? '-' }}</td>
                            <td>{{ $tagihan->deletion_reason ?: '-' }}</td>
                            <td>
                                <form action="{{ route('tagihan.restore', $tagihan->id) }}" method="POST" onsubmit="return confirm('Pulihkan tagihan ini? Tagihan akan kembali muncul di Data Tagihan.')" style="margin: 0;">
                                    @csrf
                                    <button type="submit" class="deleted-billing__restore">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 0 1 15.36-6.36L21 8"></path><path d="M21 3v5h-5"></path><path d="M21 12a9 9 0 0 1-15.36 6.36L3 16"></path><path d="M3 21v-5h5"></path></svg>
                                        Pulihkan
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="deleted-billing__empty">Tidak ada tagihan yang dihapus.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="deleted-billing__footer">
            <div>
                Menampilkan {{ $tagihans->firstItem() ?? 0 }}&ndash;{{ $tagihans->lastItem() ?? 0 }}
                dari {{ $tagihans->total() }} tagihan terhapus
            </div>
            @if ($tagihans->hasPages())
                {{ $tagihans->links() }}
            @endif
        </div>
    </div>
</div>
@endsection
