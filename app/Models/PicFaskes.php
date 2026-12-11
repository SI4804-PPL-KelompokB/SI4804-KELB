<?php

namespace App\Models;

use Database\Factories\PicFaskesFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PicFaskes extends Model
{
    /** @use HasFactory<PicFaskesFactory> */
    use HasFactory, SoftDeletes;

    public const ROLES = [
        'admin',
        'dinkes',
        'faskes',
        'penyedia',
    ];

    protected $table = 'pic_faskes';

    protected $fillable = [
        'user_id',
        'faskes_id',
        'nip',
        'nama_lengkap',
        'jabatan',
        'telepon',
        'status_aktif',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'faskes_id' => 'integer',
            'status_aktif' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function faskes(): BelongsTo
    {
        return $this->belongsTo(Faskes::class, 'faskes_id');
    }

    public function scopeActive(Builder $query, bool $active = true): Builder
    {
        return $query->where('status_aktif', $active);
    }

    public function scopeByFaskes(Builder $query, ?int $faskesId): Builder
    {
        if ($faskesId === null) {
            return $query;
        }

        return $query->where('faskes_id', $faskesId);
    }

    public function scopeByRole(Builder $query, ?string $role): Builder
    {
        $role = trim((string) $role);
        if ($role === '' || ! in_array($role, self::ROLES, true)) {
            return $query;
        }

        return $query->whereHas('user', fn (Builder $uq) => $uq->where('role', $role));
    }

    public function scopeSearch(Builder $query, ?string $keyword): Builder
    {
        $term = trim((string) $keyword);
        if ($term === '') {
            return $query;
        }

        $like = '%' . $term . '%';

        return $query->where(function (Builder $q) use ($like) {
            $q->where('nama_lengkap', 'like', $like)
                ->orWhere('nip', 'like', $like)
                ->orWhere('jabatan', 'like', $like)
                ->orWhere('telepon', 'like', $like)
                ->orWhereHas('user', function (Builder $uq) use ($like) {
                    $uq->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like);
                })
                ->orWhereHas('faskes', function (Builder $fq) use ($like) {
                    $fq->where('nama_faskes', 'like', $like);
                });
        });
    }

    /**
     * Daftar relasi operasional aktif yang mencegah penghapusan PIC.
     *
     * @return list<string>
     */
    public function activeDataBlockers(): array
    {
        $blockers = [];

        if (Permintaan::where('user_id', $this->user_id)
            ->where('status', '!=', Permintaan::STATUS_DITERIMA)
            ->exists()) {
            $blockers[] = 'permintaan darurat aktif';
        }

        if (Penawaran::where('user_id', $this->user_id)
            ->where('status', Penawaran::STATUS_TERSEDIA)
            ->exists()) {
            $blockers[] = 'penawaran surplus aktif';
        }

        if (Pengiriman::where('user_id', $this->user_id)
            ->where('status', '!=', Pengiriman::STATUS_DITERIMA)
            ->exists()) {
            $blockers[] = 'pengiriman obat yang masih berjalan';
        }

        if (Rekomendasi::where('dinkes_user_id', $this->user_id)
            ->where('status', Rekomendasi::STATUS_MENUNGGU)
            ->exists()) {
            $blockers[] = 'rekomendasi distribusi menunggu persetujuan';
        }

        return $blockers;
    }
}
