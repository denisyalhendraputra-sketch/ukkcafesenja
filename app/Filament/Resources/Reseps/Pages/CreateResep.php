<?php

namespace App\Filament\Resources\Reseps\Pages;

use App\Filament\Resources\Reseps\ResepResource;
use App\Models\Resep;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreateResep extends CreateRecord
{
    protected static string $resource = ResepResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return DB::transaction(function () use ($data) {
            $menuId = $data['menu_id'];
            $komposisiBahan = $data['komposisi_bahan'];

            $resepPertama = null;

            foreach ($komposisiBahan as $komposisi) {
                $resep = Resep::create([
                    'menu_id' => $menuId,
                    'bahan_id' => $komposisi['bahan_id'],
                    'takaran' => $komposisi['takaran'],
                ]);

                $resepPertama ??= $resep;
            }

            return $resepPertama;
        });
    }
}
