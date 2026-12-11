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
        'wilayah_id', // PBI-02: relasi ke zona wilayah
        'latitude',   // PBI-02: koordinat opsional
        'longitude',
    ];

    /**
     * Jenis faskes yang diizinkan (sinkron dengan StoreFaskesRequest).
     */
    public const JENIS = [
        'Puskesmas',
        'Rumah Sakit',
        'Klinik',
        'Gudang Farmasi',
    ];

    // ── Relasi ───────────────────────────────────────────────────

    /**
     * PBI-02: Faskes berada dalam satu wilayah/zona.
     */
    public function wilayah(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class, 'wilayah_id');
    }

    /**
     * Get the users associated with this faskes.
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'faskes_id');
    }

    /**
     * Get the emergency requests submitted by this faskes.
     */
    public function permintaan(): HasMany
    {
        return $this->hasMany(Permintaan::class, 'faskes_id');
    }

    /**
     * PBI-14: Get the kendaraan/kurir associated with this faskes.
     */
    public function kendaraan(): HasMany
    {
        return $this->hasMany(Kendaraan::class, 'faskes_id');
    }

    /**
     * PBI-06: Get the internal drug stock records owned by this faskes.
     */
    public function stok(): HasMany
    {
        return $this->hasMany(Stok::class, 'faskes_id');
    }

    /**
     * PBI-03: Get the PIC Faskes personnel assigned to this faskes.
     */
    public function picFaskes(): HasMany
    {
        return $this->hasMany(PicFaskes::class, 'faskes_id');
    }

    /**
     * Scope filter pencarian nama/kota, jenis, dan wilayah.
     *
     * @param  array<string, mixed>  $filters
     */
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

    /**
     * Daftar relasi aktif yang mencegah penghapusan faskes.
     *
     * @return list<string>
     */
    public function deletionBlockers(): array
    {
        $relations = [
            'users'      => 'pengguna terdaftar',
            'picFaskes'  => 'data PIC faskes',
            'permintaan' => 'permintaan darurat',
            'kendaraan'  => 'kendaraan/kurir',
            'stok'       => 'data stok obat',
        ];

        $blockers = [];
        foreach ($relations as $relation => $label) {
            if ($this->{$relation}()->exists()) {
                $blockers[] = $label;
            }
        }

        return $blockers;
    }

    /**
     * Memeriksa apakah faskes masih direferensikan oleh entitas operasional lain.
     */
    public function isReferenced(): bool
    {
        return $this->deletionBlockers() !== [];
    }

    /**
     * Catat aktivitas CRUD faskes ke LogAktivitas bila model tersedia.
     */
    public static function recordLog(string $aktivitas, string $deskripsi, ?int $idReferensi = null, ?int $faskesId = null): void
    {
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

