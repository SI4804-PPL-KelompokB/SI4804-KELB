<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * PBI-06: Pengelolaan Inventaris/Stok Obat Internal (F7 / ERD stok)
     */
    public function up(): void
    {
        Schema::create('stok', function (Blueprint $table) {
            $table->id();
            $table->foreignId('faskes_id')->constrained('faskes')->cascadeOnDelete();
            $table->foreignId('obat_id')->constrained('obat')->cascadeOnDelete();
            $table->unsignedInteger('jumlah')->default(0);
            $table->date('tgl_kadaluwarsa');
            $table->string('no_batch', 50);
            $table->timestamps();

            $table->index(['faskes_id', 'obat_id']);
            $table->index(['tgl_kadaluwarsa']);
            $table->unique(['faskes_id', 'obat_id', 'no_batch'], 'stok_faskes_obat_batch_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stok');
    }
};
