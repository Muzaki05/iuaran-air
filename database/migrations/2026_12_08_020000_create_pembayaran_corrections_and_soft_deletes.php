<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pembayaran_corrections')) {
            Schema::create('pembayaran_corrections', function (Blueprint $table) {
                $table->id();
                $table->foreignId('pembayaran_id')
                    ->constrained('pembayaran')
                    ->cascadeOnDelete();
                $table->foreignId('corrected_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();
                $table->json('original_snapshot');
                $table->string('status_before', 30);
                $table->string('status_after', 30);
                $table->text('reason');
                $table->text('correction_note')->nullable();
                $table->timestamp('corrected_at')->useCurrent();
                $table->timestamps();
            });
        }

        if (! Schema::hasColumn('pembayaran', 'deleted_at')) {
            Schema::table('pembayaran', function (Blueprint $table) {
                $table->softDeletes();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran_corrections');

        if (Schema::hasColumn('pembayaran', 'deleted_at')) {
            Schema::table('pembayaran', function (Blueprint $table) {
                $table->dropSoftDeletes();
            });
        }
    }
};
