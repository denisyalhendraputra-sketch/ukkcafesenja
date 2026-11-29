<?php

namespace App\Filament\Resources\StokMasuks\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Actions\EditAction;
class StokMasuksTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('bahan.nama_bahan')
                    ->label('Nama Bahan')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('jumlah')
                    ->label('Jumlah Masuk')
                    ->formatStateUsing(fn ($state) =>
                        rtrim(rtrim(number_format((float) $state, 3, ',', '.'), '0'), ',')
                    )
                    ->suffix(fn ($record) => ' ' . ($record->bahan?->satuan ?? ''))
                    ->sortable(),

                TextColumn::make('harga_per_satuan')
                    ->label('Harga per Satuan')
                    ->money('IDR')
                    ->sortable(),

                TextColumn::make('nama_pemasok')
                    ->label('Nama Pemasok')
                    ->searchable()
                    ->placeholder('-'),

                TextColumn::make('tanggal_masuk')
                    ->label('Tanggal Masuk')
                    ->date('d/m/Y')
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Dicatat Pada')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([])
            ->recordActions([
                EditAction::make()
                    ->label('Edit'),
            ])
            ->toolbarActions([]);
    }
}
