<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PenawaranItem extends Model
{
    use HasFactory;

    protected $table = 'penawaran_item';

    protected $fillable = [
        'penawaran_id',
        'obat_id',
        'stok_id',
        'jumlah',
        'tgl_kadaluwarsa',
    ];

    protected $casts = [
        'jumlah'          => 'integer',
        'tgl_kadaluwarsa' => 'date',
    ];

    protected $appends = [
        'is_expired',
        'sisa_hari_kadaluwarsa',
    ];

    public function penawaran(): BelongsTo
    {
        return $this->belongsTo(Penawaran::class, 'penawaran_id');
    }

    public function obat(): BelongsTo
    {
        return $this->belongsTo(Obat::class, 'obat_id');
    }

    public function stok(): BelongsTo
    {
        return $this->belongsTo(Stok::class, 'stok_id');
    }

    public function rekomendasi(): HasMany
    {
        return $this->hasMany(Rekomendasi::class, 'penawaran_item_id');
    }

    public function getIsExpiredAttribute(): bool
    {
        if (! $this->tgl_kadaluwarsa) {
            return false;
        }

        return Carbon::parse($this->tgl_kadaluwarsa)->endOfDay()->isPast();
    }

    public function getSisaHariKadaluwarsaAttribute(): int
    {
        if (! $this->tgl_kadaluwarsa) {
            return 0;
        }

        return (int) Carbon::now()->startOfDay()->diffInDays(
            Carbon::parse($this->tgl_kadaluwarsa)->startOfDay(),
            false
        );
    }
}
