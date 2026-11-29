<?php

namespace App\Filament\Resources\StokMasuks\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Actions\EditAction;

class StokMasukForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('bahan_id')
                    ->label('Nama Bahan')
                    ->relationship('bahan', 'nama_bahan')
                    ->getOptionLabelFromRecordUsing(
                        fn ($record) => $record->nama_bahan . ' (' . $record->satuan . ')'
                    )
                    ->searchable()
                    ->preload()
                    ->required(),

                TextInput::make('jumlah')
                    ->label('Jumlah Stok Masuk')
                    ->numeric()
                    ->minValue(0.001)
                    ->step(0.001)
                    ->required(),

                TextInput::make('harga_per_satuan')
                    ->label('Harga Beli per Satuan')
                    ->numeric()
                    ->minValue(0)
                    ->prefix('Rp')
                    ->required(),

                TextInput::make('nama_pemasok')
                    ->label('Nama Pemasok')
                    ->maxLength(255)
                    ->default(null),

                DatePicker::make('tanggal_masuk')
                    ->label('Tanggal Masuk')
                    ->default(now())
                    ->required(),
            ]);
    }
}
