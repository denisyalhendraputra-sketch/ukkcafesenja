<?php

namespace App\Filament\Resources\Pesanans\Schemas;

use App\Models\Menu;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PesananForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('nomor_meja')
                ->label('Nomor Meja')
                ->numeric()
                ->minValue(1)
                ->maxValue(10)
                ->required(),

            Select::make('metode_pembayaran')
                ->label('Metode Pembayaran')
                ->options([
                    'Tunai' => 'Tunai',
                    'QRIS' => 'QRIS',
                ])
                ->required(),

            Repeater::make('items')
                ->label('Daftar Menu')
                ->schema([
                    Select::make('menu_id')
                        ->label('Menu')
                        ->options(fn () => Menu::query()
                            ->where('status_aktif', true)
                            ->whereHas('resep')
                            ->orderBy('nama_menu')
                            ->pluck('nama_menu', 'id'))
                        ->searchable()
                        ->preload()
                        ->required(),

                    TextInput::make('jumlah')
                        ->label('Jumlah Porsi')
                        ->numeric()
                        ->integer()
                        ->minValue(1)
                        ->default(1)
                        ->required(),
                ])
                ->columns(2)
                ->minItems(1)
                ->defaultItems(1)
                ->addActionLabel('Tambah Menu')
                ->reorderable(false)
                ->required(),
        ]);
    }
}
