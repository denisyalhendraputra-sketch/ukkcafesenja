<?php

namespace App\Filament\Resources\Reseps\Schemas;

use App\Models\Resep;
use App\Models\Bahan;
use App\Models\Menu;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;

class ResepForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('menu_id')
                    ->label('Pilih Menu')
                    ->options(function (?Resep $record) {
                        return Menu::query()
                            ->where(function ($query) use ($record) {
                                $query->whereDoesntHave('resep');

                                if ($record) {
                                    $query->orWhere('id', $record->menu_id);
                                }
                            })
                            ->pluck('nama_menu', 'id');
                    })
                    ->searchable()
                    ->preload()
                    ->live()
                    ->required(),
                Placeholder::make('preview_menu')
                    ->label('Foto Menu')
                    ->content(function (Get $get) {
                        $menu = Menu::find($get('menu_id'));

                        if (! $menu || ! $menu->gambar) {
                            return 'Foto menu belum tersedia.';
                        }

                        $url = Storage::disk('public')->url($menu->gambar);

                        return new HtmlString(
                            '<img src="' . e($url) . '"
                                style="width: 180px; height: 140px; object-fit: cover; border-radius: 12px;">'
                        );
                    })
                    ->visible(fn (Get $get) => filled($get('menu_id')))
                    ->columnSpanFull(),

                Repeater::make('komposisi_bahan')
                    ->label('Komposisi Bahan')
                    ->schema([
                        Select::make('bahan_id')
                            ->label('Nama Bahan')
                            ->options(Bahan::query()->pluck('nama_bahan', 'id'))
                            ->searchable()
                            ->preload()
                            ->live()
                            ->distinct()
                            ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                            ->required(),

                        TextInput::make('takaran')
                            ->label('Takaran per Porsi')
                            ->numeric()
                            ->minValue(0.001)
                            ->step(0.001)
                            ->suffix(fn (Get $get) =>
                                Bahan::find($get('bahan_id'))?->satuan
                            )
                            ->required(),
                    ])
                    ->columns(2)
                    ->defaultItems(1)
                    ->minItems(1)
                    ->addActionLabel('Tambah Bahan')
                    ->reorderable(false)
                    ->columnSpanFull(),
            ]);
    }
}
