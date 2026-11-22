<?php

namespace App\Filament\Resources\Menus\Pages;

use App\Filament\Resources\Menus\MenuResource;
use App\Services\Import\ImportMenu;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Throwable;

class ListMenus extends ListRecords
{
    protected static string $resource = MenuResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),

            Action::make('importMenu')
                ->label('Import Menu')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('success')
                ->modalHeading('Import Data Menu')
                ->modalDescription(
                    'Pilih file CSV menu. Menu duplikat akan dilewati dan data tidak valid akan dicatat sebagai gagal.'
                )
                ->modalSubmitActionLabel('Import CSV')
                ->schema([
                    FileUpload::make('file')
                        ->label('File CSV Menu')
                        ->required()
                        ->acceptedFileTypes([
                            'text/csv',
                            'text/plain',
                            'application/vnd.ms-excel',
                        ])
                        ->rules(['mimes:csv,txt'])
                        ->storeFiles(false),
                ])
                ->action(function (array $data, ImportMenu $importer) {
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
                            ->title('Hasil Import Menu')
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
                            ->title('Import Menu Gagal')
                            ->body($e->getMessage())
                            ->danger()
                            ->persistent()
                            ->send();
                    }
                }),
        ];
    }
}
