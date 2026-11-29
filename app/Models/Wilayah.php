<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wilayah extends Model
{
    use HasFactory;

    protected $table = 'wilayah';

    protected $fillable = [
        'nama_wilayah',
        'deskripsi',
    ];

    /**
     * PBI-02: Relasi ke Fasilitas Kesehatan (Faskes).
     * Kolom wilayah_id ditambahkan ke tabel faskes pada PBI-02.
     */
    public function faskes(): HasMany
    {
        return $this->hasMany(Faskes::class, 'wilayah_id');
    }

    /**
     * Memeriksa apakah wilayah masih direferensikan oleh entitas lain.
     * Digunakan untuk proteksi hapus (pencegahan orphan deletion).
     */
    public function isReferenced(): bool
    {
        return $this->faskes()->exists();
    }
}

