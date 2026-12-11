<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PBI-16: Log Status Pengiriman (Tracking).
 *
 * PENTING: migrasi ini mengacu ke tabel `pengiriman` (PBI-15 / Surat Jalan).
 * Pastikan nama file ini berurutan SETELAH migrasi tabel `pengiriman`,
 * dan sesuaikan nama tabelnya bila di PBI-15 memakai nama lain.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('log_pengiriman', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengiriman_id')->constrained('pengiriman')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 30);
            $table->text('keterangan')->nullable();
            $table->dateTime('waktu_update');
            $table->timestamps();

            // Satu status hanya boleh tercatat sekali per pengiriman.
            $table->unique(['pengiriman_id', 'status']);
            $table->index(['pengiriman_id', 'waktu_update']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_pengiriman');
    }
};
