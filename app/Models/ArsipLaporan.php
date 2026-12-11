<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class ArsipLaporan extends Model
{
    use HasFactory;

    protected $table = 'arsip_laporan';

    protected $fillable = [
        'user_id',
        'judul',
        'periode',
        'path_file',
        'catatan',
        'ringkasan',
    ];

    protected $casts = [
        'ringkasan' => 'array',
    ];

    /**
     * Relasi ke pengguna Dinkes/Admin yang menyimpan arsip laporan.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Scope pencarian arsip berdasarkan judul, periode, catatan, atau nama pembuat.
     */
    public function scopeSearch(Builder $query, ?string $keyword): Builder
    {
        if (empty($keyword)) {
            return $query;
        }

        $term = '%' . trim($keyword) . '%';

        return $query->where(function (Builder $q) use ($term) {
            $q->where('judul', 'like', $term)
              ->orWhere('periode', 'like', $term)
              ->orWhere('catatan', 'like', $term)
              ->orWhereHas('user', function (Builder $uq) use ($term) {
                  $uq->where('name', 'like', $term);
              });
        });
    }

    /**
     * Scope filter arsip berdasarkan periode tertentu (format YYYY-MM atau teks).
     */
    public function scopePeriode(Builder $query, ?string $periode): Builder
    {
        if (empty($periode) || $periode === 'all') {
            return $query;
        }

        return $query->where('periode', $periode);
    }

    /**
     * Format periode YYYY-MM menjadi label bulan bahasa Indonesia (mis. "November 2026").
     */
    public function getPeriodeLabelAttribute(): string
    {
        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $this->periode)) {
            return Carbon::createFromFormat('Y-m', $this->periode)
                ->locale('id')
                ->translatedFormat('F Y');
        }

        return (string) $this->periode;
    }
}
