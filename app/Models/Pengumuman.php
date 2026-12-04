<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pengumuman extends Model
{
    use HasFactory;

    protected $table = 'pengumuman';

    public const KATEGORI_LABELS = [
        'krisis_stok' => 'Krisis Stok Obat',
        'darurat'     => 'Info Darurat',
        'distribusi'  => 'Koordinasi Distribusi',
        'umum'        => 'Pengumuman Umum',
    ];

    protected $fillable = [
        'user_id',
        'judul',
        'isi',
        'kategori_info',
        'is_pinned',
    ];

    protected $casts = [
        'is_pinned' => 'boolean',
    ];

    /**
     * Relasi ke pengguna pembuat pengumuman (Dinkes / Admin).
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Scope pencarian berdasarkan judul, isi teks, atau nama pembuat.
     */
    public function scopeSearch(Builder $query, ?string $keyword): Builder
    {
        if (empty($keyword)) {
            return $query;
        }

        $term = '%' . trim($keyword) . '%';

        return $query->where(function (Builder $q) use ($term) {
            $q->where('judul', 'like', $term)
              ->orWhere('isi', 'like', $term)
              ->orWhereHas('user', function (Builder $uq) use ($term) {
                  $uq->where('name', 'like', $term);
              });
        });
    }

    /**
     * Scope filter berdasarkan kategori informasi darurat.
     */
    public function scopeKategori(Builder $query, ?string $kategori): Builder
    {
        if (empty($kategori) || $kategori === 'all') {
            return $query;
        }

        return $query->where('kategori_info', $kategori);
    }

    /**
     * Label manusiawi kategori pengumuman.
     */
    public function getKategoriLabelAttribute(): string
    {
        return self::KATEGORI_LABELS[$this->kategori_info] ?? ucfirst((string) $this->kategori_info);
    }
}
