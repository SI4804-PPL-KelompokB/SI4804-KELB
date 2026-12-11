<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Stok extends Model
{
    use HasFactory;

    protected $table = 'stok';

    protected $fillable = [
        'faskes_id',
        'obat_id',
        'jumlah',
        'tgl_kadaluwarsa',
        'no_batch',
    ];

    protected $casts = [
        'jumlah'          => 'integer',
        'tgl_kadaluwarsa' => 'date',
    ];

    protected $appends = [
        'is_expired',
        'sisa_hari_kadaluwarsa',
        'status_kadaluwarsa',
    ];

    /**
     * Relasi ke fasilitas kesehatan pemilik stok.
     */
    public function faskes(): BelongsTo
    {
        return $this->belongsTo(Faskes::class, 'faskes_id');
    }

    /**
     * Relasi ke master data obat darurat.
     */
    public function obat(): BelongsTo
    {
        return $this->belongsTo(Obat::class, 'obat_id');
    }

    /**
     * Memeriksa apakah batch obat sudah melewati tanggal kedaluwarsa (+isExpired di Class Diagram).
     */
    public function isExpired(): bool
    {
        if (! $this->tgl_kadaluwarsa) {
            return false;
        }

        return Carbon::parse($this->tgl_kadaluwarsa)->startOfDay()->lt(Carbon::now()->startOfDay());
    }

    /**
     * Mengurangi sisa stok sejumlah qty secara aman (+reduce di Class Diagram).
     */
    public function reduce(int $qty): bool
    {
        if ($qty <= 0 || $this->jumlah < $qty) {
            return false;
        }

        $this->jumlah -= $qty;

        return $this->save();
    }

    /**
     * Menambah sisa stok sejumlah qty (+increase di Class Diagram).
     */
    public function increase(int $qty): bool
    {
        if ($qty <= 0) {
            return false;
        }

        $this->jumlah += $qty;

        return $this->save();
    }

    public function getIsExpiredAttribute(): bool
    {
        return $this->isExpired();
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

    public function getStatusKadaluwarsaAttribute(): string
    {
        if ($this->is_expired) {
            return 'kadaluwarsa';
        }

        if ($this->sisa_hari_kadaluwarsa <= 90) {
            return 'mendekati_kadaluwarsa';
        }

        return 'aman';
    }

    /**
     * Scope filter berdasarkan fasilitas kesehatan.
     */
    public function scopeForFaskes(Builder $query, ?int $faskesId): Builder
    {
        if ($faskesId === null) {
            return $query;
        }

        return $query->where('faskes_id', $faskesId);
    }

    /**
     * Scope pencarian berdasarkan nomor batch, nama obat, atau nama faskes.
     */
    public function scopeSearch(Builder $query, ?string $keyword): Builder
    {
        if (empty($keyword)) {
            return $query;
        }

        $term = '%' . trim($keyword) . '%';

        return $query->where(function (Builder $q) use ($term) {
            $q->where('no_batch', 'like', $term)
              ->orWhereHas('obat', function (Builder $oq) use ($term) {
                  $oq->where('nama_obat', 'like', $term)
                     ->orWhere('komposisi', 'like', $term);
              })
              ->orWhereHas('faskes', function (Builder $fq) use ($term) {
                  $fq->where('nama_faskes', 'like', $term);
              });
        });
    }

    /**
     * Scope filter berdasarkan status kedaluwarsa atau ketersediaan stok.
     */
    public function scopeFilterStatus(Builder $query, ?string $status): Builder
    {
        if (empty($status) || $status === 'all') {
            return $query;
        }

        $today = Carbon::now()->startOfDay()->toDateString();
        $nearDate = Carbon::now()->startOfDay()->addDays(90)->toDateString();

        return match ($status) {
            'kadaluwarsa' => $query->whereDate('tgl_kadaluwarsa', '<', $today),
            'mendekati_kadaluwarsa' => $query->whereDate('tgl_kadaluwarsa', '>=', $today)
                ->whereDate('tgl_kadaluwarsa', '<=', $nearDate),
            'aman' => $query->whereDate('tgl_kadaluwarsa', '>', $nearDate),
            'habis' => $query->where('jumlah', '<=', 0),
            default => $query,
        };
    }
}
