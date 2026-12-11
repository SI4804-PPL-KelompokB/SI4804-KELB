<?php

namespace App\Models;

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
}

