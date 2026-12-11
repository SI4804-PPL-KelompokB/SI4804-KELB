<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Rekomendasi extends Model
{
    use HasFactory;

    public const STATUS_MENUNGGU = 'menunggu_persetujuan';
    public const STATUS_DISETUJUI = 'disetujui';
    public const STATUS_DITOLAK = 'ditolak';

    protected $table = 'rekomendasi';

    protected $fillable = [
        'permintaan_id',
        'penyedia_faskes_id',
        'penawaran_item_id',
        'dinkes_user_id',
        'skor_kecocokan',
        'catatan',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'permintaan_id' => 'integer',
            'penyedia_faskes_id' => 'integer',
            'penawaran_item_id' => 'integer',
            'dinkes_user_id' => 'integer',
            'skor_kecocokan' => 'float',
        ];
    }

    public function permintaan(): BelongsTo
    {
        return $this->belongsTo(Permintaan::class, 'permintaan_id');
    }

    public function penyediaFaskes(): BelongsTo
    {
        return $this->belongsTo(Faskes::class, 'penyedia_faskes_id');
    }

    public function penawaranItem(): BelongsTo
    {
        return $this->belongsTo(PenawaranItem::class, 'penawaran_item_id');
    }

    public function dinkesUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dinkes_user_id');
    }

    public function persetujuan(): HasMany
    {
        return $this->hasMany(Persetujuan::class, 'rekomendasi_id');
    }

    public function latestPersetujuan(): HasOne
    {
        return $this->hasOne(Persetujuan::class, 'rekomendasi_id')->latestOfMany();
    }
}
