<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Menu extends Model
{
    protected $table = 'menu';

    protected $guarded = ['id'];

    public function resep(): HasMany
    {
        return $this->hasMany(Resep::class, 'menu_id');
    }

    public function detailPesanan(): HasMany
    {
        return $this->hasMany(DetailPesanan::class, 'menu_id');
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriMenu::class, 'kategori_menu_id');
    }

    public function getStokTersediaAttribute(): bool
    {
        $resep = $this->resep()->with('bahan')->get();

        if ($resep->isEmpty()) {
            return false;
        }

        foreach ($resep as $item) {
            if (! $item->bahan) {
                return false;
            }

            if ((float) $item->bahan->stok < (float) $item->takaran) {
                return false;
            }
        }

        return true;
    }
}
