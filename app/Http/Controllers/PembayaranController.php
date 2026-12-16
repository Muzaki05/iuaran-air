<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Models\PembayaranCorrection;
use App\Models\Tagihan;
use App\Models\Warga;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class PembayaranController extends Controller
{
    private function isPetugas(): bool
    {
        return (auth()->user()?->role ?? null) === 'petugas';
    }

    private function isWarga(): bool
    {
        return (auth()->user()?->role ?? null) === 'warga';
    }

    private function petugasRt(): ?string
    {
        if (! $this->isPetugas()) {
            return null;
        }

        $rt = trim((string) (auth()->user()?->rt ?? ''));

        return $rt !== '' ? $rt : null;
    }

    private function denyPetugasWriteAccess(): void
    {
        if ($this->isPetugas()) {
            abort(403, 'Petugas RT hanya memiliki akses melihat riwayat pembayaran di wilayah RT-nya.');
        }
    }

    private function applyRtScopeToPembayaran(Builder $query): Builder
    {
        $petugasRt = $this->petugasRt();

        if ((auth()->user()?->role ?? null) === 'warga') {
            $wargaId = auth()->user()?->warga?->id;

            if (! $wargaId) {
                return $query->whereRaw('1 = 0');
            }

            return $query->whereHas('tagihan', function ($q) use ($wargaId) {
                $q->where('warga_id', $wargaId);
            });
        }

        if ($this->isPetugas()) {
            if (! $petugasRt) {
                return $query->whereRaw('1 = 0');
            }

            $query->whereHas('tagihan.warga', function ($q) use ($petugasRt) {
                $q->where('rt', $petugasRt);
            });
        }

        return $query;
    }

    private function applyRtScopeToTagihan(Builder $query): Builder
    {
        $petugasRt = $this->petugasRt();

        if ((auth()->user()?->role ?? null) === 'warga') {
            $wargaId = auth()->user()?->warga?->id;

            return $wargaId
                ? $query->where('warga_id', $wargaId)
                : $query->whereRaw('1 = 0');
        }

        if ($this->isPetugas()) {
            if (! $petugasRt) {
                return $query->whereRaw('1 = 0');
            }

            $query->whereHas('warga', function ($q) use ($petugasRt) {
                $q->where('rt', $petugasRt);
            });
        }

        return $query;
    }

    private function ensurePembayaranAuthorized(Pembayaran $pembayaran): void
    {
        $role = auth()->user()?->role;

        if ($role === 'petugas') {
            $petugasRt = $this->petugasRt();
            $wargaRt = trim((string) optional(optional($pembayaran->tagihan)->warga)->rt);

            if (! $petugasRt || $wargaRt !== $petugasRt) {
                abort(403, 'Anda hanya berhak mengakses data pembayaran di wilayah RT Anda.');
            }
        }

        if ($role === 'warga') {
            $warga = auth()->user()?->warga;
            $tagihanWargaId = $pembayaran->tagihan?->warga_id;

            if (! $warga || (string) $warga->id !== (string) $tagihanWargaId) {
                abort(403, 'Anda hanya dapat melihat riwayat pembayaran milik Anda.');
            }
        }
    }

    private function filteredPembayaranQuery(Request $request): Builder
    {
        $petugasRt = $this->petugasRt();
        $query = Pembayaran::with(['tagihan.warga', 'petugas']);
        $this->applyRtScopeToPembayaran($query);

        if ($search = $request->input('search')) {
            $query->whereHas('tagihan.warga', function ($q) use ($search, $petugasRt) {
                if ($petugasRt) {
                    $q->where('rt', $petugasRt);
                }

                $q->where(function ($sub) use ($search) {
                    $sub->where('nama_kepala_keluarga', 'like', "%{$search}%")
                        ->orWhere('nik', 'like', "%{$search}%");
                });
            });
        }

        $metode = $request->input('metode');
        if ($metode && $metode !== 'Semua Metode') {
            $query->where('metode', $metode === 'Tunai' ? 'cash' : 'qris');
        }

        $status = strtolower((string) $request->input('status'));
        if ($status && $status !== 'semua status') {
            $query->where('status', $status === 'lunas' ? 'berhasil' : $status);
        }

        return $query;
    }

    public function index(Request $request)
    {
        $petugasRt = $this->petugasRt();

        $pembayarans = $this->filteredPembayaranQuery($request)
            ->latest('waktu_bayar')
            ->paginate(10)
            ->withQueryString();

        $statPembayaranQuery = Pembayaran::query();
        $this->applyRtScopeToPembayaran($statPembayaranQuery);

        $totalTransaksi = (clone $statPembayaranQuery)->count();
        $totalNominal = (clone $statPembayaranQuery)->sum('jumlah_bayar');

        $pembayaranHariIni = (clone $statPembayaranQuery)->whereDate(
            'waktu_bayar',
            today()
        )->count();

        $tunggakanQuery = Tagihan::whereIn(
            'status',
            ['belum_bayar', 'terlambat']
        );
        $this->applyRtScopeToTagihan($tunggakanQuery);
        $totalTunggakan = $tunggakanQuery->count();

        $wargaRt = collect();
        $tagihanBelumLunas = collect();

        if ($this->isPetugas()) {
            $wargaRt = Warga::where('status', 'aktif')
                ->where('rt', $petugasRt)
                ->orderBy('nama_kepala_keluarga')
                ->get();

            $tagihanBelumLunas = Tagihan::with('warga')
                ->whereIn('status', ['belum_bayar', 'terlambat'])
                ->whereHas('warga', function ($query) use ($petugasRt) {
                    $query->where('rt', $petugasRt);
                })
                ->orderBy('tahun')
                ->orderBy('bulan')
                ->get();
        } elseif ($this->isWarga()) {
            $tagihanBelumLunasQuery = Tagihan::with('warga')
                ->whereIn('status', ['belum_bayar', 'terlambat']);
            $this->applyRtScopeToTagihan($tagihanBelumLunasQuery);
            $tagihanBelumLunas = $tagihanBelumLunasQuery
                ->orderByDesc('tahun')
                ->orderByDesc('bulan')
                ->get();
        }

        return view('pembayaran.index', compact(
            'pembayarans',
            'totalTransaksi',
            'totalNominal',
            'pembayaranHariIni',
            'totalTunggakan',
            'petugasRt',
            'wargaRt',
            'tagihanBelumLunas'
        ));
    }

    public function export(Request $request)
    {
        $pembayarans = $this->filteredPembayaranQuery($request)
            ->latest('waktu_bayar')
            ->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Riwayat Pembayaran');
        $sheet->fromArray([[
            'No',
            'Nama Kepala Keluarga',
            'NIK',
            'RT',
            'Periode',
            'Nominal (Rp)',
            'Metode',
            'Waktu Pembayaran',
            'Status',
        ]], null, 'A1');

        foreach ($pembayarans as $index => $pembayaran) {
            $warga = $pembayaran->tagihan?->warga;
            $tagihan = $pembayaran->tagihan;
            $row = $index + 2;
            $sheet->fromArray([[
                $index + 1,
                $warga?->nama_kepala_keluarga ?? '-',
                $warga?->nik ?? '-',
                $warga?->rt ?? '-',
                $tagihan ? $tagihan->bulan_label.' '.$tagihan->tahun : '-',
                (float) $pembayaran->jumlah_bayar,
                $pembayaran->metode === 'cash' ? 'Tunai' : 'QRIS',
                $pembayaran->waktu_bayar?->format('d-m-Y H:i') ?? '-',
                match ($pembayaran->status) {
                    'berhasil' => 'Lunas',
                    'pending' => 'Pending',
                    'gagal' => 'Gagal',
                    default => ucfirst((string) $pembayaran->status),
                },
            ]], null, 'A'.$row);
            $sheet->setCellValueExplicit('C'.$row, $warga?->nik ?? '-', DataType::TYPE_STRING);
        }

        $lastRow = max(1, $pembayarans->count() + 1);
        $sheet->getStyle('A1:I1')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A1:I1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('1D4ED8');
        $sheet->getStyle('F2:F'.$lastRow)->getNumberFormat()->setFormatCode('#,##0');
        foreach ([
            'A' => 8,
            'B' => 28,
            'C' => 20,
            'D' => 10,
            'E' => 22,
            'F' => 18,
            'G' => 14,
            'H' => 22,
            'I' => 14,
        ] as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }
        $sheet->freezePane('A2');
        $sheet->setAutoFilter('A1:I'.$lastRow);

        $rt = $this->petugasRt();
        $filename = 'riwayat-pembayaran'.($rt ? '-rt-'.$rt : '').'-'.now()->format('Ymd-His').'.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            try {
                (new Xlsx($spreadsheet))->save('php://output');
            } finally {
                $spreadsheet->disconnectWorksheets();
            }
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function create()
    {
        $tagihanQuery = Tagihan::with('warga')
            ->whereIn('status', ['belum_bayar', 'terlambat']);
        $this->applyRtScopeToTagihan($tagihanQuery);
        $tagihans = $tagihanQuery->get();

        $wargaQuery = Warga::where('status', 'aktif')->orderBy('nama_kepala_keluarga');

        if ((auth()->user()?->role ?? null) === 'warga') {
            $wargaId = auth()->user()?->warga?->id;
            $wargaQuery->whereKey($wargaId ?: 0);
        } elseif ($this->isPetugas()) {
            $petugasRt = $this->petugasRt();
            $wargaQuery->where('rt', $petugasRt ?: '');
        }

        $wargas = $wargaQuery->get();
        $tahunOptions = Tagihan::query()
            ->when($this->isPetugas(), function ($query) {
                $query->whereHas('warga', fn (Builder $q) => $q->where('rt', $this->petugasRt()));
            })
            ->when((auth()->user()?->role ?? null) === 'warga', function ($query) {
                $wargaId = auth()->user()?->warga?->id;
                $query->where('warga_id', $wargaId ?: 0);
            })
            ->distinct()
            ->orderByDesc('tahun')
            ->pluck('tahun');

        $annualTagihanQuery = Tagihan::with('warga')
            ->whereIn('bulan', range(1, 12));
        $this->applyRtScopeToTagihan($annualTagihanQuery);
        $annualTagihans = $annualTagihanQuery
            ->orderBy('tahun')
            ->orderBy('bulan')
            ->get();

        return view('pembayaran.create', compact(
            'tagihans',
            'wargas',
            'tahunOptions',
            'annualTagihans'
        ));
    }

    private function storeTahunan(Request $request)
    {
        $isWarga = (auth()->user()?->role ?? null) === 'warga';
        $validated = $request->validate([
            'warga_id' => $isWarga
                ? 'nullable|integer'
                : 'required|integer|exists:warga,id',
            'tahun' => ['required', 'integer', 'between:2000,2100'],
            'metode_pembayaran' => $isWarga
                ? 'required|in:QRIS'
                : 'required|in:Tunai,QRIS',
            'waktu_bayar' => 'nullable|required_if:metode_pembayaran,Tunai|date',
            'catatan' => 'nullable|string',
            'keterangan' => 'nullable|string',
        ]);

        $role = auth()->user()?->role;
        $wargaId = $isWarga
            ? auth()->user()?->warga?->id
            : (int) $validated['warga_id'];

        if (! $wargaId) {
            throw ValidationException::withMessages([
                'warga_id' => 'Warga tidak ditemukan pada akun yang digunakan.',
            ]);
        }

        $pembayaran = DB::transaction(function () use ($validated, $wargaId, $role, $isWarga) {
            $warga = Warga::whereKey($wargaId)
                ->lockForUpdate()
                ->first();

            if (! $warga) {
                throw ValidationException::withMessages([
                    'warga_id' => 'Warga tidak ditemukan.',
                ]);
            }

            if ($role === 'petugas') {
                $petugasRt = $this->petugasRt();
                if (! $petugasRt || trim((string) $warga->rt) !== $petugasRt) {
                    throw ValidationException::withMessages([
                        'warga_id' => 'Warga tidak berada dalam wilayah RT Anda.',
                    ]);
                }
            }

            if ($role === 'warga' && (string) $warga->id !== (string) auth()->user()?->warga?->id) {
                throw ValidationException::withMessages([
                    'warga_id' => 'Anda hanya dapat membayar tagihan milik sendiri.',
                ]);
            }

            $tagihans = Tagihan::where('warga_id', $warga->id)
                ->where('tahun', (int) $validated['tahun'])
                ->whereIn('status', ['belum_bayar', 'terlambat'])
                ->orderBy('bulan')
                ->lockForUpdate()
                ->get();

            if ($tagihans->isEmpty()) {
                throw ValidationException::withMessages([
                    'tahun' => 'Tidak ada tagihan yang belum lunas untuk tahun tersebut.',
                ]);
            }

            foreach ($tagihans as $tagihan) {
                $pendingOrSuccess = $tagihan->pembayaranTahunan()
                    ->whereIn('pembayaran.status', ['pending', 'berhasil'])
                    ->exists();

                if ($pendingOrSuccess) {
                    throw ValidationException::withMessages([
                        'tahun' => 'Sebagian tagihan dalam periode ini sedang diproses atau sudah lunas.',
                    ]);
                }

                $legacyPayment = Pembayaran::where('tagihan_id', $tagihan->id)
                    ->whereIn('status', ['pending', 'berhasil'])
                    ->exists();

                if ($legacyPayment) {
                    throw ValidationException::withMessages([
                        'tahun' => 'Sebagian tagihan sudah memiliki transaksi pembayaran aktif.',
                    ]);
                }
            }

            $total = (int) $tagihans->sum('nominal');
            $metode = $validated['metode_pembayaran'] === 'Tunai' ? 'cash' : 'qris';
            $isTunai = $metode === 'cash';

            $pembayaran = new Pembayaran;
            $pembayaran->fill([
                'tagihan_id' => $tagihans->first()->id,
                'jenis_pembayaran' => 'tahunan',
                'tahun_pembayaran' => (int) $validated['tahun'],
                'petugas_id' => Auth::id(),
                'metode' => $metode,
                'jumlah_bayar' => $total,
                'catatan' => $validated['catatan'] ?? $validated['keterangan'] ?? null,
                'status' => $isTunai ? 'berhasil' : 'pending',
                'waktu_bayar' => $isTunai
                    ? ($validated['waktu_bayar'] ?? now())
                    : null,
            ]);
            $pembayaran->save();

            foreach ($tagihans as $tagihan) {
                $pembayaran->tagihanTahunan()->attach($tagihan->id, [
                    'nominal_saat_bayar' => (int) $tagihan->nominal,
                ]);

                if ($isTunai) {
                    $tagihan->update(['status' => 'lunas']);
                }
            }

            return $pembayaran;
        });

        return redirect()
            ->route('pembayaran.show', $pembayaran)
            ->with(
                'success',
                $pembayaran->status === 'pending'
                    ? 'Pembayaran tahunan QRIS dibuat. Lanjutkan pembayaran melalui Midtrans.'
                    : 'Pembayaran tahunan tunai berhasil dicatat.'
            );
    }

    public function store(Request $request)
    {
        if (strtolower((string) $request->input('jenis_pembayaran', 'bulanan')) === 'tahunan') {
            return $this->storeTahunan($request);
        }

        $metodeInput = strtolower((string) $request->input(
            'metode_pembayaran',
            $request->input('metode', '')
        ));
        $metodePembayaran = $metodeInput === 'qris' ? 'QRIS' : 'Tunai';
        $request->merge([
            'metode_pembayaran' => $metodePembayaran,
            'waktu_bayar' => $request->input(
                'waktu_bayar',
                $request->input('tanggal_bayar')
            ),
        ]);

        $isWarga = (auth()->user()?->role ?? null) === 'warga';
        $validated = $request->validate([
            'tagihan_id' => 'required|exists:tagihan,id',
            'metode_pembayaran' => $isWarga
                ? 'required|in:QRIS'
                : 'required|in:Tunai,QRIS',
            'waktu_bayar' => 'nullable|required_if:metode_pembayaran,Tunai|date',
            'catatan' => 'nullable|string',
            'keterangan' => 'nullable|string',
            'warga_id' => $this->isPetugas() ? 'required|exists:warga,id' : 'nullable|exists:warga,id',
        ]);

        $pembayaran = DB::transaction(function () use ($validated) {
            $tagihan = Tagihan::whereKey($validated['tagihan_id'])
                ->with('warga')
                ->lockForUpdate()
                ->firstOrFail();

            if ($this->isPetugas()) {
                $petugasRt = $this->petugasRt();
                $wargaRt = trim((string) optional($tagihan->warga)->rt);

                if (
                    ! $petugasRt
                    || $wargaRt !== $petugasRt
                    || (string) $tagihan->warga_id !== (string) $validated['warga_id']
                ) {
                    throw ValidationException::withMessages([
                        'tagihan_id' => 'Tagihan tidak sesuai dengan wilayah atau warga yang dipilih.',
                    ]);
                }
            }

            if (
                (auth()->user()?->role ?? null) === 'warga'
                && (string) $tagihan->warga_id !== (string) auth()->user()?->warga?->id
            ) {
                throw ValidationException::withMessages([
                    'tagihan_id' => 'Anda hanya dapat membayar tagihan milik sendiri.',
                ]);
            }

            if (in_array($tagihan->status, ['lunas', 'Lunas'], true)) {
                throw ValidationException::withMessages([
                    'tagihan_id' => 'Tagihan ini sudah lunas.',
                ]);
            }

            $pembayaran = Pembayaran::where('tagihan_id', $tagihan->id)
                ->lockForUpdate()
                ->first();

            if ($pembayaran?->status === 'berhasil') {
                throw ValidationException::withMessages([
                    'tagihan_id' => 'Pembayaran untuk tagihan ini sudah berhasil.',
                ]);
            }

            if ($pembayaran?->status === 'pending') {
                if (
                    $validated['metode_pembayaran'] !== 'QRIS' ||
                    $pembayaran->metode !== 'qris'
                ) {
                    throw ValidationException::withMessages([
                        'tagihan_id' => 'Tagihan ini sedang menunggu pembayaran QRIS.',
                    ]);
                }

                return $pembayaran;
            }

            $metode = $validated['metode_pembayaran'] === 'Tunai'
                ? 'cash'
                : 'qris';

            $isTunai = $metode === 'cash';

            $pembayaran ??= new Pembayaran;

            $pembayaran->fill([
                'tagihan_id' => $tagihan->id,
                'petugas_id' => Auth::id(),
                'metode' => $metode,
                'jumlah_bayar' => $tagihan->nominal,
                'catatan' => $validated['catatan']
                    ?? $validated['keterangan']
                    ?? null,
                'status' => $isTunai ? 'berhasil' : 'pending',
                'waktu_bayar' => $isTunai
                    ? ($validated['waktu_bayar'] ?? now())
                    : null,
                'midtrans_order_id' => null,
                'midtrans_transaction_id' => null,
            ]);

            $pembayaran->save();

            if ($isTunai) {
                $tagihan->update([
                    'status' => 'lunas',
                ]);
            }

            return $pembayaran;
        });

        return redirect()
            ->route('pembayaran.show', $pembayaran)
            ->with(
                'success',
                $pembayaran->status === 'pending'
                    ? 'Pembayaran QRIS dibuat. Lanjutkan pembayaran melalui Midtrans.'
                    : 'Pembayaran tunai berhasil dicatat.'
            );
    }

    public function show($id)
    {
        $pembayaran = Pembayaran::with([
            'tagihan.warga',
            'tagihanTahunan.warga',
            'petugas'
        ])->findOrFail($id);

        $this->ensurePembayaranAuthorized($pembayaran);

        return view('pembayaran.show', compact('pembayaran'));
    }

    /**
     * Sinkronkan status pembayaran QRIS langsung ke Midtrans.
     * Dipakai setelah popup Snap selesai, sebagai cadangan jika
     * notifikasi webhook belum/tidak sampai.
     */
    public function syncMidtransStatus($id)
    {
        $pembayaran = Pembayaran::with('tagihan')->findOrFail($id);

        $this->ensurePembayaranAuthorized($pembayaran);

        if (
            $pembayaran->metode !== 'qris'
            || ! $pembayaran->midtrans_order_id
            || ! config('midtrans.server_key')
        ) {
            return response()->json(['status' => $pembayaran->status]);
        }

        if ($pembayaran->status !== 'pending') {
            return response()->json(['status' => $pembayaran->status]);
        }

        \Midtrans\Config::$serverKey = config('midtrans.server_key');
        \Midtrans\Config::$isProduction = config('midtrans.is_production');

        try {
            $remote = (object) (array) \Midtrans\Transaction::status($pembayaran->midtrans_order_id);
        } catch (\Throwable $e) {
            Log::warning('Midtrans status check failed.', [
                'pembayaran_id' => $pembayaran->id,
                'order_id' => $pembayaran->midtrans_order_id,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['status' => $pembayaran->status]);
        }

        $transactionStatus = $remote->transaction_status ?? null;
        $fraudStatus = $remote->fraud_status ?? null;
        $grossAmount = (float) ($remote->gross_amount ?? 0);

        DB::transaction(function () use ($pembayaran, $remote, $transactionStatus, $fraudStatus, $grossAmount) {
            $locked = Pembayaran::with(['tagihan', 'tagihanTahunan'])
                ->whereKey($pembayaran->id)
                ->lockForUpdate()
                ->first();

            if ($locked->status !== 'pending') {
                return;
            }

            $settled = $transactionStatus === 'settlement'
                || ($transactionStatus === 'capture' && $fraudStatus === 'accept');

            if ($settled && $grossAmount === (float) $locked->jumlah_bayar) {
                $locked->update([
                    'status' => 'berhasil',
                    'waktu_bayar' => now(),
                    'midtrans_transaction_id' => $remote->transaction_id ?? null,
                ]);

                if ($locked->jenis_pembayaran === 'tahunan') {
                    foreach ($locked->tagihanTahunan as $tagihan) {
                        if (in_array($tagihan->status, ['belum_bayar', 'terlambat'], true)) {
                            $tagihan->update(['status' => 'lunas']);
                        }
                    }
                } else {
                    $locked->tagihan->update(['status' => 'lunas']);
                }
            } elseif (in_array($transactionStatus, ['deny', 'cancel', 'expire', 'failure'], true)) {
                $locked->update([
                    'status' => 'gagal',
                    'midtrans_transaction_id' => $remote->transaction_id ?? null,
                ]);
            }
        });

        return response()->json(['status' => $pembayaran->fresh()->status]);
    }

    /**
     * Menghasilkan Snap Token Midtrans
     * untuk pembayaran online menggunakan QRIS.
     */
    public function generateSnapToken(Request $request, $id)
    {
        $pembayaran = Pembayaran::with([
            'tagihan.warga'
        ])->findOrFail($id);

        $this->ensurePembayaranAuthorized($pembayaran);

        if (
            $pembayaran->metode !== 'qris' ||
            $pembayaran->status !== 'pending'
        ) {
            return response()->json([
                'status' => 'error',
                'message' => 'Tagihan ini tidak menunggu pembayaran QRIS.',
            ], 422);
        }

        if (
            !config('midtrans.server_key') ||
            !config('midtrans.client_key')
        ) {
            return response()->json([
                'status' => 'error',
                'message' => 'Konfigurasi Midtrans belum lengkap.',
            ], 503);
        }

        \Midtrans\Config::$serverKey = config('midtrans.server_key');
        \Midtrans\Config::$isProduction = config('midtrans.is_production');
        \Midtrans\Config::$isSanitized = true;
        \Midtrans\Config::$is3ds = true;

        $namaWarga = $pembayaran->tagihan->warga->nama_kepala_keluarga
            ?? 'Warga Cibuntu';

        $emailWarga = $pembayaran->tagihan->warga->email ?? null;

        $orderId = DB::transaction(function () use ($pembayaran) {
            $lockedPayment = Pembayaran::whereKey($pembayaran->id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedPayment->midtrans_order_id = 'SIPADA-' . $lockedPayment->id . '-' . Str::random(12);
            $lockedPayment->save();

            return $lockedPayment->midtrans_order_id;
        });

        $params = [
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => (int) $pembayaran->jumlah_bayar,
            ],
            'enabled_payments' => [
                'other_qris'
            ],
            'customer_details' => [
                'first_name' => $namaWarga,
                'email' => $emailWarga ?: 'warga@cibuntu.desa.id',
            ],
            'callbacks' => [
                'finish' => route('pembayaran.show', $pembayaran->id),
            ],
        ];

        try {
            $snapToken = \Midtrans\Snap::getSnapToken($params);

            return response()->json([
                'status' => 'success',
                'snapToken' => $snapToken,
            ]);
        } catch (\Throwable $e) {
            Log::error('Midtrans Snap token request failed.', [
                'pembayaran_id' => $pembayaran->id,
                'order_id' => $orderId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Midtrans gagal membuat token pembayaran.',
            ], 502);
        }
    }

    public function destroy($id)
    {
        abort_unless(
            (auth()->user()?->role ?? null) === 'admin',
            403,
            'Hanya admin yang dapat menghapus transaksi pembayaran.'
        );

        $result = DB::transaction(function () use ($id) {
            $pembayaran = Pembayaran::whereKey($id)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array(strtolower((string) $pembayaran->status), ['berhasil', 'lunas'], true)) {
                return 'berhasil';
            }

            if ($pembayaran->tagihan) {
                $pembayaran->tagihan->update([
                    'status' => 'belum_bayar',
                ]);
            }

            $pembayaran->delete();

            return 'deleted';
        });

        if ($result === 'berhasil') {
            return redirect()
                ->route('pembayaran.index')
                ->with(
                    'error',
                    'Transaksi pembayaran berhasil tidak dapat dihapus karena merupakan bukti pembayaran warga.'
                );
        }

        return redirect()
            ->route('pembayaran.index')
            ->with(
                'success',
                'Data transaksi pembayaran yang belum berhasil dipindahkan dari riwayat aktif.'
            );
    }

    public function koreksi(Request $request, $id)
    {
        abort_unless(
            (auth()->user()?->role ?? null) === 'admin',
            403,
            'Hanya admin yang dapat melakukan koreksi transaksi.'
        );

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
            'correction_note' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($id, $validated) {
            $pembayaran = Pembayaran::with(['tagihan.warga', 'petugas'])
                ->whereKey($id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($pembayaran->metode !== 'cash') {
                throw ValidationException::withMessages([
                    'reason' => 'Transaksi QRIS hanya dapat dikoreksi melalui mekanisme Midtrans/refund yang valid.',
                ]);
            }

            $statusBefore = (string) $pembayaran->status;
            $statusAfter = $statusBefore;

            $pembayaranCorrection = PembayaranCorrection::create([
                'pembayaran_id' => $pembayaran->id,
                'corrected_by' => auth()->id(),
                'original_snapshot' => [
                    'pembayaran_id' => $pembayaran->id,
                    'tagihan_id' => $pembayaran->tagihan_id,
                    'petugas_id' => $pembayaran->petugas_id,
                    'metode' => $pembayaran->metode,
                    'jumlah_bayar' => $pembayaran->jumlah_bayar,
                    'bukti_foto' => $pembayaran->bukti_foto,
                    'catatan' => $pembayaran->catatan,
                    'status' => $statusBefore,
                    'waktu_bayar' => $pembayaran->waktu_bayar?->format('Y-m-d H:i:s'),
                    'midtrans_order_id' => $pembayaran->midtrans_order_id,
                    'midtrans_transaction_id' => $pembayaran->midtrans_transaction_id,
                ],
                'status_before' => $statusBefore,
                'status_after' => $statusAfter,
                'reason' => trim($validated['reason']),
                'correction_note' => isset($validated['correction_note'])
                    ? trim($validated['correction_note'])
                    : null,
                'corrected_at' => now(),
            ]);

            $catatanKoreksi = 'Koreksi transaksi oleh ' . auth()->user()->name
                . ' pada ' . now()->format('d-m-Y H:i')
                . ': ' . trim($validated['reason']);
            $catatanAwal = trim((string) $pembayaran->catatan);
            $pembayaran->update([
                'catatan' => $catatanAwal !== ''
                    ? $catatanAwal . "\n" . $catatanKoreksi
                    : $catatanKoreksi,
            ]);

            if ($statusBefore === 'berhasil' && $pembayaran->tagihan) {
                $pembayaran->tagihan->update([
                    'status' => 'lunas',
                ]);
            }

            return $pembayaranCorrection;
        });

        return redirect()
            ->route('pembayaran.index')
            ->with('success', 'Koreksi transaksi tunai berhasil dicatat. Data transaksi asli tetap tersimpan.');
    }

    public function koreksiIndex()
    {
        abort_unless(
            (auth()->user()?->role ?? null) === 'admin',
            403,
            'Hanya admin yang dapat melihat riwayat koreksi.'
        );

        $koreksis = PembayaranCorrection::with([
            'pembayaran.tagihan.warga',
            'correctedBy',
        ])
            ->latest('corrected_at')
            ->latest('id')
            ->paginate(10);

        return view('pembayaran.koreksi', compact('koreksis'));
    }
}