<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Creates the three base accounts. Safe to run on every deploy:
 * existing accounts are left untouched (passwords are not reset).
 */
class AccountSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['name' => 'Administrator', 'email' => 'admin@desa.com', 'phone' => '081111111111', 'role' => 'admin'],
            ['name' => 'Petugas Lapangan', 'email' => 'petugas@desa.com', 'phone' => '082222222222', 'role' => 'petugas'],
            ['name' => 'Warga Demo', 'email' => 'warga@desa.com', 'phone' => '083333333333', 'role' => 'warga'],
        ];

        foreach ($accounts as $account) {
            User::firstOrCreate(
                ['email' => $account['email']],
                $account + ['status' => 'aktif', 'password' => Hash::make('password')]
            );
        }
    }
}
