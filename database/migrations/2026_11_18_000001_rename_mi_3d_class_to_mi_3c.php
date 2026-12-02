<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $kelasLama = DB::table('kelas')
            ->where('nama_kelas', 'MI 3D')
            ->get(['id', 'tahun_ajaran']);

        foreach ($kelasLama as $kelas) {
            $kelasBaruQuery = DB::table('kelas')
                ->where('nama_kelas', 'MI 3C');

            if ($kelas->tahun_ajaran === null) {
                $kelasBaruQuery->whereNull('tahun_ajaran');
            } else {
                $kelasBaruQuery->where('tahun_ajaran', $kelas->tahun_ajaran);
            }

            $kelasBaru = $kelasBaruQuery->first();
            if ($kelasBaru) {
                DB::table('siswa')
                    ->where('kelas_id', $kelas->id)
                    ->update(['kelas_id' => $kelasBaru->id]);
                DB::table('kelas')->where('id', $kelas->id)->delete();
            } else {
                DB::table('kelas')
                    ->where('id', $kelas->id)
                    ->update(['nama_kelas' => 'MI 3C']);
            }
        }
    }

    public function down(): void
    {
        // Class membership cannot be safely restored if old and new classes were merged.
    }
};
