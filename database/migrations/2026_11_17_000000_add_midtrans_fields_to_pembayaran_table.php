<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pembayaran', function (Blueprint $table) {
            $table->string('midtrans_order_id')->nullable()->unique();
            $table->string('midtrans_transaction_id')->nullable();
        });

        Schema::table('tagihan', function (Blueprint $table) {
            $table->enum('status', ['belum_bayar', 'lunas', 'terlambat'])
                ->default('belum_bayar')
                ->change();
        });
    }

    public function down(): void
    {
        Schema::table('pembayaran', function (Blueprint $table) {
            $table->dropUnique(['midtrans_order_id']);
            $table->dropColumn(['midtrans_order_id', 'midtrans_transaction_id']);
        });

        Schema::table('tagihan', function (Blueprint $table) {
            $table->enum('status', ['belum_bayar', 'lunas'])
                ->default('belum_bayar')
                ->change();
        });
    }
};
