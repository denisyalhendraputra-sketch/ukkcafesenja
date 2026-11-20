<?php

namespace App\Filament\Resources\Reseps\Tables;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ResepsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                Split::make([
                    ImageColumn::make('menu.gambar')
                        ->label('Foto Menu')
                        ->disk('public')
                        ->size(80)
                        ->square()
                        ->width('90px')
                        ->grow(false),

                    Stack::make([
                        TextColumn::make('menu.nama_menu')
                            ->label('Nama Menu')
                            ->weight('bold')
                            ->size('lg')
                            ->searchable(),

                        TextColumn::make('jumlah_bahan')
                            ->label('Jumlah Bahan')
                            ->state(fn ($record) =>
                                $record->menu?->resep->count() ?? 0
                            )
                            ->suffix(' bahan')
                            ->color('gray'),

                        TextColumn::make('daftar_bahan')
                            ->label('Komposisi Bahan')
                            ->state(fn ($record) =>
                                $record->menu?->resep
                                    ->map(function ($resep) {
                                        $takaran = number_format(
                                            (float) $resep->takaran,
                                            3,
                                            ',',
                                            '.'
                                        );

                                        $takaran = rtrim(
                                            rtrim($takaran, '0'),
                                            ','
                                        );

                                        return $resep->bahan?->nama_bahan
                                            . ' '
                                            . $takaran
                                            . ' '
                                            . ($resep->bahan?->satuan ?? '');
                                    })
                                    ->toArray() ?? []
                            )
                            ->listWithLineBreaks()
                            ->bulleted()
                            ->wrap()
                            ->grow(),
                    ])
                        ->space(1)
                        ->grow(),
                ])
                    ->from('sm'),
            ])
            ->filters([])
            ->recordActions([
                EditAction::make()
                    ->label('Edit'),

                DeleteAction::make()
                    ->label('Hapus')
                    ->requiresConfirmation()
                    ->modalHeading('Hapus Resep Menu')
                    ->modalDescription(
                        'Seluruh komposisi bahan untuk menu ini akan dihapus.'
                    )
                    ->using(fn ($record) =>
                        $record->menu->resep()->delete()
                    ),
            ])
            ->toolbarActions([])
            ->defaultPaginationPageOption(12)
            ->paginationPageOptions([12, 24, 48]);
    }
}
