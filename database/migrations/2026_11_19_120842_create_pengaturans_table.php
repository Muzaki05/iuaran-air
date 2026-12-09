<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaturans', function (Blueprint $table) {
            $table->id();
            $table->string('nama_desa')->default('Desa Cibuntu');
            $table->string('kecamatan')->default('Wanayasa');
            $table->string('kabupaten')->default('Purwakarta');
            $table->string('nama_pengelola')->default('Bendahara Desa');
            $table->string('kontak_pengelola', 30)->nullable();
            $table->integer('tarif_iuran_air')->default(50000);
            $table->integer('tanggal_jatuh_tempo')->default(10);
            $table->timestamp('last_backup_at')->nullable();
            $table->string('last_backup_file')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturans');
    }
};