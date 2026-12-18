<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * PBI-17: Tabel Detail Item Berita Acara Penerimaan Obat.
     */
    public function up(): void
    {
        Schema::create('berita_acara_penerimaan_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('berita_acara_id')
                ->constrained('berita_acara_penerimaan')
                ->cascadeOnDelete();
            $table->foreignId('permintaan_item_id')
                ->nullable()
                ->constrained('permintaan_items')
                ->nullOnDelete();
            $table->string('nama_obat', 150);
            $table->string('satuan', 50)->default('Box');
            $table->unsignedInteger('qty_dikirim')->default(0);
            $table->unsignedInteger('qty_diterima');
            $table->string('kondisi', 20)->default('baik');
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('berita_acara_penerimaan_items');
    }
};
