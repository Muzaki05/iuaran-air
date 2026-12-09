<?php

namespace App\Http\Controllers;

use App\Models\Pengaturan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PengaturanController extends Controller
{
    public function index()
    {
        $pengaturan = Pengaturan::current();
        $hasRoleColumn = Schema::hasColumn('users', 'role');
        $hasRtColumn = Schema::hasColumn('users', 'rt');

        $usersQuery = User::query()->orderBy('name');

        if ($hasRoleColumn) {
            $usersQuery->whereIn('role', ['admin', 'petugas']);
        }

        $users = $usersQuery->get();

        $roleCounts = [
            'admin'   => $hasRoleColumn ? User::where('role', 'admin')->count() : $users->count(),
            'petugas' => $hasRoleColumn ? User::where('role', 'petugas')->count() : 0,
        ];

        return view('pengaturan.index', compact(
            'pengaturan',
            'users',
            'roleCounts',
            'hasRoleColumn',
            'hasRtColumn'
        ));
    }

    public function updateDesa(Request $request)
    {
        $validated = $request->validate([
            'nama_desa'           => 'required|string|max:120',
            'kecamatan'           => 'required|string|max:120',
            'kabupaten'           => 'required|string|max:120',
            'nama_pengelola'      => 'required|string|max:120',
            'kontak_pengelola'    => 'nullable|string|max:30',
            'tarif_iuran_air'     => 'nullable|integer|min:0',
            'tanggal_jatuh_tempo' => 'nullable|integer|min:1|max:31',
        ]);

        $pengaturan = Pengaturan::current();
        $pengaturan->update([
            'nama_desa'           => $validated['nama_desa'],
            'kecamatan'           => $validated['kecamatan'],
            'kabupaten'           => $validated['kabupaten'],
            'nama_pengelola'      => $validated['nama_pengelola'],
            'kontak_pengelola'    => $validated['kontak_pengelola'] ?? $pengaturan->kontak_pengelola,
            'tarif_iuran_air'     => $validated['tarif_iuran_air'] ?? $pengaturan->tarif_iuran_air,
            'tanggal_jatuh_tempo' => $validated['tanggal_jatuh_tempo'] ?? $pengaturan->tanggal_jatuh_tempo,
        ]);

        return redirect()->route('pengaturan.index')
            ->with('success', 'Informasi desa & pengelola berhasil disimpan.');
    }

    public function storePengguna(Request $request)
    {
        $hasRoleColumn = Schema::hasColumn('users', 'role');
        $hasRtColumn = Schema::hasColumn('users', 'rt');

        $rules = [
            'name'     => 'required|string|max:120',
            'email'    => 'required|email|max:150|unique:users,email',
            'password' => 'required|string|min:6|confirmed',
        ];

        if ($hasRoleColumn) {
            $rules['role'] = 'required|in:admin,petugas';
        }

        if ($hasRtColumn) {
            $rules['rt'] = 'nullable|string|max:10';
        }

        $validated = $request->validate($rules);

        $data = [
            'name'     => $validated['name'],
            'email'    => $validated['email'],
            'password' => Hash::make($validated['password']),
        ];

        if ($hasRoleColumn) {
            $data['role'] = $validated['role'];
        }

        if ($hasRtColumn) {
            $data['rt'] = (($validated['role'] ?? null) === 'petugas')
                ? (isset($validated['rt']) ? trim($validated['rt']) : null)
                : null;
        }

        User::create($data);

        return redirect()->route('pengaturan.index')
            ->with('success', 'Pengguna baru berhasil ditambahkan.');
    }

    public function updateHakAkses(Request $request)
    {
        $hasRoleColumn = Schema::hasColumn('users', 'role');
        $hasRtColumn = Schema::hasColumn('users', 'rt');

        $rules = [
            'user_id' => [
                'required',
                'integer',
                $hasRoleColumn
                    ? Rule::exists('users', 'id')->whereIn('role', ['admin', 'petugas'])
                    : 'exists:users,id',
            ],
            'role' => 'required|in:admin,petugas',
        ];

        if ($hasRtColumn) {
            $rules['rt'] = 'nullable|string|max:10';
        }

        $validated = $request->validate($rules);

        $user = User::findOrFail($validated['user_id']);
        $updateData = [];

        if ($hasRoleColumn) {
            $updateData['role'] = $validated['role'];
        }

        if ($hasRtColumn) {
            $updateData['rt'] = ($validated['role'] === 'petugas')
                ? (array_key_exists('rt', $validated) && $validated['rt'] !== null ? trim($validated['rt']) : $user->rt)
                : null;
        }

        if (!empty($updateData)) {
            $user->update($updateData);
        }

        return redirect()->route('pengaturan.index')
            ->with('success', "Hak akses untuk {$user->name} diperbarui menjadi " . ucfirst($validated['role']) . '.');
    }

    public function backupDatabase()
    {
        try {
            $timestamp = now()->format('Y-m-d_H-i-s');
            $fileName = "backup_sipada_{$timestamp}.json";

            $tables = ['pengaturans', 'users', 'warga', 'tagihans', 'pembayarans', 'notifikasi_was'];
            $snapshot = [
                'exported_at' => now()->toDateTimeString(),
                'app'         => 'SIPADA - Desa Cibuntu',
                'tables'      => [],
            ];

            foreach ($tables as $table) {
                if (Schema::hasTable($table)) {
                    $snapshot['tables'][$table] = DB::table($table)->get();
                }
            }

            Storage::disk('local')->put('backups/' . $fileName, json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            $pengaturan = Pengaturan::current();
            $pengaturan->update([
                'last_backup_at'   => now(),
                'last_backup_file' => $fileName,
            ]);

            $fullPath = Storage::disk('local')->path('backups/' . $fileName);
            if (file_exists($fullPath)) {
                return response()->download($fullPath, $fileName);
            }

            return redirect()->route('pengaturan.index')
                ->with('success', "Backup database berhasil dibuat ({$fileName}).");
        } catch (\Throwable $e) {
            return redirect()->route('pengaturan.index')
                ->with('error', 'Gagal membuat backup database: ' . $e->getMessage());
        }
    }

    public function clearCache()
    {
        try {
            Artisan::call('cache:clear');
            Artisan::call('view:clear');
            Artisan::call('config:clear');

            return redirect()->route('pengaturan.index')
                ->with('success', 'Cache aplikasi, view, dan konfigurasi berhasil dibersihkan.');
        } catch (\Throwable $e) {
            return redirect()->route('pengaturan.index')
                ->with('error', 'Gagal membersihkan cache: ' . $e->getMessage());
        }
    }
}