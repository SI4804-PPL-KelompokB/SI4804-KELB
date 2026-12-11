<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Obat extends Model
{
    use HasFactory;

    protected $table = 'obat';

    protected $fillable = [
        'kategori_id',
        'nama_obat',
        'satuan',
        'komposisi',
    ];

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(DrugCategory::class, 'kategori_id');
    }

    public function penawaranItem(): HasMany
    {
        return $this->hasMany(PenawaranItem::class, 'obat_id');
    }

    public function stok(): HasMany
    {
        return $this->hasMany(Stok::class, 'obat_id');
    }
}
