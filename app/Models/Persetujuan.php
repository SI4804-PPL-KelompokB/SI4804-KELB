<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Persetujuan extends Model
{
    use HasFactory;

    public const STATUS_DISETUJUI = 'disetujui';
    public const STATUS_DITOLAK = 'ditolak';

    protected $table = 'persetujuan';

    protected $fillable = [
        'rekomendasi_id',
        'user_id',
        'status',
        'no_surat_keterangan',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'rekomendasi_id' => 'integer',
            'user_id' => 'integer',
        ];
    }

    public function rekomendasi(): BelongsTo
    {
        return $this->belongsTo(Rekomendasi::class, 'rekomendasi_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function pengiriman(): HasMany
    {
        return $this->hasMany(Pengiriman::class, 'persetujuan_id');
    }

    public function hasPengiriman(): bool
    {
        return $this->pengiriman()->exists();
    }

    /**
     * Menghasilkan nomor surat keterangan unik berdasarkan keputusan penyedia.
     * - SKB-YYYYMMDD-XXXX : Surat Keterangan Bersedia (disetujui)
     * - SKT-YYYYMMDD-XXXX : Surat Keterangan Tidak Bersedia (ditolak)
     */
    public static function generateNoSuratKeterangan(string $status): string
    {
        $kode = $status === self::STATUS_DISETUJUI ? 'SKB' : 'SKT';
        $prefix = $kode . '-' . now()->format('Ymd') . '-';

        $latest = self::where('no_surat_keterangan', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->first();

        $nextNumber = 1;
        if ($latest && $latest->no_surat_keterangan) {
            $suffix = (int) substr($latest->no_surat_keterangan, strlen($prefix));
            $nextNumber = $suffix + 1;
        }

        do {
            $candidate = $prefix . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
            $exists = self::where('no_surat_keterangan', $candidate)->exists();
            $nextNumber++;
        } while ($exists);

        return $candidate;
    }
}
