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
            $table->foreignId('tabungan_id')
                ->nullable()
                ->after('tagihan_id')
                ->constrained('tabungan')
                ->nullOnDelete();
        });

        Schema::table('tagihan', function (Blueprint $table) {
            $table->foreignId('tabungan_id')
                ->nullable()
                ->after('kategori_id')
                ->constrained('tabungan')
                ->nullOnDelete();
        });

        Schema::table('setoran_tabungan', function (Blueprint $table) {
            $table->dropForeign(['tabungan_id']);
            $table->unsignedBigInteger('tabungan_id')->nullable()->change();
            $table->foreign('tabungan_id')
                ->references('id')
                ->on('tabungan')
                ->nullOnDelete();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE tabungan MODIFY status ENUM('aktif', 'selesai', 'nonaktif') NOT NULL DEFAULT 'aktif'");
        }

        DB::table('tabungan')
            ->where('status', 'selesai')
            ->update(['status' => 'nonaktif']);

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE tabungan MODIFY status ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif'");
        }

        $kelasWithLegacySavings = DB::table('transaksi')
            ->where('sumber', 'tabungan_field_trip')
            ->whereNull('tabungan_id')
            ->whereNotNull('kelas_id')
            ->distinct()
            ->pluck('kelas_id');

        foreach ($kelasWithLegacySavings as $kelasId) {
            $programs = DB::table('tabungan')
                ->where('kelas_id', $kelasId)
                ->orderBy('id')
                ->get();
            $program = $programs->firstWhere('nama_program', 'Tabungan Field Trip')
                ?? ($programs->count() === 1 ? $programs->first() : null);

            if (! $program) {
                $programId = DB::table('tabungan')->insertGetId([
                    'kelas_id' => $kelasId,
                    'nama_program' => 'Tabungan Field Trip',
                    'deskripsi' => null,
                    'target_total' => 0,
                    'target_per_siswa' => null,
                    'status' => 'aktif',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                $programId = $program->id;
            }

            DB::table('transaksi')
                ->where('kelas_id', $kelasId)
                ->where('sumber', 'tabungan_field_trip')
                ->whereNull('tabungan_id')
                ->update(['tabungan_id' => $programId]);
        }
    }

    public function down(): void
    {
        if (DB::table('setoran_tabungan')->whereNull('tabungan_id')->exists()) {
            throw new RuntimeException(
                'Cannot roll back dynamic savings while setoran records have no linked tabungan program.'
            );
        }

        Schema::table('setoran_tabungan', function (Blueprint $table) {
            $table->dropForeign(['tabungan_id']);
            $table->unsignedBigInteger('tabungan_id')->nullable(false)->change();
            $table->foreign('tabungan_id')
                ->references('id')
                ->on('tabungan')
                ->restrictOnDelete();
        });

        Schema::table('tagihan', function (Blueprint $table) {
            $table->dropForeign(['tabungan_id']);
            $table->dropColumn('tabungan_id');
        });

        Schema::table('transaksi', function (Blueprint $table) {
            $table->dropForeign(['tabungan_id']);
            $table->dropColumn('tabungan_id');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE tabungan MODIFY status ENUM('aktif', 'selesai', 'nonaktif') NOT NULL DEFAULT 'aktif'");
        }

        DB::table('tabungan')
            ->where('status', 'nonaktif')
            ->update(['status' => 'selesai']);

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE tabungan MODIFY status ENUM('aktif', 'selesai') NOT NULL DEFAULT 'aktif'");
        }
    }
};
