<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['Iuran Kas Kelas', 'Tabungan Field Trip'] as $name) {
            $category = DB::table('kategori')
                ->where('nama_kategori', $name)
                ->first();

            if ($category) {
                DB::table('kategori')
                    ->where('id', $category->id)
                    ->update([
                        'is_active' => true,
                        'updated_at' => now(),
                    ]);

                continue;
            }

            DB::table('kategori')->insert([
                'nama_kategori' => $name,
                'jenis' => 'pemasukan',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Keep category rows because transactions or invoices may already reference them.
    }
};
