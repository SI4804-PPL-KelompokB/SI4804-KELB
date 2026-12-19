<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Pengiriman extends Model
{
    use HasFactory;

    public const STATUS_DISIAPKAN = 'disiapkan';
    public const STATUS_DIKIRIM = 'dikirim';
    public const STATUS_DALAM_PERJALANAN = 'dalam_perjalanan';
    public const STATUS_DITERIMA = 'diterima';

    public const ALLOWED_STATUSES = [
        self::STATUS_DISIAPKAN,
        self::STATUS_DIKIRIM,
        self::STATUS_DALAM_PERJALANAN,
        self::STATUS_DITERIMA,
    ];

    protected $table = 'pengiriman';

    protected $fillable = [
        'persetujuan_id',
        'kurir_id',
        'user_id',
        'no_surat_jalan',
        'instruksi',
        'tgl_kirim',
        'estimasi_tiba',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'persetujuan_id' => 'integer',
            'kurir_id' => 'integer',
            'user_id' => 'integer',
            'tgl_kirim' => 'datetime',
            'estimasi_tiba' => 'datetime',
        ];
    }

    public function persetujuan(): BelongsTo
    {
        return $this->belongsTo(Persetujuan::class, 'persetujuan_id');
    }

    public function kurir(): BelongsTo
    {
        return $this->belongsTo(Kendaraan::class, 'kurir_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function permintaan(): HasOne
    {
        return $this->hasOne(Permintaan::class, 'pengiriman_id');
    }

    public function logPengiriman(): HasMany
    {
        return $this->hasMany(LogPengiriman::class, 'pengiriman_id');
    }

    public function beritaAcara(): HasOne
    {
        return $this->hasOne(BeritaAcaraPenerimaan::class, 'pengiriman_id');
    }

    /**
     * Menghasilkan nomor surat jalan unik (contoh: SJ-20261205-0001).
     */
    public static function generateNoSuratJalan(): string
    {
        $prefix = 'SJ-' . now()->format('Ymd') . '-';
        $latest = self::where('no_surat_jalan', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->first();

        $nextNumber = 1;
        if ($latest) {
            $suffix = (int) substr($latest->no_surat_jalan, strlen($prefix));
            $nextNumber = $suffix + 1;
        }

        do {
            $candidate = $prefix . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
            $exists = self::where('no_surat_jalan', $candidate)->exists();
            $nextNumber++;
        } while ($exists);

        return $candidate;
    }
}
