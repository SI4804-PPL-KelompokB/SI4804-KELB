<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahkan kolom nomor surat keterangan bersedia / tidak bersedia pada tabel persetujuan.
     */
    public function up(): void
    {
        Schema::table('persetujuan', function (Blueprint $table) {
            $table->string('no_surat_keterangan', 50)
                ->nullable()
                ->unique()
                ->after('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('persetujuan', function (Blueprint $table) {
            $table->dropUnique(['no_surat_keterangan']);
            $table->dropColumn('no_surat_keterangan');
        });
    }
};
