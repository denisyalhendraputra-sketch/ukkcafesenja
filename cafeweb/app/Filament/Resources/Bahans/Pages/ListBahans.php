<?php

namespace App\Filament\Resources\Bahans\Pages;

use App\Filament\Resources\Bahans\BahanResource;
use App\Services\Import\ImportBahan;
use App\Services\SupplierService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Throwable;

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

            Action::make('importBahan')
                ->label('Import Bahan')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('success')
                ->modalHeading('Import Data Bahan')
                ->modalDescription(
                    'Pilih file CSV bahan. Data duplikat akan dilewati dan data tidak valid akan dicatat sebagai gagal.'
                )
                ->modalSubmitActionLabel('Import CSV')
                ->schema([
                    FileUpload::make('file')
                        ->label('File CSV Bahan')
                        ->required()
                        ->acceptedFileTypes([
                            'text/csv',
                            'text/plain',
                            'application/vnd.ms-excel',
                        ])
                        ->rules(['mimes:csv,txt'])
                        ->storeFiles(false),
                ])
                ->action(function (array $data, ImportBahan $importer) {
                    try {
                        $file = $data['file']->getRealPath();

                        $hasil = $importer->import($file);

                        $detail = array_slice($hasil['detail'], 0, 10);

                        $pesan = implode("\n", [
                            "Berhasil: {$hasil['berhasil']}",
                            "Dilewati: {$hasil['dilewati']}",
                            "Gagal: {$hasil['gagal']}",
                            ...$detail,
                        ]);

                        if (count($hasil['detail']) > 10) {
                            $pesan .= "\nDan " .
                                (count($hasil['detail']) - 10) .
                                " detail lainnya.";
                        }

                        $notifikasi = Notification::make()
                            ->title('Hasil Import Bahan')
                            ->body($pesan);

                        if ($hasil['gagal'] > 0) {
                            $notifikasi->warning();
                        } else {
                            $notifikasi->success();
                        }

                        $notifikasi->persistent()->send();

                        $this->resetTable();
                    } catch (Throwable $e) {
                        Notification::make()
                            ->title('Import Bahan Gagal')
                            ->body($e->getMessage())
                            ->danger()
                            ->persistent()
                            ->send();
                    }
                }),
        ];
    }
}
