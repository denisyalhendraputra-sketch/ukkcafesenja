<?php

namespace App\Filament\Resources\Bahans\Tables;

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
                    ->label('Satuan')
                    ->badge(),

                TextColumn::make('stok')
                    ->label('Stok')
                    ->formatStateUsing(fn ($state) =>
                        rtrim(rtrim(number_format((float) $state, 3, ',', '.'), '0'), ',')
                    )
                    ->suffix(fn ($record) => ' ' . $record->satuan)
                    ->color(fn ($record) =>
                        $record->stok <= $record->batas_minimum
                            ? 'danger'
                            : 'success'
                    )
                    ->sortable(),

                TextColumn::make('batas_minimum')
                    ->label('Batas Minimum')
                    ->formatStateUsing(fn ($state) =>
                        rtrim(rtrim(number_format((float) $state, 3, ',', '.'), '0'), ',')
                    )
                    ->suffix(fn ($record) => ' ' . $record->satuan)
                    ->sortable(),

                TextColumn::make('harga_per_satuan')
                    ->label('Harga per Satuan')
                    ->money('IDR'),

                TextColumn::make('harga_diperbarui_pada')
                    ->label('Terakhir Diperbarui')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('-')
                    ->sortable(),
            ])
            ->filters([])
            ->recordActions([
                EditAction::make()
                    ->label('Edit'),
            ])
            ->toolbarActions([]);
    }
}
