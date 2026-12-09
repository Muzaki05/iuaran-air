<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('pengeluaran_kas');
    }

    public function down(): void
    {
        // Pengeluaran kas sudah tidak digunakan.
    }
};
