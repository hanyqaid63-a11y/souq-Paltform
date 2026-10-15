<?php

namespace App\Filament\Resources\Comments;

use App\Enums\CommentStatus;
use App\Filament\Resources\Comments\Actions\CommentActions;
use App\Filament\Resources\Comments\Pages\ManageComments;
use App\Filament\Resources\Comments\Pages\ViewComment;
use App\Filament\Resources\Posts\PostResource;
use App\Models\Comment;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CommentResource extends Resource
{
    protected static ?string $model = Comment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?string $navigationLabel = 'Comments';

    protected static ?string $modelLabel = 'Comment';

    protected static ?string $pluralModelLabel = 'Comments';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Comment')
                    ->schema([
                        TextEntry::make('body')->label('Full comment')->columnSpanFull(),
                        TextEntry::make('status')->badge(),
                        TextEntry::make('created_at')->dateTime('M j, Y H:i'),
                    ])
                    ->columns(2),
                Section::make('Commenter')
                    ->schema([
                        TextEntry::make('user.name')->label('Name'),
                        TextEntry::make('user.email')->label('Email'),
                        TextEntry::make('user.phone')->label('Phone')->placeholder('-'),
                    ])
                    ->columns(2),
                Section::make('Post')
                    ->schema([
                        TextEntry::make('post.caption')
                            ->label('Post')
                            ->url(fn (Comment $record): string => PostResource::getUrl('view', ['record' => $record->post_id]))
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.name')
                    ->label('Commenter')
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query
                        ->whereHas('user', fn (Builder $users): Builder => $users->where('name', 'like', '%'.$search.'%'))),
                TextColumn::make('post.caption')
                    ->label('Post')
                    ->limit(80)
                    ->url(fn (Comment $record): string => PostResource::getUrl('view', ['record' => $record->post_id]))
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query
                        ->whereHas('post', fn (Builder $posts): Builder => $posts->where('caption', 'like', '%'.$search.'%'))),
                TextColumn::make('body')->label('Comment')->limit(120)->searchable(),
                TextColumn::make('status')
                    ->state(fn (Comment $record): string => $record->status->value)
                    ->formatStateUsing(fn (string $state): string => ucfirst($state))
                    ->badge()
                    ->color(fn (string $state): string => $state === CommentStatus::Visible->value ? 'success' : 'danger')
                    ->sortable(),
                TextColumn::make('created_at')->label('Submitted')->dateTime('M j, Y H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    CommentStatus::Visible->value => 'Visible',
                    CommentStatus::Removed->value => 'Removed',
                ]),
                Filter::make('created_at')
                    ->schema([
                        DatePicker::make('created_from')->label('From'),
                        DatePicker::make('created_until')->label('Until'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['created_from'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('created_at', '>=', $date))
                        ->when($data['created_until'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('created_at', '<=', $date))),
                SelectFilter::make('user_id')->label('Commenter')->relationship('user', 'name')->searchable(),
                SelectFilter::make('post_id')->label('Post')->relationship('post', 'caption')->searchable(),
            ])
            ->recordActions([
                Action::make('view')
                    ->label('View')
                    ->url(fn (Comment $record): string => self::getUrl('view', ['record' => $record]))
                    ->authorize(fn (Comment $record): bool => auth('admin')->user()?->can('view', $record) ?? false),
                CommentActions::remove(),
                CommentActions::restore(),
                CommentActions::permanentlyDelete(),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with([
            'user:id,name,email,phone,avatar_path',
            'post:id,user_id,caption',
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

    public static function getPages(): array
    {
        return [
            'index' => ManageComments::route('/'),
            'view' => ViewComment::route('/{record}'),
        ];
    }
}
