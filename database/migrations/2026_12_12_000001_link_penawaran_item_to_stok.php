<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penawaran_item', function (Blueprint $table) {
            $table->foreignId('stok_id')->nullable()->after('obat_id')
                ->constrained('stok')->nullOnDelete();
            $table->index('stok_id');
        });

        // Hubungkan data penawaran lama hanya jika ditemukan tepat satu batch
        // yang cocok pada faskes, obat, dan tanggal kedaluwarsa.
        DB::table('penawaran_item')->orderBy('id')->chunkById(100, function ($items) {
            foreach ($items as $item) {
                $penawaran = DB::table('penawaran')->where('id', $item->penawaran_id)->first();
                if (! $penawaran) {
                    continue;
                }

                $matches = DB::table('stok')
                    ->where('faskes_id', $penawaran->faskes_id)
                    ->where('obat_id', $item->obat_id)
                    ->whereDate('tgl_kadaluwarsa', $item->tgl_kadaluwarsa)
                    ->where('jumlah', '>=', $item->jumlah)
                    ->limit(2)->get();

                if ($matches->count() === 1) {
                    DB::table('penawaran_item')->where('id', $item->id)
                        ->update(['stok_id' => $matches->first()->id]);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('penawaran_item', function (Blueprint $table) {
            $table->dropConstrainedForeignId('stok_id');
        });
    }
};
