<?php

namespace App\Http\Controllers;

use App\Models\NotifikasiWa;
use App\Models\Pembayaran;
use App\Models\Pengaturan;
use App\Models\Tagihan;
use App\Models\Warga;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    private function isPetugas(): bool
    {
        return (auth()->user()->role ?? null) === 'petugas';
    }

    private function isWarga(): bool
    {
        return (auth()->user()->role ?? null) === 'warga';
    }

    private function petugasRt(): ?string
    {
        if (! $this->isPetugas()) {
            return null;
        }

        $rt = trim((string) (auth()->user()->rt ?? ''));

        return $rt !== '' ? $rt : null;
    }

    private function tagihanTable(): string
    {
        return Schema::hasTable('tagihan') ? 'tagihan' : 'tagihans';
    }

    private function pembayaranTable(): string
    {
        return Schema::hasTable('pembayaran') ? 'pembayaran' : 'pembayarans';
    }

    private function applyRtScopeToWarga(Builder $query, ?string $rt): Builder
    {
        if ($this->isWarga()) {
            $wargaId = auth()->user()?->warga?->id;

            return $wargaId
                ? $query->whereKey($wargaId)
                : $query->whereRaw('1 = 0');
        }

        if ($this->isPetugas()) {
            if (! $rt) {
                return $query->whereRaw('1 = 0');
            }

            return $query->where('rt', $rt);
        }

        return $query;
    }

    private function applyRtScopeToTagihan(Builder $query, ?string $rt): Builder
    {
        if ($this->isWarga()) {
            $wargaId = auth()->user()?->warga?->id;

            return $wargaId
                ? $query->where('warga_id', $wargaId)
                : $query->whereRaw('1 = 0');
        }

        if ($this->isPetugas()) {
            if (! $rt) {
                return $query->whereRaw('1 = 0');
            }

            return $query->whereHas('warga', function ($q) use ($rt) {
                $q->where('rt', $rt);
            });
        }

        return $query;
    }

    private function applyRtScopeToPembayaran(Builder $query, ?string $rt): Builder
    {
        if ($this->isWarga()) {
            $wargaId = auth()->user()?->warga?->id;

            if (! $wargaId) {
                return $query->whereRaw('1 = 0');
            }

            return $query->whereHas('tagihan', function ($q) use ($wargaId) {
                $q->where('warga_id', $wargaId);
            });
        }

        if ($this->isPetugas()) {
            if (! $rt) {
                return $query->whereRaw('1 = 0');
            }

            return $query->whereHas('tagihan.warga', function ($q) use ($rt) {
                $q->where('rt', $rt);
            });
        }

        return $query;
    }

    public function index(Request $request)
    {
        $user = auth()->user();
        $role = $user->role ?? 'admin';
        $isPetugas = $role === 'petugas';
        $petugasRt = $this->petugasRt();

        $wargaQuery = $this->applyRtScopeToWarga(Warga::query(), $petugasRt);
        $tagihanQuery = $this->applyRtScopeToTagihan(Tagihan::query(), $petugasRt);
        $pembayaranQuery = $this->applyRtScopeToPembayaran(Pembayaran::query(), $petugasRt);

        $totalWarga = (clone $wargaQuery)->count();

        $totalTagihanCount = (clone $tagihanQuery)->count();
        $totalTagihanNominal = (clone $tagihanQuery)->sum('nominal');

        $sudahDibayarCount = (clone $tagihanQuery)->where('status', 'lunas')->count();
        $sudahDibayarNominal = (clone $tagihanQuery)->where('status', 'lunas')->sum('nominal');

        $belumDibayarQuery = (clone $tagihanQuery)->whereIn('status', ['belum_bayar', 'terlambat']);
        $belumDibayarCount = (clone $belumDibayarQuery)->count();
        $belumDibayarNominal = (clone $belumDibayarQuery)->sum('nominal');

        $persentaseBayar = $totalTagihanCount > 0
            ? round(($sudahDibayarCount / $totalTagihanCount) * 100, 1)
            : 0;
        $persentaseBelumBayar = $totalTagihanCount > 0
            ? round(100 - $persentaseBayar, 1)
            : 0;

        // Grafik 4 periode / minggu terakhir
        $grafikLabels = ['Minggu 1', 'Minggu 2', 'Minggu 3', 'Minggu 4'];
        $grafikSudah = [0, 0, 0, 0];
        $grafikBelum = [0, 0, 0, 0];

        $allTagihanForChart = (clone $tagihanQuery)->get(['nominal', 'status', 'created_at']);
        if ($allTagihanForChart->isNotEmpty()) {
            foreach ($allTagihanForChart as $item) {
                $day = optional($item->created_at)->day ?? 1;
                $slotIndex = min(3, max(0, intdiv($day - 1, 8)));

                if ($item->status === 'lunas') {
                    $grafikSudah[$slotIndex] += (float) $item->nominal;
                } else {
                    $grafikBelum[$slotIndex] += (float) $item->nominal;
                }
            }
        }

        // Pembayaran terbaru
        $pTable = $this->pembayaranTable();
        $orderCol = Schema::hasColumn($pTable, 'waktu_bayar') ? 'waktu_bayar' : 'created_at';

        $pembayaranTerbaru = (clone $pembayaranQuery)
            ->with(['tagihan.warga'])
            ->orderByDesc($orderCol)
            ->orderByDesc('id')
            ->take(5)
            ->get();

        // Notifikasi sistem / WA
        $notifikasiList = collect();
        if (Schema::hasTable('notifikasi_was')) {
            $notifQuery = NotifikasiWa::query();
            if ($isPetugas) {
                if (! $petugasRt) {
                    $notifQuery->whereRaw('1 = 0');
                } else {
                    $notifQuery->whereHas('warga', function ($q) use ($petugasRt) {
                        $q->where('rt', $petugasRt);
                    });
                }
            } elseif ($this->isWarga()) {
                $wargaId = $user->warga?->id;

                if (! $wargaId) {
                    $notifQuery->whereRaw('1 = 0');
                } else {
                    $notifQuery->where('warga_id', $wargaId);
                }
            }
            $notifikasiList = $notifQuery->latest('id')->take(3)->get();
        }

        // Tarif iuran air dari pengaturan jika tersedia
        $tarifIuran = 5000;
        if (class_exists(Pengaturan::class) && Schema::hasTable('pengaturans')) {
            $pengaturan = Pengaturan::current();
            if (! empty($pengaturan?->tarif_iuran_air)) {
                $tarifIuran = (int) $pengaturan->tarif_iuran_air;
            }
        }

        // Daftar tagihan untuk tabel Status Tagihan Warga pada dashboard Petugas RT
        $search = trim((string) $request->input('search', ''));
        $statusFilter = $request->input('status', 'Semua Status');
        $periodeFilter = $request->input('periode', 'Semua Periode');

        $statusTagihanQuery = (clone $tagihanQuery)->with('warga');

        if ($search !== '') {
            $statusTagihanQuery->whereHas('warga', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('nama_kepala_keluarga', 'like', "%{$search}%")
                        ->orWhere('nik', 'like', "%{$search}%");
                });
            });
        }

        if ($statusFilter && $statusFilter !== 'Semua Status') {
            if ($statusFilter === 'lunas') {
                $statusTagihanQuery->where('status', 'lunas');
            } elseif ($statusFilter === 'belum_bayar') {
                $statusTagihanQuery->whereIn('status', ['belum_bayar', 'terlambat']);
            } else {
                $statusTagihanQuery->where('status', $statusFilter);
            }
        }

        if ($periodeFilter && $periodeFilter !== 'Semua Periode') {
            $statusTagihanQuery->whereRaw("CONCAT(bulan, '-', tahun) = ?", [$periodeFilter]);
        }

        $tTable = $this->tagihanTable();
        $periodeList = (clone $tagihanQuery)
            ->select('bulan', 'tahun')
            ->distinct()
            ->orderByDesc('tahun')
            ->orderByDesc('bulan')
            ->get();

        $statusTagihanWarga = $statusTagihanQuery
            ->orderByDesc("{$tTable}.tahun")
            ->orderByDesc("{$tTable}.bulan")
            ->orderByDesc("{$tTable}.id")
            ->paginate(5)
            ->withQueryString();

        return view('dashboard', compact(
            'role',
            'isPetugas',
            'petugasRt',
            'totalWarga',
            'totalTagihanCount',
            'totalTagihanNominal',
            'sudahDibayarCount',
            'sudahDibayarNominal',
            'belumDibayarCount',
            'belumDibayarNominal',
            'persentaseBayar',
            'persentaseBelumBayar',
            'grafikLabels',
            'grafikSudah',
            'grafikBelum',
            'pembayaranTerbaru',
            'notifikasiList',
            'tarifIuran',
            'statusTagihanWarga',
            'periodeList',
            'search',
            'statusFilter',
            'periodeFilter'
        ));
    }
}
