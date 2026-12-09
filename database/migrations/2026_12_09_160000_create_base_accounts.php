<?php

use Database\Seeders\AccountSeeder;
use Illuminate\Database\Migrations\Migration;

// Creates admin/petugas/warga accounts. Runs with `php artisan migrate`,
// which the deploy start script already executes. Idempotent.
return new class extends Migration
{
    public function up(): void
    {
        (new AccountSeeder())->run();
    }

    public function down(): void
    {
        //
    }
};
