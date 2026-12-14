<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('persetujuan', function (Blueprint $table) {
            $table->unique('rekomendasi_id', 'persetujuan_rekomendasi_unique');
        });

        Schema::table('pengiriman', function (Blueprint $table) {
            $table->unique('persetujuan_id', 'pengiriman_persetujuan_unique');
        });
    }

    public function down(): void
    {
        Schema::table('pengiriman', function (Blueprint $table) {
            $table->dropUnique('pengiriman_persetujuan_unique');
        });

        Schema::table('persetujuan', function (Blueprint $table) {
            $table->dropUnique('persetujuan_rekomendasi_unique');
        });
    }
};
