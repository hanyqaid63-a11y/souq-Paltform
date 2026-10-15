<?php

namespace App\Filament\Resources\PlatformAdvertisements;

use App\Filament\Resources\PlatformAdvertisements\Pages\EditPlatformAdvertisement;
use App\Filament\Resources\PlatformAdvertisements\Pages\ListPlatformAdvertisements;
use App\Filament\Resources\PlatformAdvertisements\Schemas\PlatformAdvertisementForm;
use App\Filament\Resources\PlatformAdvertisements\Tables\PlatformAdvertisementsTable;
use App\Models\PlatformAdvertisement;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PlatformAdvertisementResource extends Resource
{
    protected static ?string $model = PlatformAdvertisement::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static ?string $navigationLabel = 'Platform advertisements';

    protected static ?string $modelLabel = 'Platform advertisement';

    protected static ?string $pluralModelLabel = 'Platform advertisements';

    protected static string|\UnitEnum|null $navigationGroup = 'Site content';

    public static function form(Schema $schema): Schema
    {
        return PlatformAdvertisementForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PlatformAdvertisementsTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereIn('side', ['left', 'right'])
            ->whereBetween('sort_order', [1, 3])
            ->orderBy('side')
            ->orderBy('sort_order');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return in_array($record->side, ['left', 'right'], true)
            && $record->sort_order >= 1
            && $record->sort_order <= 3;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPlatformAdvertisements::route('/'),
            'edit' => EditPlatformAdvertisement::route('/{record}/edit'),
        ];
    }
}
