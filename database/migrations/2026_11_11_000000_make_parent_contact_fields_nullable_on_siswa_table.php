<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('siswa', function (Blueprint $table) {
            $table->string('nama_wali')->nullable()->change();
            $table->string('no_hp_wali')->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('siswa')
            ->whereNull('nama_wali')
            ->update(['nama_wali' => 'Belum diisi']);

        DB::table('siswa')
            ->whereNull('no_hp_wali')
            ->update(['no_hp_wali' => 'Belum diisi']);

        Schema::table('siswa', function (Blueprint $table) {
            $table->string('nama_wali')->nullable(false)->change();
            $table->string('no_hp_wali')->nullable(false)->change();
        });
    }
};
