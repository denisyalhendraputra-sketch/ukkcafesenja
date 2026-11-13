<?php

namespace App\Filament\Resources\Bahans\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class BahansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nama_bahan')
                    ->label('Nama Bahan')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('satuan')
                    ->label('Satuan'),

                TextColumn::make('stok')
                    ->label('Stok')
                    ->numeric(decimalPlaces: 3),

                TextColumn::make('batas_minimum')
                    ->label('Batas Minimum')
                    ->numeric(decimalPlaces: 3),

                TextColumn::make('harga_per_satuan')
                    ->label('Harga per Satuan')
                    ->money('IDR'),

                TextColumn::make('tanggal_pembaruan_harga')
                    ->label('Terakhir Diperbarui')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('-'),
            ])
            ->filters([])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
