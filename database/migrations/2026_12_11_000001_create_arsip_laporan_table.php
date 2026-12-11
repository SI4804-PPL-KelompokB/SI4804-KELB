<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * PBI-19: Manajemen Arsip Laporan Dinkes (F20 / ERD arsip_laporan)
     */
    public function up(): void
    {
        Schema::create('arsip_laporan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('judul', 200);
            $table->string('periode', 50);
            $table->string('path_file', 255);
            $table->text('catatan')->nullable();
            $table->json('ringkasan')->nullable();
            $table->timestamps();

            $table->index(['user_id']);
            $table->index(['periode']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('arsip_laporan');
    }
};
