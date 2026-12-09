@extends('layouts.app')

@section('title', 'Riwayat Koreksi Transaksi')
@section('subtitle', 'Audit koreksi transaksi tunai')

@section('content')
<style>
    .koreksi-page { color:#172554; }
    .koreksi-card { background:#fff;border:1px solid #e2e8f0;border-radius:.75rem;box-shadow:0 2px 8px rgba(15,23,42,.04); }
    .koreksi-head { display:flex;justify-content:space-between;align-items:center;padding:1.25rem 1.5rem;border-bottom:1px solid #e2e8f0; }
    .koreksi-head h2 { margin:0;font-size:1.25rem;color:#0f172a; }
    .koreksi-back { display:inline-flex;align-items:center;padding:.625rem 1rem;border:1px solid #dbeafe;border-radius:.5rem;background:#eff6ff;color:#2563eb;text-decoration:none;font-size:.875rem;font-weight:600; }
    .koreksi-wrap { overflow-x:auto; }
    .koreksi-table { width:100%;border-collapse:collapse;white-space:nowrap;font-size:.875rem; }
    .koreksi-table th,.koreksi-table td { padding:.85rem 1rem;border-bottom:1px solid #f1f5f9;text-align:left; }
    .koreksi-table th { background:#f8fafc;color:#475569;font-size:.75rem;text-transform:uppercase;letter-spacing:.04em; }
    .koreksi-empty { text-align:center;padding:3rem;color:#64748b; }
    .koreksi-footer { display:flex;justify-content:space-between;padding:.875rem 1.25rem;color:#64748b;font-size:.813rem; }
</style>

<div class="koreksi-page">
    <div class="koreksi-card">
        <div class="koreksi-head">
            <h2>Riwayat Koreksi Transaksi</h2>
            <a href="{{ route('pembayaran.index') }}" class="koreksi-back">Kembali ke Pembayaran</a>
        </div>
        <div class="koreksi-wrap">
            <table class="koreksi-table">
                <thead>
                    <tr>
                        <th>Nomor Transaksi</th>
                        <th>Nama Warga</th>
                        <th>Nominal</th>
                        <th>Metode</th>
                        <th>Status Awal</th>
                        <th>Status Setelah Koreksi</th>
                        <th>Alasan Koreksi</th>
                        <th>Admin</th>
                        <th>Tanggal Koreksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($koreksis as $koreksi)
                        @php
                            $pembayaran = $koreksi->pembayaran;
                            $namaWarga = $pembayaran?->tagihan?->warga?->nama_kepala_keluarga ?? '-';
                            $nominal = $pembayaran?->jumlah_bayar ?? '-';
                            $nominalLabel = is_numeric($nominal) ? 'Rp ' . number_format((float) $nominal, 0, ',', '.') : '-';
                        @endphp
                        <tr>
                            <td>{{ $pembayaran?->midtrans_order_id ?? 'INV-' . str_pad((string) ($pembayaran?->id ?? 0), 10, '0', STR_PAD_LEFT) }}</td>
                            <td>{{ $namaWarga }}</td>
                            <td>{{ $nominalLabel }}</td>
                            <td>{{ $pembayaran?->metode === 'qris' ? 'QRIS' : 'Tunai' }}</td>
                            <td>{{ ucfirst($koreksi->status_before) }}</td>
                            <td>{{ ucfirst($koreksi->status_after) }}</td>
                            <td>{{ $koreksi->reason }}</td>
                            <td>{{ $koreksi->correctedBy?->name ?? '-' }}</td>
                            <td>{{ $koreksi->corrected_at?->translatedFormat('d M Y, H:i') ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="koreksi-empty">Belum ada riwayat koreksi transaksi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="koreksi-footer">
            <span>Menampilkan {{ $koreksis->firstItem() ?? 0 }}-{{ $koreksis->lastItem() ?? 0 }} dari {{ $koreksis->total() }} koreksi</span>
            {{ $koreksis->links() }}
        </div>
    </div>
</div>
@endsection
