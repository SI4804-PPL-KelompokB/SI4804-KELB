<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DrugCategory extends Model
{
    protected $fillable = ['name'];

    public function obat(): HasMany
    {
        return $this->hasMany(Obat::class, 'kategori_id');
    }

    public function drugs(): HasMany
    {
        return $this->obat();
    }
}
