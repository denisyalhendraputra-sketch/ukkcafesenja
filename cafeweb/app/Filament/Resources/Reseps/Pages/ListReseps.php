<?php

namespace App\Filament\Resources\Reseps\Pages;

use App\Filament\Resources\Reseps\ResepResource;
use App\Services\Import\ImportResep;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Throwable;

class ListReseps extends ListRecords
{
    protected static string $resource = ResepResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah Resep'),

            Action::make('importResep')
                ->label('Import Resep')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('success')
                ->modalHeading('Import Data Resep')
                ->modalDescription(
                    'Pilih file CSV resep. Resep duplikat atau data yang tidak cocok akan dilewati.'
                )
                ->modalSubmitActionLabel('Import CSV')
                ->schema([
                    FileUpload::make('file')
                        ->label('File CSV Resep')
                        ->required()
                        ->acceptedFileTypes([
                            'text/csv',
                            'text/plain',
                            'application/vnd.ms-excel',
                        ])
                        ->rules(['mimes:csv,txt'])
                        ->storeFiles(false),
                ])
                ->action(function (array $data, ImportResep $importer) {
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
                            ->title('Hasil Import Resep')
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
                            ->title('Import Resep Gagal')
                            ->body($e->getMessage())
                            ->danger()
                            ->persistent()
                            ->send();
                    }
                }),
        ];
    }
}
