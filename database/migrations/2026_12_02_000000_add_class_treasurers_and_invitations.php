<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('class_treasurers', function (Blueprint $table) {
            $table->foreignId('class_id')->constrained('kelas')->cascadeOnDelete();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('position', 20);
            $table->timestamps();
            $table->primary(['class_id', 'user_id']);
            $table->index(['class_id', 'position']);
        });

        Schema::create('class_treasurer_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_id')->constrained('kelas')->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('email');
            $table->string('token_hash', 64)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();
            $table->index(['class_id', 'email']);
        });

        $primaryAssigned = [];
        foreach (DB::table('users')
            ->where('role', 'bendahara')
            ->whereNotNull('kelas_id')
            ->orderBy('id')
            ->get(['id', 'kelas_id']) as $user) {
            $position = isset($primaryAssigned[$user->kelas_id]) ? 'pendamping' : 'utama';
            $primaryAssigned[$user->kelas_id] = true;
            DB::table('class_treasurers')->insert([
                'class_id' => $user->kelas_id,
                'user_id' => $user->id,
                'position' => $position,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('class_treasurer_invitations');
        Schema::dropIfExists('class_treasurers');
    }
};
