<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * PBI-15: Tabel Surat Jalan / Pengiriman Obat Darurat (F16).
     */
    public function up(): void
    {
        Schema::create('pengiriman', function (Blueprint $table) {
            $table->id();
            $table->foreignId('persetujuan_id')
                ->constrained('persetujuan')
                ->cascadeOnDelete();
            $table->foreignId('kurir_id')
                ->constrained('kendaraan')
                ->restrictOnDelete();
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('no_surat_jalan', 50)->unique();
            $table->text('instruksi')->nullable();
            $table->timestamp('tgl_kirim')->nullable();
            $table->timestamp('estimasi_tiba')->nullable();
            $table->string('status', 30)->default('dikirim')->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengiriman');
    }
};
