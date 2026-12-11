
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
        'wilayah_id',
        'latitude',
        'longitude',
    ];

    /**
     * Jenis faskes yang diizinkan.
     */
    public const JENIS = [
        'Puskesmas',
        'Rumah Sakit',
        'Klinik',
        'Gudang Farmasi',
    ];

    // Relasi wilayah
    public function wilayah(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class, 'wilayah_id');
    }

    // Relasi users
    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'faskes_id');
    }

    // Relasi permintaan
    public function permintaan(): HasMany
    {
        return $this->hasMany(Permintaan::class, 'faskes_id');
    }

    // Relasi kendaraan
    public function kendaraan(): HasMany
    {
        return $this->hasMany(Kendaraan::class, 'faskes_id');
    }

    // PBI-09: Relasi penawaran
    public function penawaran(): HasMany
    {
        return $this->hasMany(Penawaran::class, 'faskes_id');
    }

    // PBI-12: Relasi rekomendasi
    public function rekomendasi(): HasMany
    {
        return $this->hasMany(Rekomendasi::class, 'penyedia_faskes_id');
    }

    // PBI-06: Relasi stok obat
    public function stok(): HasMany
    {
        return $this->hasMany(Stok::class, 'faskes_id');
    }

    /**
     * Memeriksa apakah faskes masih direferensikan
     * oleh entitas operasional lain.
     */
    public function isReferenced(): bool
    {
        return $this->users()->exists()
            || $this->permintaan()->exists()
            || $this->penawaran()->exists()
            || $this->kendaraan()->exists()
            || $this->rekomendasi()->exists()
            || $this->stok()->exists();
    }
}
