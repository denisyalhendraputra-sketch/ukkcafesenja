<?php

namespace App\Filament\Resources\Menus\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class MenuForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('nama_menu')
                    ->label('Nama Menu')
                    ->required()
                    ->maxLength(255),

                Textarea::make('deskripsi')
                    ->label('Deskripsi')
                    ->default(null)
                    ->columnSpanFull(),

                FileUpload::make('gambar')
                    ->label('Foto Menu')
                    ->image()
                    ->disk('public')
                    ->directory('menu')
                    ->visibility('public')
                    ->imageEditor()
                    ->maxSize(2048)
                    ->columnSpanFull(),

                TextInput::make('harga_jual')
                    ->label('Harga Jual')
                    ->numeric()
                    ->minValue(0)
                    ->prefix('Rp')
                    ->required(),

                Toggle::make('status_aktif')
                    ->label('Menu Aktif')
                    ->default(true)
                    ->required(),
            ]);
    }
}
