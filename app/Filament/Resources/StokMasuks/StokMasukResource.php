<?php

namespace App\Filament\Resources\StokMasuks;

use App\Filament\Resources\StokMasuks\Pages\EditStokMasuk;
use App\Filament\Resources\StokMasuks\Pages\CreateStokMasuk;
use App\Filament\Resources\StokMasuks\Pages\ListStokMasuks;
use App\Filament\Resources\StokMasuks\Schemas\StokMasukForm;
use App\Filament\Resources\StokMasuks\Tables\StokMasuksTable;
use App\Models\StokMasuk;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class StokMasukResource extends Resource
{
    protected static ?string $model = StokMasuk::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $navigationLabel = 'Stok Masuk';

    protected static ?string $recordTitleAttribute = 'tanggal_masuk';

    public static function form(Schema $schema): Schema
    {
        return StokMasukForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return StokMasuksTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }
    public static function canViewAny(): bool
    {
        return auth()->user()?->role === 'manager';
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->role === 'manager';
    }

    public static function canEdit(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return auth()->user()?->role === 'manager';
    }

    public static function getPages(): array
    {
    return [
        'index' => ListStokMasuks::route('/'),
        'create' => CreateStokMasuk::route('/create'),
        'edit' => EditStokMasuk::route('/{record}/edit'),
    ];
    }
}
