<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaturan_pembayaran', function (Blueprint $table) {
            $table->id();
            $table->string('qris_image_path')->nullable();
            $table->string('bca_number', 32)->nullable();
            $table->string('bca_holder')->nullable();
            $table->string('mandiri_number', 32)->nullable();
            $table->string('mandiri_holder')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan_pembayaran');
    }
};
