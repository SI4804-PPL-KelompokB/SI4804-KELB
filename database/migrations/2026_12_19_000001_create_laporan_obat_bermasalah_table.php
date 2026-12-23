<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * PBI-18: Tabel Pelaporan Obat Bermasalah & Retur (KEL-32).
     */
    public function up(): void
    {
        Schema::create('laporan_obat_bermasalah', function (Blueprint $table) {
            $table->id();
            $table->foreignId('berita_acara_id')
                ->constrained('berita_acara_penerimaan')
                ->cascadeOnDelete();
            $table->foreignId('berita_acara_item_id')
                ->nullable()
                ->constrained('berita_acara_penerimaan_items')
                ->nullOnDelete();
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('no_laporan', 50)->unique();
            $table->string('nama_obat', 150);
            $table->string('satuan', 50)->default('Box');
            $table->unsignedInteger('jumlah_bermasalah');
            $table->string('kategori_masalah', 30)->index();
            $table->text('deskripsi');
            $table->string('foto_bukti_path', 255)->nullable();
            $table->string('foto_bukti_nama', 255)->nullable();
            $table->string('status', 30)->default('dilaporkan')->index();
            $table->text('tanggapan')->nullable();
            $table->foreignId('ditanggapi_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('ditanggapi_at')->nullable();
            $table->timestamp('selesai_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('laporan_obat_bermasalah');
    }
};
