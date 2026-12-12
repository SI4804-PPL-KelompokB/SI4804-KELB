<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rekomendasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('permintaan_id')
                ->constrained('permintaan')
                ->cascadeOnDelete();
            $table->foreignId('penyedia_faskes_id')
                ->constrained('faskes')
                ->cascadeOnDelete();
            $table->foreignId('penawaran_item_id')
                ->nullable()
                ->constrained('penawaran_item')
                ->nullOnDelete();
            $table->foreignId('dinkes_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->decimal('skor_kecocokan', 5, 2)->default(0);
            $table->text('catatan')->nullable();
            $table->string('status', 30)->default('menunggu_persetujuan')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rekomendasi');
    }
};
