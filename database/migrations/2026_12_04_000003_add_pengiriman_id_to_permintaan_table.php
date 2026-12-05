<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Integrasi PBI-15 -> PBI-07: Menambahkan kolom pengiriman_id pada tabel permintaan.
     */
    public function up(): void
    {
        Schema::table('permintaan', function (Blueprint $table) {
            $table->foreignId('pengiriman_id')
                ->nullable()
                ->after('user_id')
                ->constrained('pengiriman')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('permintaan', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pengiriman_id');
        });
    }
};
