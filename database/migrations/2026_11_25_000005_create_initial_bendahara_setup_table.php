<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('initial_bendahara_setup', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        $completedAt = DB::table('users')->where('role', 'admin')->exists()
            ? now()
            : null;

        DB::table('initial_bendahara_setup')->insert([
            'id' => 1,
            'completed_at' => $completedAt,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('initial_bendahara_setup');
    }
};
