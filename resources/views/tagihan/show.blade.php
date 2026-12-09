@extends('layouts.app')

@section('title', 'Detail Tagihan')
@section('subtitle', 'Informasi lengkap tagihan iuran air warga')

@section('content')

<div style="max-width: 800px; margin: 0 auto; background: #ffffff; padding: 2rem; border-radius: 0.75rem; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
    
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; border-bottom: 1px solid #e2e8f0; padding-bottom: 1rem;">
        <h2 style="font-size: 1.25rem; font-weight: 700; color: #0f172a; margin: 0;">
            <i class="fa-solid fa-file-invoice" style="color: #2563eb; margin-right: 0.5rem;"></i> Detail Tagihan Warga
        </h2>
        <a href="{{ route('tagihan.index') }}" style="color: #64748b; text-decoration: none; font-size: 0.9rem; font-weight: 600;">
            <i class="fa-solid fa-arrow-left"></i> Kembali
        </a>
    </div>

    <!-- Informasi Warga -->
    <div style="margin-bottom: 1.5rem;">
        <h3 style="font-size: 0.95rem; font-weight: 700; color: #1e293b; margin-bottom: 0.75rem;"><i class="fa-solid fa-user" style="color: #2563eb; margin-right: 0.4rem;"></i> Data Warga</h3>
        <table style="width: 100%; border-collapse: collapse; font-size: 0.9rem;">
            <tr style="border-bottom: 1px solid #f1f5f9;">
                <td style="padding: 0.6rem 0; color: #64748b; width: 30%;">Nama Kepala Keluarga</td>
                <td style="padding: 0.6rem 0; font-weight: 600; color: #0f172a;">{{ $tagihan->warga->nama_kepala_keluarga ?? '-' }}</td>
            </tr>
            <tr style="border-bottom: 1px solid #f1f5f9;">
                <td style="padding: 0.6rem 0; color: #64748b;">NIK</td>
                <td style="padding: 0.6rem 0; color: #0f172a;">{{ $tagihan->warga->nik ?? '-' }}</td>
            </tr>
            <tr style="border-bottom: 1px solid #f1f5f9;">
                <td style="padding: 0.6rem 0; color: #64748b;">RT / RW</td>
                <td style="padding: 0.6rem 0; color: #0f172a;">{{ $tagihan->warga->rt ?? '-' }} / {{ $tagihan->warga->rw ?? '-' }}</td>
            </tr>
            <tr style="border-bottom: 1px solid #f1f5f9;">
                <td style="padding: 0.6rem 0; color: #64748b;">Alamat</td>
                <td style="padding: 0.6rem 0; color: #0f172a;">{{ $tagihan->warga->alamat ?? '-' }}</td>
            </tr>
        </table>
    </div>

    <!-- Informasi Tagihan -->
    <div style="margin-bottom: 2rem;">
        <h3 style="font-size: 0.95rem; font-weight: 700; color: #1e293b; margin-bottom: 0.75rem;"><i class="fa-solid fa-receipt" style="color: #2563eb; margin-right: 0.4rem;"></i> Informasi Tagihan</h3>
        <table style="width: 100%; border-collapse: collapse; font-size: 0.9rem;">
            <tr style="border-bottom: 1px solid #f1f5f9;">
                <td style="padding: 0.6rem 0; color: #64748b; width: 30%;">Periode</td>
                <td style="padding: 0.6rem 0; font-weight: 600; color: #0f172a;">{{ $tagihan->bulan_label }} {{ $tagihan->tahun }}</td>
            </tr>
            <tr style="border-bottom: 1px solid #f1f5f9;">
                <td style="padding: 0.6rem 0; color: #64748b;">Nominal</td>
                <td style="padding: 0.6rem 0; font-weight: 700; color: #2563eb;">Rp {{ number_format($tagihan->nominal, 0, ',', '.') }}</td>
            </tr>
            <tr style="border-bottom: 1px solid #f1f5f9;">
                <td style="padding: 0.6rem 0; color: #64748b;">Jatuh Tempo</td>
                <td style="padding: 0.6rem 0; color: #0f172a;">{{ date('d M Y', strtotime($tagihan->jatuh_tempo)) }}</td>
            </tr>
            <tr style="border-bottom: 1px solid #f1f5f9;">
                <td style="padding: 0.6rem 0; color: #64748b;">Status</td>
                <td style="padding: 0.6rem 0;">
                    @if($tagihan->status == 'lunas')
                        <span style="background: #dcfce7; color: #166534; padding: 0.25rem 0.75rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 600;">Lunas</span>
                    @elseif($tagihan->status == 'belum_bayar')
                        <span style="background: #fee2e2; color: #991b1b; padding: 0.25rem 0.75rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 600;">Belum Bayar</span>
                    @else
                        <span style="background: #fef3c7; color: #92400e; padding: 0.25rem 0.75rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 600;">Terlambat</span>
                    @endif
                </td>
            </tr>
            <tr>
                <td style="padding: 0.6rem 0; color: #64748b;">Keterangan</td>
                <td style="padding: 0.6rem 0; color: #0f172a;">{{ $tagihan->keterangan ?? '-' }}</td>
            </tr>
        </table>
    </div>

    <!-- Tombol Aksi Bawah -->
    <div style="display: flex; justify-content: flex-end; gap: 0.75rem;">
        <a href="{{ route('tagihan.index') }}" style="background: #e2e8f0; color: #475569; padding: 0.65rem 1.25rem; border-radius: 0.5rem; text-decoration: none; font-weight: 600; font-size: 0.9rem;">Kembali</a>
        <a href="{{ route('tagihan.edit', $tagihan->id) }}" style="background: #2563eb; color: white; padding: 0.65rem 1.5rem; border-radius: 0.5rem; text-decoration: none; font-weight: 600; font-size: 0.9rem;">Edit Tagihan</a>
    </div>

</div>

@endsection