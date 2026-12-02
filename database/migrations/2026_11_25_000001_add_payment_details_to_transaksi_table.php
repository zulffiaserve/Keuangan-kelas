<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaksi', function (Blueprint $table) {
            $table->enum('metode_pembayaran', ['cash', 'qris', 'transfer_bank'])->default('cash');
            $table->string('tujuan_bank')->nullable();
            $table->string('bukti_transfer')->nullable();
            $table->string('status')->default('valid')->change();
        });
    }

    public function down(): void
    {
        if (DB::table('transaksi')->whereIn('status', ['pending', 'ditolak'])->exists()) {
            throw new \RuntimeException('Selesaikan atau hapus transaksi pending/ditolak sebelum membatalkan migrasi pembayaran.');
        }

        Schema::table('transaksi', function (Blueprint $table) {
            $table->enum('status', ['valid', 'dibatalkan'])->default('valid')->change();
            $table->dropColumn(['metode_pembayaran', 'tujuan_bank', 'bukti_transfer']);
        });
    }
};
