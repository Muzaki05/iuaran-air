<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Admin
        User::create([
            'name' => 'Administrator',
            'email' => 'admin@desa.com',
            'phone' => '081111111111',
            'role' => 'admin',
            'status' => 'aktif',
            'password' => Hash::make('password'),
        ]);

        // Petugas
        User::create([
            'name' => 'Petugas Lapangan',
            'email' => 'petugas@desa.com',
            'phone' => '082222222222',
            'role' => 'petugas',
            'status' => 'aktif',
            'password' => Hash::make('password'),
        ]);

        // Warga
        User::create([
            'name' => 'Warga Demo',
            'email' => 'warga@desa.com',
            'phone' => '083333333333',
            'role' => 'warga',
            'status' => 'aktif',
            'password' => Hash::make('password'),
        ]);
    }
}