<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pembayaran', function (Blueprint $table) {

            $table->id();

            // Relasi Tagihan
            $table->foreignId('tagihan_id')
                ->constrained('tagihan')
                ->cascadeOnDelete();

            // Petugas yang menerima pembayaran (jika cash)
            $table->foreignId('petugas_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Metode pembayaran
            $table->enum('metode', [
                'cash',
                'qris'
            ]);

            // Nominal dibayar
            $table->integer('jumlah_bayar');

            // Bukti pembayaran
            $table->string('bukti_foto')->nullable();

            // Catatan
            $table->text('catatan')->nullable();

            // Status pembayaran
            $table->enum('status', [
                'pending',
                'berhasil',
                'gagal'
            ])->default('pending');

            // Waktu pembayaran
            $table->timestamp('waktu_bayar')->nullable();

            $table->timestamps();

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
    }
};