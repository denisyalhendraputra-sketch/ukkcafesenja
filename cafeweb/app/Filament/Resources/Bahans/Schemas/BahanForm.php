<?php

namespace App\Filament\Resources\Bahans\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class BahanForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('nama_bahan')
                    ->label('Nama Bahan')
                    ->required()
                    ->maxLength(255)
                    ->dehydrateStateUsing(fn ($state) => trim($state)),

                TextInput::make('kode_supplier')
                    ->label('Kode Supplier')
                    ->placeholder('Contoh: BHN-003')
                    ->maxLength(50)
                    ->dehydrateStateUsing(
                        fn ($state) => filled($state) ? trim($state) : null
                    ),

                Select::make('satuan')
                    ->label('Satuan Dasar')
                    ->options([
                        'g' => 'Gram (g)',
                        'ml' => 'Mililiter (ml)',
                        'pcs' => 'Pieces (pcs)',
                    ])
                    ->required(),

                TextInput::make('stok')
                    ->label('Stok Saat Ini')
                    ->numeric()
                    ->minValue(0)
                    ->step(0.001)
                    ->default(0)
                    ->suffix(fn ($get) => $get('satuan') ?? '')
                    ->required(),

                TextInput::make('batas_minimum')
                    ->label('Batas Minimum Stok')
                    ->numeric()
                    ->minValue(0)
                    ->step(0.001)
                    ->default(0)
                    ->suffix(fn ($get) => $get('satuan') ?? '')
                    ->required(),
            ]);
    }
}
