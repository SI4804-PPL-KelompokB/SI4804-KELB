<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penawaran_item', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penawaran_id')
                ->constrained('penawaran')
                ->cascadeOnDelete();
            $table->foreignId('obat_id')
                ->constrained('obat')
                ->cascadeOnDelete();
            $table->unsignedInteger('jumlah');
            $table->date('tgl_kadaluwarsa');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penawaran_item');
    }
};
