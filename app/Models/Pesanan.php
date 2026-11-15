<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Pesanan extends Model
{
    protected $table = 'pesanan';

    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::creating(function (Pesanan $pesanan) {
            if (blank($pesanan->kode_antrean)) {
                $pesanan->kode_antrean = self::buatKodeAntrean();
            }
        });
    }

    public static function buatKodeAntrean(): string
    {
        do {
            $kode = 'KS-' . Str::upper(Str::random(7));
        } while (self::where('kode_antrean', $kode)->exists());

        return $kode;
    }

    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pelanggan_id');
    }

    public function kasir(): BelongsTo
    {
        return $this->belongsTo(User::class, 'kasir_id');
    }

    public function detailPesanan(): HasMany
    {
        return $this->hasMany(DetailPesanan::class, 'pesanan_id');
    }
}
