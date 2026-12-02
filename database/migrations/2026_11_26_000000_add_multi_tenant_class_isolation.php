<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

return new class extends Migration
{
    private array $tenantTables = [
        'users',
        'kategori',
        'tabungan',
        'tagihan',
        'transaksi',
        'setoran_tabungan',
        'student_invitations',
    ];

    public function up(): void
    {
        $hasLegacyData = DB::table('users')->exists()
            || DB::table('siswa')->exists()
            || DB::table('transaksi')->exists()
            || DB::table('tabungan')->exists()
            || DB::table('tagihan')->exists()
            || DB::table('setoran_tabungan')->exists();

        if ($hasLegacyData && DB::table('kelas')->where('id', 1)->doesntExist()) {
            DB::table('kelas')->insert([
                'id' => 1,
                'nama_kelas' => 'MI 3C',
                'tahun_ajaran' => now()->format('Y').'/'.now()->addYear()->format('Y'),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Schema::table('kelas', function (Blueprint $table) {
            $table->string('kode_kelas', 24)->nullable()->unique();
            $table->string('qris_path')->nullable();
            $table->json('rekening_tujuan')->nullable();
        });

        foreach (DB::table('kelas')->whereNull('kode_kelas')->get(['id']) as $kelas) {
            do {
                $kode = 'KLS-'.Str::upper(Str::random(10));
            } while (DB::table('kelas')->where('kode_kelas', $kode)->exists());

            DB::table('kelas')->where('id', $kelas->id)->update(['kode_kelas' => $kode]);
        }

        foreach ($this->tenantTables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->foreignId('kelas_id')->nullable()->constrained('kelas')->restrictOnDelete();
            });
        }

        $legacyClassExists = DB::table('kelas')->where('id', 1)->exists();
        $legacyClassId = $legacyClassExists ? 1 : null;

        if ($legacyClassId) {
            DB::table('siswa')->where('kelas_id', '<>', 1)->update(['kelas_id' => 1]);
            DB::table('users')->update(['kelas_id' => 1]);
        }
        DB::table('users')->where('role', 'admin')->update(['role' => 'bendahara']);
        if ($legacyClassId) {
            foreach (['kategori', 'tabungan', 'tagihan', 'transaksi', 'setoran_tabungan'] as $tableName) {
                DB::table($tableName)->whereNull('kelas_id')->update(['kelas_id' => 1]);
            }
        }
        DB::table('student_invitations')->update([
            'kelas_id' => DB::raw('(SELECT kelas_id FROM siswa WHERE siswa.id = student_invitations.siswa_id)'),
        ]);
        if ($legacyClassId) {
            DB::table('student_invitations')->whereNull('kelas_id')->update(['kelas_id' => 1]);
        }

        $paymentSettings = DB::table('pengaturan_pembayaran')->where('id', 1)->first();
        if ($legacyClassId) {
            $bankAccounts = json_decode(($paymentSettings->bank_accounts ?? null) ?: '[]', true);
            $bankAccounts = is_array($bankAccounts) ? $bankAccounts : [];
            if ($bankAccounts === []) {
                foreach ([
                    'BCA' => ['number' => env('PAYMENT_BCA_NUMBER'), 'holder' => env('PAYMENT_BCA_HOLDER')],
                    'Mandiri' => ['number' => env('PAYMENT_MANDIRI_NUMBER'), 'holder' => env('PAYMENT_MANDIRI_HOLDER')],
                ] as $name => $account) {
                    if ($account['number'] || $account['holder']) {
                        $bankAccounts[] = ['name' => $name] + $account;
                    }
                }
            }

            $qrisPath = $paymentSettings->qris_image_path ?? null;
            $legacyQrisFile = public_path(env('PAYMENT_QRIS_IMAGE', 'images/qris.png'));
            if (! $qrisPath && is_file($legacyQrisFile)) {
                $qrisPath = 'qris/1/legacy-qris.'.pathinfo($legacyQrisFile, PATHINFO_EXTENSION);
                $contents = file_get_contents($legacyQrisFile);
                if ($contents === false || ! Storage::disk('public')->put($qrisPath, $contents)) {
                    throw new RuntimeException('File QRIS lama tidak dapat dipindahkan ke penyimpanan kelas.');
                }
            }

            DB::table('kelas')->where('id', 1)->update([
                'qris_path' => $qrisPath,
                'rekening_tujuan' => $bankAccounts === [] ? null : json_encode($bankAccounts),
            ]);
        }

        Schema::table('siswa', function (Blueprint $table) {
            $table->dropUnique('siswa_nis_unique');
            $table->dropUnique('siswa_nisn_unique');
            $table->unique(['kelas_id', 'nis']);
            $table->unique(['kelas_id', 'nisn']);
        });

        Schema::dropIfExists('pengaturan_pembayaran');
        Schema::dropIfExists('initial_bendahara_setup');
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();

        try {
            Schema::create('pengaturan_pembayaran', function (Blueprint $table) {
                $table->id();
                $table->string('qris_image_path')->nullable();
                $table->string('bca_number', 32)->nullable();
                $table->string('bca_holder')->nullable();
                $table->string('mandiri_number', 32)->nullable();
                $table->string('mandiri_holder')->nullable();
                $table->json('bank_accounts')->nullable();
                $table->timestamps();
            });

            $kelas = DB::table('kelas')->where('id', 1)->first();
            if ($kelas) {
                DB::table('pengaturan_pembayaran')->insert([
                    'id' => 1,
                    'qris_image_path' => $kelas->qris_path,
                    'bank_accounts' => $kelas->rekening_tujuan,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            Schema::create('initial_bendahara_setup', function (Blueprint $table) {
                $table->unsignedTinyInteger('id')->primary();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();
            });
            DB::table('initial_bendahara_setup')->insert([
                'id' => 1,
                'completed_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            Schema::table('siswa', function (Blueprint $table) {
                $table->dropUnique('siswa_kelas_id_nis_unique');
                $table->dropUnique('siswa_kelas_id_nisn_unique');
                $table->unique('nis');
                $table->unique('nisn');
            });

            foreach (array_reverse($this->tenantTables) as $tableName) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropForeign(['kelas_id']);
                    $table->dropColumn('kelas_id');
                });
            }

            Schema::table('kelas', function (Blueprint $table) {
                $table->dropUnique('kelas_kode_kelas_unique');
                $table->dropColumn(['kode_kelas', 'qris_path', 'rekening_tujuan']);
            });

            DB::table('users')->where('role', 'bendahara')->update(['role' => 'admin']);
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }
};
