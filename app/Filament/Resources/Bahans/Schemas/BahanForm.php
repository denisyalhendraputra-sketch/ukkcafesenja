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
                    ->maxLength(255),

                Select::make('satuan')
                    ->label('Satuan')
                    ->options([
                        'g' => 'Gram (g)',
                        'ml' => 'Mililiter (ml)',
                        'pcs' => 'Pieces (pcs)',
                    ])
                    ->required(),

                TextInput::make('batas_minimum')
                    ->label('Batas Minimum Stok')
                    ->numeric()
                    ->default(0)
                    ->required(),
            ]);
    }
}
