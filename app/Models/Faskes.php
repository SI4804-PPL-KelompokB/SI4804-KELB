<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Faskes extends Model
{
    use HasFactory;

    protected $table = 'faskes';

    protected $fillable = [
        'nama_faskes',
        'jenis',
        'alamat',
        'kota',
        'telepon',
        'wilayah_id',
        'latitude',
        'longitude',
    ];

    public const JENIS = [
        'Puskesmas',
        'Rumah Sakit',
        'Klinik',
        'Gudang Farmasi',
    ];

    public function wilayah(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class, 'wilayah_id');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'faskes_id');
    }

    public function permintaan(): HasMany
    {
        return $this->hasMany(Permintaan::class, 'faskes_id');
    }

    public function kendaraan(): HasMany
    {
        return $this->hasMany(Kendaraan::class, 'faskes_id');
    }

    public function penawaran(): HasMany
    {
        return $this->hasMany(Penawaran::class, 'faskes_id');
    }

    public function rekomendasi(): HasMany
    {
        return $this->hasMany(Rekomendasi::class, 'penyedia_faskes_id');
    }

    public function stok(): HasMany
    {
        return $this->hasMany(Stok::class, 'faskes_id');
    }

    public function picFaskes(): HasMany
    {
        return $this->hasMany(PicFaskes::class, 'faskes_id');
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        $keyword = trim((string) ($filters['q'] ?? $filters['search'] ?? ''));
        $jenis = (string) ($filters['jenis'] ?? '');
        $wilayahId = (string) ($filters['wilayah_id'] ?? '');

        if ($keyword !== '') {
            $query->where(function (Builder $q) use ($keyword) {
                $q->where('nama_faskes', 'like', '%' . $keyword . '%')
                    ->orWhere('kota', 'like', '%' . $keyword . '%');
            });
        }

        if (in_array($jenis, self::JENIS, true)) {
            $query->where('jenis', $jenis);
        }

        if (ctype_digit($wilayahId)) {
            $query->where('wilayah_id', (int) $wilayahId);
        }

        return $query;
    }

    public function deletionBlockers(): array
    {
        $relations = [
            'users' => 'pengguna terdaftar',
            'picFaskes' => 'data PIC faskes',
            'permintaan' => 'permintaan darurat',
            'penawaran' => 'data penawaran',
            'kendaraan' => 'kendaraan/kurir',
            'rekomendasi' => 'data rekomendasi distribusi',
            'stok' => 'data stok obat',
        ];

        $blockers = [];

        foreach ($relations as $relation => $label) {
            if ($this->{$relation}()->exists()) {
                $blockers[] = $label;
            }
        }

        return $blockers;
    }

    public function isReferenced(): bool
    {
        return $this->deletionBlockers() !== [];
    }

    public static function recordLog(
        string $aktivitas,
        string $deskripsi,
        ?int $idReferensi = null,
        ?int $faskesId = null
    ): void {
        if (! class_exists(LogAktivitas::class)) {
            return;
        }

        LogAktivitas::record(
            $aktivitas,
            $deskripsi,
            'faskes',
            $idReferensi,
            null,
            $faskesId
        );
    }
}
