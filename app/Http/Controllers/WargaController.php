<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Warga;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class WargaController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Hak Akses
    |--------------------------------------------------------------------------
    */

    private function isPetugas(): bool
    {
        return (auth()->user()?->role ?? null) === 'petugas';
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
            abort(403, 'Petugas RT hanya memiliki akses melihat data warga di wilayah RT-nya.');
        }

        if ((auth()->user()?->role ?? null) === 'warga') {
            abort(403, 'Akun warga tidak dapat mengakses pengelolaan data warga.');
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Normalisasi Data
    |--------------------------------------------------------------------------
    */

    private function normalizeStatus(?string $status): string
    {
        $clean = strtolower(
            str_replace([' ', '-'], '_', trim((string) $status))
        );

        return in_array($clean, [
            'tidak_aktif',
            'nonaktif',
            'non_aktif',
            'inactive'
        ], true) ? 'tidak_aktif' : 'aktif';
    }

    private function buildWargaEmail(Warga $warga): string
    {
        if (
            ! empty($warga->email) &&
            filter_var($warga->email, FILTER_VALIDATE_EMAIL)
        ) {
            return strtolower(trim((string) $warga->email));
        }

        $slug = Str::slug(
            (string) ($warga->nama_kepala_keluarga ?: 'warga'),
            '.'
        );

        $slug = $slug !== '' ? $slug : 'warga';

        return $slug . '.' . $warga->id . '@warga.cibuntu.local';
    }

    private function generateUniquePassword(): string
    {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789!@#$%';

        $password = '';
        $maxIndex = strlen($chars) - 1;

        for ($i = 0; $i < 12; $i++) {
            $password .= $chars[random_int(0, $maxIndex)];
        }

        return $password;
    }

    private function createAccountForWarga(Warga $warga): ?array
    {
        $existingUser = $this->findWargaUser($warga);

        if ($existingUser) {
            return null;
        }

        $hasWargaUserId = Schema::hasColumn('warga', 'user_id');
        $hasWargaEmail = Schema::hasColumn('warga', 'email');
        $hasUsersWargaId = Schema::hasColumn('users', 'warga_id');
        $hasUsersRole = Schema::hasColumn('users', 'role');
        $hasUsersRt = Schema::hasColumn('users', 'rt');
        $hasUsersNik = Schema::hasColumn('users', 'nik');
        $hasUsersNoHp = Schema::hasColumn('users', 'no_hp');

        $email = $this->buildWargaEmail($warga);

        if (User::where('email', $email)->exists()) {
            $email = 'warga.' . $warga->id . '.' .
                Str::lower(Str::random(5)) .
                '@warga.cibuntu.local';
        }

        $plainPassword = $this->generateUniquePassword();

        $payload = [
            'name' => $warga->nama_kepala_keluarga,
            'email' => $email,
            'password' => Hash::make($plainPassword),
        ];

        if ($hasUsersRole) {
            $payload['role'] = 'warga';
        }

        if ($hasUsersRt) {
            $payload['rt'] = $warga->rt;
        }

        if ($hasUsersNik) {
            $payload['nik'] = $warga->nik;
        }

        if ($hasUsersNoHp) {
            $payload['no_hp'] = $warga->no_hp;
        }

        if ($hasUsersWargaId) {
            $payload['warga_id'] = $warga->id;
        }

        $user = User::create($payload);

        if ($hasWargaUserId) {
            $warga->user_id = $user->id;
        }

        if ($hasWargaEmail && empty($warga->email)) {
            $warga->email = $email;
        }

        if ($hasWargaUserId || ($hasWargaEmail && empty($warga->getOriginal('email')))) {
            $warga->save();
        }

        return [
            'warga_id' => $warga->id,
            'nama' => $warga->nama_kepala_keluarga,
            'nik' => $warga->nik,
            'rt' => $warga->rt,
            'email' => $email,
            'password_awal' => $plainPassword,
            'status' => 'Berhasil',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Pengecekan Akun Warga
    |--------------------------------------------------------------------------
    */

    private function findWargaUser(Warga $warga): ?User
    {
        $hasWargaUserId = Schema::hasColumn('warga', 'user_id');
        $hasUsersWargaId = Schema::hasColumn('users', 'warga_id');
        $hasUsersNik = Schema::hasColumn('users', 'nik');

        if ($hasWargaUserId && ! empty($warga->user_id)) {
            $user = User::find($warga->user_id);

            if ($user) {
                return $user;
            }
        }

        if ($hasUsersWargaId) {
            $user = User::where('warga_id', $warga->id)->first();

            if ($user) {
                return $user;
            }
        }

        if ($hasUsersNik && ! empty($warga->nik)) {
            $user = User::where('nik', $warga->nik)->first();

            if ($user) {
                return $user;
            }
        }

        if (! empty($warga->email)) {
            $user = User::where('email', $warga->email)->first();

            if ($user) {
                return $user;
            }
        }

        $email = $this->buildWargaEmail($warga);

        return User::where('email', $email)->first();
    }

    private function attachAccountStatus($wargaCollection): void
    {
        foreach ($wargaCollection as $item) {
            $user = $this->findWargaUser($item);

            $item->punya_akun = (bool) $user;

            $item->akun_email = $user->email
                ?? ($item->email ?: $this->buildWargaEmail($item));
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Data Warga
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        abort_if(
            (auth()->user()?->role ?? null) === 'warga',
            403,
            'Akun warga tidak dapat mengakses data seluruh warga.'
        );

        $search = $request->input('search');
        $status = $request->input('status');
        $rtFilter = $request->input('rt');

        $petugasRt = $this->petugasRt();

        $baseQuery = Warga::query()
            ->when($this->isPetugas(), function ($query) use ($petugasRt) {
                if (! $petugasRt) {
                    $query->whereRaw('1 = 0');
                    return;
                }

                $query->where('rt', $petugasRt);
            });

        $totalWarga = (clone $baseQuery)->count();

        $totalRt = (clone $baseQuery)
            ->whereNotNull('rt')
            ->where('rt', '!=', '')
            ->distinct()
            ->count('rt');

        $wargaAktif = (clone $baseQuery)
            ->whereRaw("LOWER(TRIM(COALESCE(status, ''))) = 'aktif'")
            ->count();

        $wargaNonaktif = (clone $baseQuery)
            ->whereRaw("LOWER(TRIM(COALESCE(status, ''))) != 'aktif'")
            ->count();

        $wargaAktifPct = $totalWarga > 0
            ? round(($wargaAktif / $totalWarga) * 100, 1)
            : 0;

        $wargaNonaktifPct = $totalWarga > 0
            ? round(($wargaNonaktif / $totalWarga) * 100, 1)
            : 0;

        $rtList = (clone $baseQuery)
            ->whereNotNull('rt')
            ->where('rt', '!=', '')
            ->distinct()
            ->orderBy('rt')
            ->pluck('rt');

        $warga = (clone $baseQuery)
            ->when($status, function ($query, $status) {
                $query->where(
                    'status',
                    $this->normalizeStatus($status)
                );
            })
            ->when(
                ! $this->isPetugas() && $rtFilter,
                function ($query) use ($rtFilter) {
                    $query->where('rt', $rtFilter);
                }
            )
            ->when($search, function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where(
                        'nama_kepala_keluarga',
                        'like',
                        "%{$search}%"
                    )
                    ->orWhere('nik', 'like', "%{$search}%")
                    ->orWhere('alamat', 'like', "%{$search}%");
                });
            })
            ->paginate(5)
            ->withQueryString();

        $this->attachAccountStatus($warga->getCollection());

        $semuaWargaAkun = collect();

        if (! $this->isPetugas()) {
            $semuaWargaAkun = Warga::query()
                ->orderBy('nama_kepala_keluarga')
                ->get();

            $this->attachAccountStatus($semuaWargaAkun);
        }

        return view('warga.index', compact(
            'warga',
            'petugasRt',
            'totalWarga',
            'totalRt',
            'wargaAktif',
            'wargaNonaktif',
            'wargaAktifPct',
            'wargaNonaktifPct',
            'rtList',
            'semuaWargaAkun'
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | Generate Akun Warga Massal
    |--------------------------------------------------------------------------
    */

    public function generateAkun(Request $request)
    {
        $this->denyPetugasWriteAccess();

        $validated = $request->validate([
            'warga_ids' => ['required', 'array', 'min:1'],
            'warga_ids.*' => ['required', 'integer', 'exists:warga,id'],
        ]);

        $wargas = Warga::whereIn('id', $validated['warga_ids'])
            ->orderBy('nama_kepala_keluarga')
            ->get();

        $credentials = [];
        $dilewati = 0;

        DB::transaction(function () use (
            $wargas,
            &$credentials,
            &$dilewati
        ) {
            foreach ($wargas as $warga) {
                $created = $this->createAccountForWarga($warga);

                if (! $created) {
                    $dilewati++;
                    continue;
                }

                $credentials[] = $created;
            }
        });

        return response()->json([
            'success' => true,
            'message' => count($credentials) .
                ' akun berhasil dibuat. ' .
                $dilewati . ' warga dilewati karena sudah memiliki akun.',
            'credentials' => $credentials,
            'jumlah_berhasil' => count($credentials),
            'jumlah_dilewati' => $dilewati,
        ]);
    }

    public function updatePassword(Request $request, $id)
    {
        $this->denyPetugasWriteAccess();

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $warga = Warga::findOrFail($id);
        $user = $this->findWargaUser($warga);

        abort_if(! $user, 404, 'Akun warga belum dibuat.');

        $user->password = Hash::make($validated['password']);
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Password akun berhasil diperbarui.',
            'email' => $user->email,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Export Kredensial ke Excel
    |--------------------------------------------------------------------------
    */

    public function exportKredensial(Request $request)
    {
        $this->denyPetugasWriteAccess();

        $rawItems = $request->input('credentials', []);

        if (is_string($rawItems)) {
            $decoded = json_decode($rawItems, true);
            $rawItems = is_array($decoded) ? $decoded : [];
        }

        if (empty($rawItems) || ! is_array($rawItems)) {
            return redirect()->route('warga.index')
                ->with('warning', 'Tidak ada data kredensial untuk di-export.');
        }

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->setTitle('Akun Warga');

        $sheet->fromArray([
            [
                'No',
                'Nama Kepala Keluarga',
                'NIK',
                'RT',
                'Email / Username',
                'Password Awal',
                'Status',
            ]
        ], null, 'A1');

        $rowNumber = 2;

        foreach ($rawItems as $index => $row) {
            $sheet->fromArray([
                $index + 1,
                $row['nama'] ?? '-',
                $row['nik'] ?? '-',
                $row['rt'] ?? '-',
                $row['email'] ?? '-',
                $row['password_awal'] ?? '-',
                $row['status'] ?? 'Berhasil',
            ], null, 'A' . $rowNumber);

            $rowNumber++;
        }

        $sheet->getStyle('A1:G1')->getFont()->setBold(true);
        $sheet->getStyle('A1:G1')->getAlignment()
            ->setHorizontal('center');

        foreach (range('A', 'G') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        $filename = 'kredensial-akun-warga-' .
            date('Y-m-d-His') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $filename, [
            'Content-Type' =>
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Download Template Excel
    |--------------------------------------------------------------------------
    */

    public function downloadTemplate()
    {
        $this->denyPetugasWriteAccess();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->setTitle('Data Warga');

        $sheet->fromArray([
            [
                'NIK',
                'Nama Kepala Keluarga',
                'Alamat',
                'RT',
                'RW',
                'No HP',
                'Status',
            ],
            [
                '3201010101010001',
                'Ahmad Santoso',
                'Desa Cibuntu',
                '01',
                '02',
                '081234567890',
                'aktif',
            ],
        ], null, 'A1');

        $sheet->getStyle('A1:G1')->getFont()->setBold(true);

        foreach (range('A', 'G') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        $filename = 'template-data-warga.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $filename, [
            'Content-Type' =>
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Detail Warga
    |--------------------------------------------------------------------------
    */

    public function show($id)
    {
        abort_if(
            (auth()->user()?->role ?? null) === 'warga',
            403,
            'Akun warga tidak dapat mengakses data warga lain.'
        );

        $warga = Warga::findOrFail($id);

        if ($this->isPetugas()) {
            $petugasRt = $this->petugasRt();

            if (! $petugasRt || trim((string) $warga->rt) !== $petugasRt) {
                abort(403, 'Data warga ini berada di luar wilayah RT Anda.');
            }
        }

        return view('warga.show', compact('warga'));
    }

    /*
    |--------------------------------------------------------------------------
    | Tambah Warga
    |--------------------------------------------------------------------------
    */

    public function create()
    {
        $this->denyPetugasWriteAccess();

        return view('warga.create');
    }

    public function store(Request $request)
    {
        $this->denyPetugasWriteAccess();

        $validated = $request->validate([
            'nik' => 'required|unique:warga,nik',
            'nama_kepala_keluarga' => 'required|string|max:255',
            'alamat' => 'required|string',
            'rt' => 'required|string',
            'rw' => 'required|string',
            'no_hp' => 'required|string',
            'status' => 'required|string',
        ]);

        $validated['status'] = $this->normalizeStatus(
            $validated['status']
        );

        Warga::create($validated);

        return redirect()->route('warga.index')
            ->with('success', 'Data warga berhasil ditambahkan.');
    }

    /*
    |--------------------------------------------------------------------------
    | Edit Warga
    |--------------------------------------------------------------------------
    */

    public function edit($id)
    {
        $this->denyPetugasWriteAccess();

        $warga = Warga::findOrFail($id);

        return view('warga.edit', compact('warga'));
    }

    public function update(Request $request, $id)
    {
        $this->denyPetugasWriteAccess();

        $warga = Warga::findOrFail($id);

        $validated = $request->validate([
            'nik' => 'required|unique:warga,nik,' . $id,
            'nama_kepala_keluarga' => 'required|string|max:255',
            'alamat' => 'required|string',
            'rt' => 'required|string',
            'rw' => 'required|string',
            'no_hp' => 'required|string',
            'status' => 'required|string',
        ]);

        $validated['status'] = $this->normalizeStatus(
            $validated['status']
        );

        $warga->update($validated);

        return redirect()->route('warga.index')
            ->with('success', 'Data warga berhasil diperbarui.');
    }

    /*
    |--------------------------------------------------------------------------
    | Hapus Warga
    |--------------------------------------------------------------------------
    */

    public function destroy($id)
    {
        $this->denyPetugasWriteAccess();

        $warga = Warga::findOrFail($id);
        $warga->delete();

        return redirect()->route('warga.index')
            ->with('success', 'Data warga berhasil dihapus.');
    }

    /*
    |--------------------------------------------------------------------------
    | Import Data Warga dari Excel
    |--------------------------------------------------------------------------
    */

    public function import(Request $request)
    {
        $this->denyPetugasWriteAccess();

        $request->validate([
            'file_excel' => [
                'required',
                'file',
                'mimes:xlsx,xls',
                'max:5120',
            ],
        ]);

        $file = $request->file('file_excel');

        try {
            $spreadsheet = IOFactory::load($file->getRealPath());
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray(null, true, true, false);

            if (count($rows) <= 1) {
                return redirect()->route('warga.index')
                    ->with('warning', 'File Excel tidak memiliki data warga.');
            }

            $berhasil = 0;
            $dilewati = 0;

            DB::transaction(function () use ($rows, &$berhasil, &$dilewati) {
                foreach ($rows as $index => $row) {

                    // Baris pertama merupakan judul kolom.
                    if ($index === 0) {
                        continue;
                    }

                    $nik = trim((string) ($row[0] ?? ''));
                    $nama = trim((string) ($row[1] ?? ''));

                    if ($nik === '' && $nama === '') {
                        continue;
                    }

                    if ($nik === '' || $nama === '') {
                        $dilewati++;
                        continue;
                    }

                    $warga = Warga::updateOrCreate(
                        ['nik' => $nik],
                        [
                            'nama_kepala_keluarga' => $nama,
                            'alamat' => trim((string) ($row[2] ?? '')) ?: 'Desa Cibuntu',
                            'rt' => trim((string) ($row[3] ?? '')) ?: '01',
                            'rw' => trim((string) ($row[4] ?? '')) ?: '01',
                            'no_hp' => trim((string) ($row[5] ?? '')),
                            'status' => $this->normalizeStatus(
                                (string) ($row[6] ?? 'aktif')
                            ),
                        ]
                    );

                    $berhasil++;
                }
            });

            $spreadsheet->disconnectWorksheets();

            return redirect()->route('warga.index')
                ->with(
                    'success',
                    "Import Excel selesai. {$berhasil} data warga diproses, {$dilewati} baris tidak valid dilewati."
                );

        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('warga.index')
                ->with(
                    'error',
                    'Gagal membaca file Excel. Pastikan format sesuai template.'
                );
        }
    }
}