<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * PBI-17: Tabel Berita Acara Penerimaan Obat.
     */
    public function up(): void
    {
        Schema::create('berita_acara_penerimaan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengiriman_id')
                ->unique()
                ->constrained('pengiriman')
                ->cascadeOnDelete();
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('no_berita_acara', 50)->unique();
            $table->timestamp('tgl_penerimaan');
            $table->string('status', 20)->default('draft')->index();
            $table->timestamp('finalized_at')->nullable();
            $table->text('catatan')->nullable();
            $table->string('lampiran_path', 255)->nullable();
            $table->string('lampiran_nama', 255)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('berita_acara_penerimaan');
    }
};
