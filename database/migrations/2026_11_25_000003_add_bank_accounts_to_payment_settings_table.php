<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengaturan_pembayaran', function (Blueprint $table) {
            $table->json('bank_accounts')->nullable();
        });

        foreach (DB::table('pengaturan_pembayaran')->get() as $settings) {
            $accounts = [];

            foreach ([
                ['name' => 'BCA', 'number' => $settings->bca_number, 'holder' => $settings->bca_holder],
                ['name' => 'Mandiri', 'number' => $settings->mandiri_number, 'holder' => $settings->mandiri_holder],
            ] as $account) {
                if ($account['number'] || $account['holder']) {
                    $accounts[] = $account;
                }
            }

            DB::table('pengaturan_pembayaran')
                ->where('id', $settings->id)
                ->update(['bank_accounts' => json_encode($accounts)]);
        }
    }

    public function down(): void
    {
        Schema::table('pengaturan_pembayaran', function (Blueprint $table) {
            $table->dropColumn('bank_accounts');
        });
    }
};
