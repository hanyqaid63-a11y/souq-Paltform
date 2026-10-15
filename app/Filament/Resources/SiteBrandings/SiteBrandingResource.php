<?php

namespace App\Filament\Resources\SiteBrandings;

use App\Filament\Resources\SiteBrandings\Pages\EditSiteBranding;
use App\Filament\Resources\SiteBrandings\Pages\ListSiteBrandings;
use App\Filament\Resources\SiteBrandings\Schemas\SiteBrandingForm;
use App\Filament\Resources\SiteBrandings\Tables\SiteBrandingsTable;
use App\Models\SiteBranding;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class SiteBrandingResource extends Resource
{
    protected static ?string $model = SiteBranding::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static ?string $navigationLabel = 'Site logo';

    protected static ?string $modelLabel = 'Site logo';

    protected static ?string $pluralModelLabel = 'Site logo';

    protected static string|\UnitEnum|null $navigationGroup = 'Site content';

    public static function form(Schema $schema): Schema
    {
        return SiteBrandingForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SiteBrandingsTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereKey(1);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return (int) $record->getKey() === 1;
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
            'index' => ListSiteBrandings::route('/'),
            'edit' => EditSiteBranding::route('/{record}/edit'),
        ];
    }
}
