<?php

namespace App\Filament\Resources\Reseps;

use App\Filament\Resources\Reseps\Pages\CreateResep;
use App\Filament\Resources\Reseps\Pages\EditResep;
use App\Filament\Resources\Reseps\Pages\ListReseps;
use App\Filament\Resources\Reseps\Schemas\ResepForm;
use App\Filament\Resources\Reseps\Tables\ResepsTable;
use App\Models\Resep;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ResepResource extends Resource
{
    protected static bool $shouldRegisterNavigation = true;

    protected static ?string $model = Resep::class;

    protected static string|BackedEnum|null $navigationIcon =
        Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'menu_id';

    public static function form(Schema $schema): Schema
    {
        return ResepForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ResepsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        $model = static::getModel();

        return parent::getEloquentQuery()
            ->whereIn(
                'id',
                $model::query()
                    ->selectRaw('MIN(id)')
                    ->groupBy('menu_id')
            )
            ->with(['menu.resep.bahan']);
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
            'index' => ListReseps::route('/'),
            'create' => CreateResep::route('/create'),
            'edit' => EditResep::route('/{record}/edit'),
        ];
    }
}
