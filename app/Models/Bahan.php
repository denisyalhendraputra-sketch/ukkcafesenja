<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bahan extends Model
{
    protected $table = 'ingredients';

    protected $guarded = ['id'];

    public function resep(): HasMany
    {
        return $this->hasMany(Resep::class, 'bahan_id');
    }

    public function stokMasuk(): HasMany
    {
        return $this->hasMany(StokMasuk::class, 'bahan_id');
    }

    public function detailPemakaian(): HasMany
    {
        return $this->hasMany(DetailPemakaianBahan::class, 'bahan_id');
    }
}