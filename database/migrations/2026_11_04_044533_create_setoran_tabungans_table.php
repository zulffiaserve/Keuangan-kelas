<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('setoran_tabungan', function (Blueprint $table) {
            $table->id();

            $table->foreignId('tabungan_id')
                ->constrained('tabungan')
                ->restrictOnDelete();

            $table->foreignId('siswa_id')
                ->constrained('siswa')
                ->restrictOnDelete();

            $table->foreignId('transaksi_id')
                ->unique()
                ->constrained('transaksi')
                ->restrictOnDelete();

            $table->decimal('nominal', 15, 2);
            $table->date('tanggal_setoran');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('setoran_tabungan');
    }
};