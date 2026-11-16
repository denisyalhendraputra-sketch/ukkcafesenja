<?php

namespace App\Filament\Resources\Bahans\Pages;

use App\Filament\Resources\Bahans\BahanResource;
use App\Services\SupplierService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListBahans extends ListRecords
{
    protected static string $resource = BahanResource::class;

    public ?array $hasilSupplier = null;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('updateHargaSupplier')
                ->label('Update Harga Supplier')
                ->icon('heroicon-o-arrow-path')
                ->color('info')
                ->requiresConfirmation()
                ->modalHeading('Update Harga Supplier')
                ->modalDescription(
                    'Sistem akan mengambil harga terbaru dari layanan Supplier. Harga bahan yang tidak cocok akan tetap menggunakan harga tersimpan.'
                )
                ->modalSubmitActionLabel('Ya, Update Harga')
                ->action(function (SupplierService $supplier) {
                    $this->hasilSupplier = $supplier->perbaruiHarga();

                    $this->replaceMountedAction('hasilHargaSupplier');
                }),

            Action::make('hasilHargaSupplier')
                ->label('Hasil Update Supplier')
                ->modalHeading('Hasil Pembaruan Harga Supplier')
                ->modalContent(fn () => view(
                    'filament.components.supplier-result',
                    ['hasil' => $this->hasilSupplier]
                ))
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Tutup')
                ->extraAttributes([
                    'style' => 'display: none !important;',
                ]),

            CreateAction::make(),
        ];
    }
}
