<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PBI-02: Tambahkan kolom wilayah_id ke tabel faskes sebagai foreign key
 * yang merujuk ke tabel wilayah. Nullable agar data lama tidak terpengaruh.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('faskes', function (Blueprint $table) {
            $table->foreignId('wilayah_id')
                ->nullable()
                ->after('telepon')
                ->constrained('wilayah')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('faskes', function (Blueprint $table) {
            $table->dropForeignIdFor(\App\Models\Wilayah::class);
            $table->dropColumn('wilayah_id');
        });
    }
};
