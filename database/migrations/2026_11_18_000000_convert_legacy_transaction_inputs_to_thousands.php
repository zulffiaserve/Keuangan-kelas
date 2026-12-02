<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('transaksi')
            ->where('nominal', '<', 1000)
            ->update(['nominal' => DB::raw('nominal * 1000')]);
    }

    public function down(): void
    {
        // Converted amounts cannot be identified safely after newer transactions are added.
    }
};
