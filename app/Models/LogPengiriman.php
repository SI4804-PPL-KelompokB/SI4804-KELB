<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * PBI-16: Log Status Pengiriman (Tracking).
 *
 * Urutan status mengikuti timeline pada mockup halaman pelacakan:
 * Permintaan Disetujui -> Surat Jalan Diterbitkan -> Kurir Di Perjalanan -> Barang Diterima.
 */
class LogPengiriman extends Model
{
    use HasFactory;

    public const STATUS_DISETUJUI = 'disetujui';
    public const STATUS_SURAT_JALAN_TERBIT = 'surat_jalan_terbit';
    public const STATUS_DALAM_PERJALANAN = 'dalam_perjalanan';
    public const STATUS_DITERIMA = 'diterima';

    /** Urutan baku status (urutan array = urutan tahap). */
    public const STATUS_LABELS = [
        self::STATUS_DISETUJUI => 'Permintaan Disetujui',
        self::STATUS_SURAT_JALAN_TERBIT => 'Surat Jalan Diterbitkan',
        self::STATUS_DALAM_PERJALANAN => 'Kurir Di Perjalanan',
        self::STATUS_DITERIMA => 'Barang Diterima',
    ];

    /** Status yang diinput oleh Penyedia. "diterima" diinput oleh Faskes tujuan. */
    public const STATUS_OLEH_PENYEDIA = [
        self::STATUS_DISETUJUI,
        self::STATUS_SURAT_JALAN_TERBIT,
        self::STATUS_DALAM_PERJALANAN,
    ];

    protected $table = 'log_pengiriman';

    protected $fillable = [
        'pengiriman_id',
        'user_id',
        'status',
        'keterangan',
        'waktu_update',
    ];

    protected function casts(): array
    {
        return [
            'pengiriman_id' => 'integer',
            'user_id' => 'integer',
            'waktu_update' => 'datetime',
        ];
    }

    // ── Relasi ───────────────────────────────────────────────────

    public function pengiriman(): BelongsTo
    {
        return $this->belongsTo(Pengiriman::class, 'pengiriman_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // ── Accessor ─────────────────────────────────────────────────

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst(str_replace('_', ' ', (string) $this->status));
    }

    // ── Helper alur status ───────────────────────────────────────

    /**
     * Status yang boleh diinput berikutnya, atau null bila alur sudah selesai.
     */
    public static function statusBerikutnya(?string $statusTerakhir): ?string
    {
        $urutan = array_keys(self::STATUS_LABELS);

        if ($statusTerakhir === null) {
            return $urutan[0];
        }

        $index = array_search($statusTerakhir, $urutan, true);

        if ($index === false) {
            return null;
        }

        return $urutan[$index + 1] ?? null;
    }

    /**
     * Log terakhir suatu pengiriman. Log selalu dibuat berurutan,
     * sehingga id terbesar = tahap terakhir. Dipakai juga oleh PBI-17
     * untuk mengaktifkan tombol Berita Acara saat status = "diterima".
     */
    public static function terakhirUntuk(int $pengirimanId): ?self
    {
        return self::where('pengiriman_id', $pengirimanId)->orderByDesc('id')->first();
    }

    /**
     * Log sebelum dan sesudah log ini dalam pengiriman yang sama.
     *
     * @return array{0: ?self, 1: ?self}
     */
    public function tetangga(): array
    {
        $sebelum = self::where('pengiriman_id', $this->pengiriman_id)
            ->where('id', '<', $this->id)->orderByDesc('id')->first();

        $sesudah = self::where('pengiriman_id', $this->pengiriman_id)
            ->where('id', '>', $this->id)->orderBy('id')->first();

        return [$sebelum, $sesudah];
    }
}
