<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifikasi_was', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tagihan_id')->nullable()->index();
            $table->unsignedBigInteger('warga_id')->nullable()->index();
            $table->string('nama_penerima');
            $table->string('no_hp', 25);
            $table->string('periode', 50);
            $table->string('pesan_singkat');
            $table->text('pesan_lengkap')->nullable();
            $table->string('status', 20)->default('gagal'); // terkirim | gagal
            $table->text('keterangan')->nullable();
            $table->timestamp('dikirim_pada')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifikasi_was');
    }
};