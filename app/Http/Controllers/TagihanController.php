<?php

namespace App\Http\Controllers;

use App\Models\NotifikasiWa;
use App\Models\Pengaturan;
use App\Models\Tagihan;
use App\Models\Warga;
use App\Services\WhatsAppService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class TagihanController extends Controller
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
            abort(403, 'Petugas RT hanya memiliki akses memantau tagihan di wilayah RT-nya.');
        }

        if ($this->isWarga()) {
            abort(403, 'Akun warga hanya dapat melihat tagihan milik sendiri.');
        }
    }

    private function getTarifIuranPengaturan(): int
    {
        if (! class_exists(Pengaturan::class)) {
            return 5000;
        }

        $pengaturan = Pengaturan::query()->first();

        if (! $pengaturan) {
            return 5000;
        }

        $tarif = $pengaturan->tarif_iuran_air
            ?? $pengaturan->tarif_iuran
            ?? $pengaturan->tarif
            ?? 5000;

        return max(0, (int) $tarif);
    }

    private function getPeriodeOptions(): array
    {
        $bulanLabels = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];
        $minimumYear = min(2026, (int) (Tagihan::min('tahun') ?? 2026));
        $maximumYear = max(
            2026,
            (int) now()->year + 10,
            (int) (Tagihan::max('tahun') ?? 2026)
        );
        $options = [];

        for ($year = $minimumYear; $year <= $maximumYear; $year++) {
            foreach ($bulanLabels as $month => $label) {
                $options[sprintf('%04d-%02d', $year, $month)] = $label.' '.$year;
            }
        }

        return $options;
    }

    private function applyRtScopeToTagihan(Builder $query): Builder
    {
        if ($this->isWarga()) {
            $wargaId = auth()->user()?->warga?->id;

            if (! $wargaId) {
                return $query->whereRaw('1 = 0');
            }

            $query->where('warga_id', $wargaId);
        }

        if ($this->isPetugas()) {
            $petugasRt = $this->petugasRt();

            if (! $petugasRt) {
                return $query->whereRaw('1 = 0');
            }

            $query->whereHas('warga', function ($q) use ($petugasRt) {
                $q->where('rt', $petugasRt);
            });
        }

        return $query;
    }

    private function ensureTagihanAuthorized(Tagihan $tagihan): void
    {
        if ($this->isWarga()) {
            $wargaId = auth()->user()?->warga?->id;

            if (! $wargaId || (string) $tagihan->warga_id !== (string) $wargaId) {
                abort(403, 'Anda hanya dapat mengakses tagihan milik Anda.');
            }
        }

        if (! $this->isPetugas()) {
            return;
        }

        $petugasRt = $this->petugasRt();
        $wargaRt = trim((string) optional($tagihan->warga)->rt);

        if (! $petugasRt || $wargaRt !== $petugasRt) {
            abort(403, 'Anda hanya berhak mengakses tagihan warga di wilayah RT Anda.');
        }
    }

    public function index(Request $request)
    {
        $bulan = $request->input('bulan');
        $tahun = $request->input('tahun', date('Y'));
        $rt = $request->input('rt');
        $status = $request->input('status');
        $search = $request->input('search');

        $petugasRt = $this->petugasRt();

        $query = Tagihan::with('warga');
        $this->applyRtScopeToTagihan($query);

        if ($bulan && $bulan !== 'Semua Bulan') {
            $query->where('bulan', $bulan);
        }

        if ($tahun) {
            $query->where('tahun', $tahun);
        }

        if ($status && $status !== 'Semua Status') {
            $query->where('status', $status);
        }

        if ($search || ($rt && $rt !== 'Semua RT')) {
            $query->whereHas('warga', function ($q) use ($search, $rt, $petugasRt) {
                if ($petugasRt) {
                    $q->where('rt', $petugasRt);
                } elseif ($rt && $rt !== 'Semua RT') {
                    $q->where('rt', $rt);
                }

                if ($search) {
                    $q->where(function ($sub) use ($search) {
                        $sub->where('nama_kepala_keluarga', 'like', "%{$search}%")
                            ->orWhere('nik', 'like', "%{$search}%");
                    });
                }
            });
        }

        $tagihans = $query->paginate(10)->withQueryString();

        $baseStatQuery = Tagihan::query();
        $this->applyRtScopeToTagihan($baseStatQuery);

        $totalTagihan = (clone $baseStatQuery)->count();
        $sudahDibayar = (clone $baseStatQuery)->where('status', 'lunas')->count();
        $belumDibayar = (clone $baseStatQuery)->where('status', 'belum_bayar')->count();
        $terlambat = (clone $baseStatQuery)->where('status', 'terlambat')->count();

        $wargas = collect();

        if ($this->isPetugas()) {
            $wargas = Warga::where('status', 'aktif')
                ->when(
                    $petugasRt,
                    fn ($q) => $q->where('rt', $petugasRt),
                    fn ($q) => $q->whereRaw('1 = 0')
                )
                ->orderBy('nama_kepala_keluarga')
                ->get();
        }

        $notifQuery = NotifikasiWa::query();

        if ($this->isPetugas()) {
            if (! $petugasRt) {
                $notifQuery->whereRaw('1 = 0');
            } else {
                $notifQuery->whereHas('warga', function ($q) use ($petugasRt) {
                    $q->where('rt', $petugasRt);
                });
            }
        }

        $riwayatNotifikasi = (clone $notifQuery)
            ->latest('dikirim_pada')
            ->latest('id')
            ->take(10)
            ->get();

        $statistikNotifikasi = [
            'total_terkirim' => (clone $notifQuery)->where('status', 'terkirim')->count(),
            'total_gagal'    => (clone $notifQuery)->where('status', 'gagal')->count(),
            'total_log'       => (clone $notifQuery)->count(),
        ];

        $tarifDefault = $this->getTarifIuranPengaturan();
        $periodeOptions = $this->getPeriodeOptions();

        return view('tagihan.index', compact(
            'tagihans',
            'totalTagihan',
            'sudahDibayar',
            'belumDibayar',
            'terlambat',
            'wargas',
            'riwayatNotifikasi',
            'statistikNotifikasi',
            'petugasRt',
            'tarifDefault',
            'periodeOptions'
        ));
    }

    public function deleted()
    {
        $tagihans = Tagihan::onlyTrashed()
            ->with(['warga', 'deletedBy'])
            ->latest('deleted_at')
            ->latest('id')
            ->paginate(10);

        return view('tagihan.deleted', compact('tagihans'));
    }

    public function restore($id)
    {
        abort_unless(
            (auth()->user()?->role ?? null) === 'admin',
            403,
            'Hanya admin yang dapat memulihkan tagihan.'
        );

        $restored = DB::transaction(function () use ($id) {
            $tagihan = Tagihan::onlyTrashed()
                ->whereKey($id)
                ->lockForUpdate()
                ->firstOrFail();

            Warga::whereKey($tagihan->warga_id)
                ->lockForUpdate()
                ->firstOrFail();

            $duplicateExists = Tagihan::query()
                ->where('warga_id', $tagihan->warga_id)
                ->where('bulan', $tagihan->bulan)
                ->where('tahun', $tagihan->tahun)
                ->exists();

            if ($duplicateExists) {
                return false;
            }

            $tagihan->forceFill([
                'deleted_by' => null,
                'deletion_reason' => null,
            ])->save();

            return $tagihan->restore();
        });

        if (! $restored) {
            return redirect()->route('tagihan.deleted')
                ->with('warning', 'Tagihan tidak dapat dipulihkan karena periode yang sama sudah memiliki tagihan aktif.');
        }

        return redirect()->route('tagihan.deleted')
            ->with('success', 'Tagihan berhasil dipulihkan.');
    }

    public function create()
    {
        $this->denyPetugasWriteAccess();

        $wargas = Warga::where('status', 'aktif')->get();
        $tarifDefault = $this->getTarifIuranPengaturan();
        $periodeOptions = $this->getPeriodeOptions();

        $totalTagihan = Tagihan::count();
        $sudahDibayar = Tagihan::where('status', 'lunas')->count();
        $belumDibayar = Tagihan::where('status', 'belum_bayar')->count();
        $terlambat = Tagihan::where('status', 'terlambat')->count();

        $tagihans = Tagihan::paginate(10);

        return view('tagihan.create', compact(
            'wargas',
            'tarifDefault',
            'totalTagihan',
            'sudahDibayar',
            'belumDibayar',
            'terlambat',
            'tagihans',
            'periodeOptions'
        ));
    }

    public function store(Request $request)
    {
        abort_if($this->isWarga(), 403, 'Akun warga tidak dapat membuat tagihan.');

        if ($this->isPetugas()) {
            $petugasRt = $this->petugasRt();

            $request->validate([
                'warga_id' => 'required|exists:warga,id',
                'periode' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            ]);

            $warga = Warga::findOrFail($request->warga_id);

            if (! $petugasRt || trim((string) $warga->rt) !== $petugasRt) {
                abort(403, 'Anda hanya dapat membuat tagihan untuk warga di wilayah RT Anda.');
            }

            [$tahun, $bulan] = explode('-', $request->periode);

            $bulan = (int) $bulan;
            $tahun = (int) $tahun;

            $exists = Tagihan::where('warga_id', $warga->id)
                ->where('bulan', $bulan)
                ->where('tahun', $tahun)
                ->exists();

            if ($exists) {
                return redirect()->route('tagihan.index')
                    ->with('warning', "Tagihan untuk {$warga->nama_kepala_keluarga} pada periode tersebut sudah ada.");
            }

            $nominal = is_numeric($request->nominal)
                ? (float) $request->nominal
                : (float) $this->getTarifIuranPengaturan();

            $jatuhTempo = Carbon::create($tahun, $bulan, 1)
                ->endOfMonth()
                ->toDateString();

            Tagihan::create([
                'warga_id'    => $warga->id,
                'bulan'       => $bulan,
                'tahun'       => $tahun,
                'nominal'     => $nominal,
                'jatuh_tempo' => $jatuhTempo,
                'status'      => 'belum_bayar',
                'keterangan'  => 'Tagihan manual oleh Petugas RT ' . $petugasRt,
            ]);

            return redirect()->route('tagihan.index')
                ->with('success', "Tagihan manual untuk {$warga->nama_kepala_keluarga} berhasil dibuat.");
        }

        $request->validate([
            'warga_id'    => 'required|exists:warga,id',
            'bulan'       => 'required|integer|between:1,12',
            'tahun'       => 'required|numeric',
            'nominal'     => 'required|numeric',
            'jatuh_tempo' => 'required|date',
            'status'       => 'required|in:lunas,belum_bayar,terlambat',
        ]);

        Tagihan::create([
            'warga_id'    => $request->warga_id,
            'bulan'       => (int) $request->bulan,
            'tahun'       => $request->tahun,
            'nominal'     => $request->nominal,
            'jatuh_tempo' => $request->jatuh_tempo,
            'status'       => $request->status,
            'keterangan'  => $request->keterangan,
        ]);

        return redirect()->route('tagihan.index')
            ->with('success', 'Tagihan berhasil dibuat.');
    }

    public function show($id)
    {
        $tagihan = Tagihan::with('warga')->findOrFail($id);

        $this->ensureTagihanAuthorized($tagihan);

        $baseStatQuery = Tagihan::query();
        $this->applyRtScopeToTagihan($baseStatQuery);

        $totalTagihan = (clone $baseStatQuery)->count();
        $sudahDibayar = (clone $baseStatQuery)->where('status', 'lunas')->count();
        $belumDibayar = (clone $baseStatQuery)->where('status', 'belum_bayar')->count();
        $terlambat = (clone $baseStatQuery)->where('status', 'terlambat')->count();

        $tagihanQuery = Tagihan::query();
        $this->applyRtScopeToTagihan($tagihanQuery);

        $tagihans = $tagihanQuery->paginate(10);

        return view('tagihan.show', compact(
            'tagihan',
            'totalTagihan',
            'sudahDibayar',
            'belumDibayar',
            'terlambat',
            'tagihans'
        ));
    }

    public function edit($id)
    {
        $this->denyPetugasWriteAccess();

        $tagihan = Tagihan::with('warga')->findOrFail($id);
        $wargas = Warga::where('status', 'aktif')->get();

        $totalTagihan = Tagihan::count();
        $sudahDibayar = Tagihan::where('status', 'lunas')->count();
        $belumDibayar = Tagihan::where('status', 'belum_bayar')->count();
        $terlambat = Tagihan::where('status', 'terlambat')->count();

        $tagihans = Tagihan::paginate(10);

        return view('tagihan.edit', compact(
            'tagihan',
            'wargas',
            'totalTagihan',
            'sudahDibayar',
            'belumDibayar',
            'terlambat',
            'tagihans'
        ));
    }

    public function update(Request $request, $id)
    {
        $this->denyPetugasWriteAccess();

        $request->validate([
            'warga_id'    => 'required|exists:warga,id',
            'bulan'       => 'required|integer|between:1,12',
            'tahun'       => 'required|numeric',
            'nominal'     => 'required|numeric',
            'jatuh_tempo' => 'required|date',
            'status'       => 'required|in:lunas,belum_bayar,terlambat',
        ]);

        $tagihan = Tagihan::findOrFail($id);

        $tagihan->update([
            'warga_id'    => $request->warga_id,
            'bulan'       => (int) $request->bulan,
            'tahun'       => $request->tahun,
            'nominal'     => $request->nominal,
            'jatuh_tempo' => $request->jatuh_tempo,
            'status'       => $request->status,
            'keterangan'  => $request->keterangan,
        ]);

        return redirect()->route('tagihan.index')
            ->with('success', 'Data tagihan berhasil diperbarui.');
    }

    public function destroy(Request $request, $id)
    {
        abort_unless(
            (auth()->user()?->role ?? null) === 'admin',
            403,
            'Hanya admin yang dapat menghapus tagihan.'
        );

        $request->merge([
            'deletion_reason' => trim((string) $request->input('deletion_reason')),
        ]);

        $validated = $request->validate([
            'deletion_reason' => ['required', 'string', 'max:1000'],
        ]);

        $result = DB::transaction(function () use ($id, $validated) {
            $tagihan = Tagihan::whereKey($id)
                ->lockForUpdate()
                ->firstOrFail();

            $hasSuccessfulPayment = $tagihan->pembayaran()
                ->where('status', 'berhasil')
                ->exists();

            if ($tagihan->status === 'lunas' || $hasSuccessfulPayment) {
                return 'paid';
            }

            if (! in_array($tagihan->status, ['belum_bayar', 'terlambat'], true)) {
                return 'invalid_status';
            }

            $tagihan->forceFill([
                'deleted_by' => auth()->id(),
                'deletion_reason' => $validated['deletion_reason'],
            ])->save();

            $tagihan->delete();

            return 'deleted';
        });

        if ($result === 'paid') {
            return redirect()->route('tagihan.index')
                ->with('error', 'Tagihan ini sudah lunas dan memiliki riwayat pembayaran. Penghapusan tidak diizinkan.');
        }

        if ($result === 'invalid_status') {
            return redirect()->route('tagihan.index')
                ->with('error', 'Hanya tagihan belum bayar atau terlambat tanpa pembayaran berhasil yang dapat dihapus.');
        }

        return redirect()->route('tagihan.index')
            ->with('success', 'Tagihan berhasil dihapus.');
    }

    public function createGenerate(Request $request)
    {
        $this->denyPetugasWriteAccess();

        $bulan = $request->input('bulan', date('m'));
        $tahun = $request->input('tahun', date('Y'));

        $tarifDefault = $this->getTarifIuranPengaturan();

        $wargas = Warga::where('status', 'aktif')
            ->get()
            ->map(function ($warga) use ($bulan, $tahun) {

                $tagihanTerakhir = Tagihan::where('warga_id', $warga->id)
                    ->latest('tahun')
                    ->latest('bulan')
                    ->first();

                $sudahAdaPeriodeIni = Tagihan::where('warga_id', $warga->id)
                    ->where('bulan', $bulan)
                    ->where('tahun', $tahun)
                    ->exists();

                $warga->tagihan_terakhir_label = $tagihanTerakhir
                    ? $tagihanTerakhir->bulan_label . ' ' . $tagihanTerakhir->tahun
                    : 'Belum ada';

                $warga->sudah_ada_periode = $sudahAdaPeriodeIni;

                return $warga;
            });

        return view('tagihan.generate', compact(
            'wargas',
            'bulan',
            'tahun',
            'tarifDefault'
        ));
    }

    public function storeGenerate(Request $request)
    {
        $this->denyPetugasWriteAccess();

        $request->validate([
            'bulan'       => 'required|integer|between:1,12',
            'tahun'       => 'required|numeric',
            'nominal'     => 'required|numeric|min:0',
            'jatuh_tempo' => 'required|date',
            'warga_ids'   => 'required|array|min:1',
            'warga_ids.*' => 'integer|exists:warga,id',
        ]);

        $bulan = (int) $request->input('bulan');
        $tahun = $request->input('tahun');
        $nominal = $request->input('nominal');
        $jatuhTempo = $request->input('jatuh_tempo');

        $keterangan = $request->input(
            'keterangan',
            'Tagihan iuran air bulanan'
        );

        $berhasilCount = 0;

        foreach ($request->input('warga_ids') as $wargaId) {

            $exists = Tagihan::where('warga_id', $wargaId)
                ->where('bulan', $bulan)
                ->where('tahun', $tahun)
                ->exists();

            if (! $exists) {
                Tagihan::create([
                    'warga_id'    => $wargaId,
                    'bulan'       => $bulan,
                    'tahun'       => $tahun,
                    'nominal'     => $nominal,
                    'jatuh_tempo' => $jatuhTempo,
                    'status'       => 'belum_bayar',
                    'keterangan'  => $keterangan,
                ]);

                $berhasilCount++;
            }
        }

        return redirect()->route('tagihan.index')
            ->with('success', "Berhasil men-generate {$berhasilCount} tagihan bulanan baru.");
    }

    public function createGenerateTahunan(Request $request)
    {
        abort_unless(
            (auth()->user()?->role ?? null) === 'admin',
            403,
            'Hanya admin yang dapat membuat generate tagihan tahunan.'
        );

        $tahun = (int) $request->input('tahun', date('Y'));
        $tarifDefault = $this->getTarifIuranPengaturan();

        $wargas = Warga::where('status', 'aktif')
            ->orderBy('nama_kepala_keluarga')
            ->get()
            ->map(function ($warga) use ($tahun) {
                $tagihanTerakhir = Tagihan::where('warga_id', $warga->id)
                    ->latest('tahun')
                    ->latest('bulan')
                    ->first();

                $jumlahPeriodeTersedia = Tagihan::where('warga_id', $warga->id)
                    ->where('tahun', $tahun)
                    ->count();

                $warga->tagihan_terakhir_label = $tagihanTerakhir
                    ? $tagihanTerakhir->bulan_label.' '.$tagihanTerakhir->tahun
                    : 'Belum ada';
                $warga->jumlah_periode_tersedia = $jumlahPeriodeTersedia;

                return $warga;
            });

        return view('tagihan.generate-tahunan', compact(
            'wargas',
            'tahun',
            'tarifDefault'
        ));
    }

    public function storeGenerateTahunan(Request $request)
    {
        abort_unless(
            (auth()->user()?->role ?? null) === 'admin',
            403,
            'Hanya admin yang dapat membuat generate tagihan tahunan.'
        );

        $validated = $request->validate([
            'tahun' => ['required', 'integer', 'between:2000,2100'],
            'nominal' => ['required', 'integer', 'min:1', 'max:100000000'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'warga_ids' => ['required', 'array', 'min:1'],
            'warga_ids.*' => ['integer', 'distinct', 'exists:warga,id'],
        ]);

        $tahun = (int) $validated['tahun'];
        $nominal = (int) $validated['nominal'];
        $keterangan = trim((string) ($validated['keterangan'] ?? ''));

        if ($keterangan === '') {
            $keterangan = 'Tagihan iuran air tahunan';
        }

        $wargas = Warga::where('status', 'aktif')
            ->whereIn('id', $validated['warga_ids'])
            ->orderBy('nama_kepala_keluarga')
            ->get();

        if ($wargas->count() !== count(array_unique($validated['warga_ids']))) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['warga_ids' => 'Semua warga yang dipilih harus berstatus aktif.']);
        }

        $berhasilCount = 0;
        $dilewatiCount = 0;

        try {
            DB::transaction(function () use (
                $wargas,
                $tahun,
                $nominal,
                $keterangan,
                &$berhasilCount,
                &$dilewatiCount
            ) {
                foreach ($wargas as $warga) {
                    for ($bulan = 1; $bulan <= 12; $bulan++) {
                        $exists = Tagihan::where('warga_id', $warga->id)
                            ->where('bulan', $bulan)
                            ->where('tahun', $tahun)
                            ->exists();

                        if ($exists) {
                            $dilewatiCount++;
                            continue;
                        }

                        $jatuhTempo = Carbon::create($tahun, $bulan, 1)
                            ->endOfMonth()
                            ->toDateString();

                        Tagihan::create([
                            'warga_id' => $warga->id,
                            'bulan' => $bulan,
                            'tahun' => $tahun,
                            'nominal' => $nominal,
                            'jatuh_tempo' => $jatuhTempo,
                            'status' => 'belum_bayar',
                            'keterangan' => $keterangan,
                        ]);

                        $berhasilCount++;
                    }
                }
            });
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()->back()
                ->withInput()
                ->with('error', 'Generate tagihan tahunan gagal disimpan. Tidak ada data yang disimpan sebagian.');
        }

        $pesan = "Generate Tagihan Tahunan Berhasil!\n"
            ."Tahun: {$tahun}\n"
            ."Warga diproses: {$wargas->count()}\n"
            ."Tagihan berhasil dibuat: {$berhasilCount}\n"
            ."Tagihan dilewati karena sudah tersedia: {$dilewatiCount}";

        if ($berhasilCount === 0) {
            $pesan = "Tidak ada tagihan baru yang perlu dibuat.\n"
                ."Tahun: {$tahun}\n"
                ."Warga diproses: {$wargas->count()}\n"
                ."Tagihan dilewati karena sudah tersedia: {$dilewatiCount}";
        }

        return redirect()->route('tagihan.index', ['tahun' => $tahun])
            ->with('success', $pesan);
    }

    public function kirimPengingat($id, WhatsAppService $waService)
    {
        $this->denyPetugasWriteAccess();

        $tagihan = Tagihan::with('warga')->findOrFail($id);

        $hasil = $this->prosesKirimSatuTagihan($tagihan, $waService);

        if ($hasil['success']) {
            return redirect()->route('tagihan.index')
                ->with('success', "Notifikasi WA berhasil dikirim ke {$hasil['nama']} ({$hasil['hp']}).");
        }

        return redirect()->route('tagihan.index')
            ->with('error', "Gagal mengirim WA ke {$hasil['nama']}: {$hasil['message']}");
    }

    public function kirimPengingatMassal(Request $request, WhatsAppService $waService)
    {
        $this->denyPetugasWriteAccess();

        $request->validate([
            'tagihan_ids'   => 'required|array|min:1',
            'tagihan_ids.*' => 'integer|exists:tagihans,id',
        ]);

        $tagihans = Tagihan::with('warga')
            ->whereIn('id', $request->input('tagihan_ids'))
            ->get();

        $sukses = 0;
        $gagal = 0;

        foreach ($tagihans as $tagihan) {
            $hasil = $this->prosesKirimSatuTagihan($tagihan, $waService);

            if ($hasil['success']) {
                $sukses++;
            } else {
                $gagal++;
            }
        }

        $ringkasan = "Pengiriman WA selesai: {$sukses} berhasil, {$gagal} gagal.";

        if ($sukses > 0 && $gagal === 0) {
            return redirect()->route('tagihan.index')
                ->with('success', $ringkasan);
        }

        if ($sukses > 0 && $gagal > 0) {
            return redirect()->route('tagihan.index')
                ->with('warning', $ringkasan);
        }

        return redirect()->route('tagihan.index')
            ->with('error', $ringkasan);
    }

    private function prosesKirimSatuTagihan(
        Tagihan $tagihan,
        WhatsAppService $waService
    ): array {

        $warga = $tagihan->warga;

        $nama = $warga->nama_kepala_keluarga ?? 'Warga';
        $noHp = $warga->no_hp ?? '';

        $periode = trim(
            ($tagihan->bulan_label ?? $tagihan->bulan)
            . ' ' . $tagihan->tahun
        );

        $nominalFormatted = 'Rp ' . number_format(
            (float) $tagihan->nominal,
            0,
            ',',
            '.'
        );

        $jatuhTempo = $tagihan->jatuh_tempo
            ? Carbon::parse($tagihan->jatuh_tempo)->translatedFormat('d M Y')
            : '-';

        $statusLabel = str_replace(
            '_',
            ' ',
            strtoupper($tagihan->status)
        );

        $pesan = "Assalamu'alaikum Wr. Wb.\n"
            . "Yth. Bapak/Ibu *{$nama}*\n"
            . "Pengingat iuran air *SIPADA Desa Cibuntu*:\n\n"
            . "• Periode: *{$periode}*\n"
            . "• Nominal: *{$nominalFormatted}*\n"
            . "• Jatuh Tempo: *{$jatuhTempo}*\n"
            . "• Status: *{$statusLabel}*\n\n"
            . "Mohon segera melakukan pembayaran melalui sistem atau petugas desa. Terima kasih.";

        if (blank($noHp)) {

            NotifikasiWa::create([
                'tagihan_id'    => $tagihan->id,
                'warga_id'      => $warga->id ?? null,
                'nama_penerima' => $nama,
                'no_hp'         => '-',
                'periode'        => $periode,
                'pesan_singkat' => Str::limit(
                    preg_replace('/\s+/', ' ', $pesan),
                    55
                ),
                'pesan_lengkap' => $pesan,
                'status'         => 'gagal',
                'keterangan'    => 'Nomor HP warga belum tersedia.',
                'dikirim_pada'  => now(),
            ]);

            return [
                'success' => false,
                'nama'    => $nama,
                'hp'      => '-',
                'message' => 'Nomor HP warga belum tersedia.',
            ];
        }

        $res = $waService->sendMessage($noHp, $pesan);

        $isSuccess = (bool) ($res['success'] ?? false);

        $keterangan = $res['message']
            ?? ($isSuccess ? 'Pesan berhasil dikirim' : 'Gagal mengirim pesan');

        NotifikasiWa::create([
            'tagihan_id'    => $tagihan->id,
            'warga_id'      => $warga->id ?? null,
            'nama_penerima' => $nama,
            'no_hp'         => $waService->normalizePhone($noHp),
            'periode'        => $periode,
            'pesan_singkat' => Str::limit(
                preg_replace('/\s+/', ' ', $pesan),
                55
            ),
            'pesan_lengkap' => $pesan,
            'status'         => $isSuccess ? 'terkirim' : 'gagal',
            'keterangan'    => $keterangan,
            'dikirim_pada'  => now(),
        ]);

        return [
            'success' => $isSuccess,
            'nama'    => $nama,
            'hp'      => $noHp,
            'message' => $keterangan,
        ];
    }
}