@extends('layouts.app')

@section('title', 'Detail Warga')
@section('subtitle', 'Informasi data warga')

@section('content')

<div class="warga-page">

    <div style="margin-bottom: 1.25rem; display: flex; flex-wrap: wrap; gap: 0.5rem;">
        <a href="{{ route('warga.index') }}" style="display: inline-flex; align-items: center; gap: 0.5rem; text-decoration: none; color: #2563eb; font-weight: 600; background: #eff6ff; padding: 0.5rem 1rem; border-radius: 0.5rem; font-size: 0.9rem;">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Data Warga
        </a>
        <a href="{{ route('warga.edit', $warga->id) }}" style="display: inline-flex; align-items: center; gap: 0.5rem; text-decoration: none; color: #ffffff; font-weight: 600; background: #2563eb; padding: 0.5rem 1rem; border-radius: 0.5rem; font-size: 0.9rem;">
            <i class="fa-solid fa-pen"></i> Edit
        </a>
    </div>

    <div class="warga-page__card">
        <h4 style="font-size: 1.1rem; font-weight: 700; color: #0f172a; margin-bottom: 1.25rem;">Data Pribadi</h4>

        @php
            $rows = [
                'NIK' => $warga->nik,
                'Nama Kepala Keluarga' => $warga->nama_kepala_keluarga,
                'Alamat' => $warga->alamat,
                'RT' => $warga->rt,
                'RW' => $warga->rw,
                'No. HP' => $warga->no_hp,
            ];
        @endphp

        <dl style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem 1.5rem; margin: 0;">
            @foreach ($rows as $label => $value)
                <div>
                    <dt style="font-size: 0.8rem; color: #64748b; text-transform: uppercase; letter-spacing: 0.04em;">{{ $label }}</dt>
                    <dd style="margin: 0.2rem 0 0; font-weight: 600; color: #0f172a; word-break: break-word;">{{ $value ?: '-' }}</dd>
                </div>
            @endforeach
            <div>
                <dt style="font-size: 0.8rem; color: #64748b; text-transform: uppercase; letter-spacing: 0.04em;">Status</dt>
                <dd style="margin: 0.2rem 0 0;">
                    <span class="status-badge {{ $warga->status === 'aktif' ? 'status-badge--active' : 'status-badge--inactive' }}">{{ ucfirst(str_replace('_', ' ', $warga->status ?? '-')) }}</span>
                </dd>
            </div>
        </dl>
    </div>

</div>

@endsection
