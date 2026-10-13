<?php

namespace App\Filament\Resources\PostContactClicks;

use App\Filament\Resources\PostContactClicks\Pages\ManagePostContactClicks;
use App\Filament\Resources\Posts\PostResource;
use App\Models\PostContactClick;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PostContactClickResource extends Resource
{
    protected static ?string $model = PostContactClick::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?string $navigationLabel = 'Contact leads';

    protected static ?string $modelLabel = 'Contact lead';

    protected static ?string $pluralModelLabel = 'Contact leads';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('clicker.name')
                    ->label('Interested user')
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query
                        ->whereHas('clicker', fn (Builder $users): Builder => $users
                            ->where('name', 'like', '%'.$search.'%'))),
                TextColumn::make('clicker.phone')
                    ->label('User phone')
                    ->searchable(),
                TextColumn::make('clicker.whatsapp_number')
                    ->label('User WhatsApp')
                    ->searchable(),
                TextColumn::make('clicker.email')
                    ->label('User email')
                    ->searchable(),
                TextColumn::make('publisher.name')
                    ->label('Publisher')
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query
                        ->whereHas('publisher', fn (Builder $users): Builder => $users
                            ->where('name', 'like', '%'.$search.'%'))),
                TextColumn::make('post.caption')
                    ->label('Post')
                    ->limit(90)
                    ->url(fn (PostContactClick $record): string => PostResource::getUrl('view', [
                        'record' => $record->post_id,
                    ]))
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query
                        ->whereHas('post', fn (Builder $posts): Builder => $posts
                            ->where('caption', 'like', '%'.$search.'%'))),
                TextColumn::make('created_at')
                    ->label('Contacted at')
                    ->dateTime('M j, Y H:i', 'Africa/Cairo')
                    ->sortable(),
            ])
            ->filters([
                Filter::make('created_at')
                    ->label('Contact date')
                    ->schema([
                        DatePicker::make('created_from')
                            ->label('From'),
                        DatePicker::make('created_until')
                            ->label('Until'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when(
                            $data['created_from'] ?? null,
                            fn (Builder $query, string $date): Builder => $query->whereDate('created_at', '>=', $date),
                        )
                        ->when(
                            $data['created_until'] ?? null,
                            fn (Builder $query, string $date): Builder => $query->whereDate('created_at', '<=', $date),
                        )),
                SelectFilter::make('publisher_id')
                    ->label('Publisher')
                    ->relationship('publisher', 'name')
                    ->searchable(),
                SelectFilter::make('clicker_id')
                    ->label('Interested user')
                    ->relationship('clicker', 'name')
                    ->searchable(),
                SelectFilter::make('post_id')
                    ->label('Post')
                    ->relationship('post', 'caption')
                    ->searchable(),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with([
            'clicker:id,name,email,phone,whatsapp_number',
            'publisher:id,name',
            'post:id,caption',
        ]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function getDefaultSlug(): string
    {
        return 'contact-leads';
    }

    public static function getPages(): array
    {
        return [
            'index' => ManagePostContactClicks::route('/'),
        ];
    }
}
