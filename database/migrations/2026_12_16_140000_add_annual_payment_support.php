<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pembayaran', function (Blueprint $table) {
            if (! Schema::hasColumn('pembayaran', 'jenis_pembayaran')) {
                $table->string('jenis_pembayaran', 20)->nullable()->after('tagihan_id');
            }

            if (! Schema::hasColumn('pembayaran', 'tahun_pembayaran')) {
                $table->year('tahun_pembayaran')->nullable()->after('jenis_pembayaran');
            }
        });

        if (! Schema::hasTable('pembayaran_tagihan')) {
            Schema::create('pembayaran_tagihan', function (Blueprint $table) {
                $table->id();
                $table->foreignId('pembayaran_id')
                    ->constrained('pembayaran')
                    ->cascadeOnDelete();
                $table->foreignId('tagihan_id')
                    ->constrained('tagihan')
                    ->cascadeOnDelete();
                $table->integer('nominal_saat_bayar');
                $table->timestamps();

                $table->unique(['pembayaran_id', 'tagihan_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran_tagihan');

        Schema::table('pembayaran', function (Blueprint $table) {
            if (Schema::hasColumn('pembayaran', 'tahun_pembayaran')) {
                $table->dropColumn('tahun_pembayaran');
            }

            if (Schema::hasColumn('pembayaran', 'jenis_pembayaran')) {
                $table->dropColumn('jenis_pembayaran');
            }
        });
    }
};
