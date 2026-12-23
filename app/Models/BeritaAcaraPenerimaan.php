<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * PBI-17: Berita Acara Penerimaan Obat.
 *
 * Dokumen penutup alur distribusi. Faskes peminta membuat berita acara
 * sebagai draft setelah status pengiriman mencapai "Barang Diterima",
 * mengubah jumlah diterima & kondisi (baik/rusak) selama draft, lalu
 * memfinalkannya agar terkunci.
 */
class BeritaAcaraPenerimaan extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_FINAL = 'final';

    public const STATUS_LABELS = [
        self::STATUS_DRAFT => 'Draft',
        self::STATUS_FINAL => 'Final',
    ];

    protected $table = 'berita_acara_penerimaan';

    protected $fillable = [
        'pengiriman_id',
        'user_id',
        'no_berita_acara',
        'tgl_penerimaan',
        'status',
        'finalized_at',
        'catatan',
        'lampiran_path',
        'lampiran_nama',
    ];

    protected function casts(): array
    {
        return [
            'pengiriman_id' => 'integer',
            'user_id' => 'integer',
            'tgl_penerimaan' => 'datetime',
            'finalized_at' => 'datetime',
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

    public function items(): HasMany
    {
        return $this->hasMany(BeritaAcaraPenerimaanItem::class, 'berita_acara_id');
    }

    public function laporanBermasalah(): HasMany
    {
        return $this->hasMany(LaporanObatBermasalah::class, 'berita_acara_id');
    }

    // ── Accessor & Helper ────────────────────────────────────────

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst((string) $this->status);
    }

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function isFinal(): bool
    {
        return $this->status === self::STATUS_FINAL;
    }

    /**
     * Menghasilkan nomor berita acara unik (contoh: BAP-20261218-0001).
     */
    public static function generateNoBeritaAcara(): string
    {
        $prefix = 'BAP-' . now()->format('Ymd') . '-';
        $latest = self::where('no_berita_acara', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->first();

        $nextNumber = 1;
        if ($latest) {
            $suffix = (int) substr($latest->no_berita_acara, strlen($prefix));
            $nextNumber = $suffix + 1;
        }

        do {
            $candidate = $prefix . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
            $exists = self::where('no_berita_acara', $candidate)->exists();
            $nextNumber++;
        } while ($exists);

        return $candidate;
    }
}
