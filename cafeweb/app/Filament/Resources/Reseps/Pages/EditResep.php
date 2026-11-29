<?php

namespace App\Filament\Resources\Reseps\Pages;

use App\Filament\Resources\Reseps\ResepResource;
use App\Models\Resep;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;


class EditResep extends EditRecord
{
    protected static string $resource = ResepResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['komposisi_bahan'] = $this->record
            ->menu
            ->resep()
            ->get()
            ->map(fn ($resep) => [
                'bahan_id' => $resep->bahan_id,
                'takaran' => $resep->takaran,
            ])
            ->toArray();

        return $data;
    }

    protected function handleRecordUpdate(
        Model $record,
        array $data
    ): Model {
        return DB::transaction(function () use ($record, $data) {
            $menuId = $data['menu_id'];
            $menuLamaId = $record->menu_id;
            $komposisiBahan = $data['komposisi_bahan'];

            // Cegah resep ganda pada menu tujuan.
            if (
                $menuId != $menuLamaId &&
                Resep::where('menu_id', $menuId)->exists()
            ) {
                throw ValidationException::withMessages([
                    'data.menu_id' => 'Menu tersebut sudah memiliki resep.',
                ]);
            }

            // Hapus seluruh komposisi resep lama.
            Resep::where('menu_id', $menuLamaId)->delete();

            // Simpan seluruh komposisi baru.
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

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->label('Hapus Resep')
                ->requiresConfirmation()
                ->modalHeading('Hapus Resep Menu')
                ->modalDescription(
                    'Seluruh komposisi bahan untuk menu ini akan dihapus.'
                )
                ->using(fn ($record) =>
                    $record->menu->resep()->delete()
                ),
        ];
    }
}
