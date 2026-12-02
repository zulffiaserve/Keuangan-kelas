<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaksi', function (Blueprint $table) {
            $table->id();

            $table->string('kode_transaksi')->unique();

            $table->foreignId('siswa_id')
                ->nullable()
                ->constrained('siswa')
                ->nullOnDelete();

            $table->foreignId('kategori_id')
                ->constrained('kategori')
                ->restrictOnDelete();

            $table->foreignId('tagihan_id')
                ->nullable()
                ->constrained('tagihan')
                ->nullOnDelete();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->enum('jenis', ['pemasukan', 'pengeluaran']);

            $table->enum('sumber', [
                'kas_harian',
                'tabungan_field_trip'
            ])->default('kas_harian');

            $table->decimal('nominal', 15, 2);

            $table->dateTime('tanggal_transaksi');

            $table->enum('metode', [
                'tunai',
                'transfer',
                'qris'
            ])->default('tunai');

            $table->enum('status', [
                'valid',
                'dibatalkan'
            ])->default('valid');

            $table->text('keterangan')->nullable();
            $table->string('bukti')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaksi');
    }
};