<?php

namespace App\Filament\Resources\StokMasuks\Pages;

use App\Filament\Resources\StokMasuks\StokMasukResource;
use App\Models\Bahan;
use App\Models\StokMasuk;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreateStokMasuk extends CreateRecord
{
    protected static string $resource = StokMasukResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return DB::transaction(function () use ($data) {

            $bahan = Bahan::query()
                ->lockForUpdate()
                ->findOrFail($data['bahan_id']);

            $stokMasuk = StokMasuk::create($data);

            $bahan->increment('stok', $data['jumlah'], [
                'harga_per_satuan' => $data['harga_per_satuan'],
                'harga_diperbarui_pada' => now(),
            ]);

            return $stokMasuk;
        });
    }
}
