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
        Schema::create('aktivitas_log', function (Blueprint $table) {

            $table->id();

            // User yang melakukan aktivitas
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Nama aktivitas
            $table->string('aktivitas');

            // Detail aktivitas
            $table->text('deskripsi')->nullable();

            // IP Address
            $table->string('ip_address', 45)->nullable();

            // Browser / Device
            $table->text('user_agent')->nullable();

            // Waktu aktivitas
            $table->timestamp('waktu_aktivitas')->useCurrent();

            $table->timestamps();

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('aktivitas_log');
    }
};