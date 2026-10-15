<?php

namespace App\Filament\Resources\Posts\Tables;

use App\Actions\PermanentlyDeleteContent;
use App\Actions\ReviewPost;
use App\Enums\PostStatus;
use App\Filament\Resources\Posts\PostResource;
use App\Models\Admin;
use App\Models\Post;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PostsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('thumbnail')
                    ->label('Image')
                    ->state(fn (Post $record): ?string => $record->images->first()
                        ? route('supervisor.posts.images.show', $record->images->first())
                        : null)
                    ->imageSize(56),
                TextColumn::make('user.name')
                    ->label('Author')
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query
                        ->whereHas('user', fn (Builder $userQuery): Builder => $userQuery
                            ->where('name', 'like', '%'.$search.'%'))),
                TextColumn::make('caption')
                    ->label('Caption')
                    ->limit(100)
                    ->searchable(),
                TextColumn::make('images_count')
                    ->label('Images')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('contact_clicks_count')
                    ->label('Contact clicks')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('unique_contact_users_count')
                    ->label('Unique interested users')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('visible_comments_count')
                    ->label('Comments')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->state(fn (Post $record): string => $record->status->value)
                    ->formatStateUsing(fn (string $state): string => PostStatus::from($state)->label())
                    ->badge()
                    ->color(fn (string $state): string => match (PostStatus::from($state)) {
                        PostStatus::Pending => 'warning',
                        PostStatus::Published => 'success',
                        PostStatus::Rejected, PostStatus::Removed => 'danger',
                    })
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Submitted')
                    ->dateTime('M j, Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        PostStatus::Pending->value => 'Pending',
                        PostStatus::Published->value => 'Published',
                        PostStatus::Rejected->value => 'Rejected',
                        PostStatus::Removed->value => 'Removed',
                    ])
                    ->default(PostStatus::Pending->value),
                Filter::make('older_than_week')
                    ->label('Older than one week')
                    ->query(fn (Builder $query): Builder => $query->where('created_at', '<', now()->subWeek())),
            ])
            ->defaultSort('created_at', 'asc')
            ->recordActions([
                Action::make('view')
                    ->label('View')
                    ->url(fn (Post $record): string => PostResource::getUrl('view', ['record' => $record]))
                    ->authorize(fn (Post $record): bool => auth('admin')->user()?->can('view', $record) ?? false),
                Action::make('approve')
                    ->label('Approve')
                    ->color('success')
                    ->icon(Heroicon::CheckCircle)
                    ->requiresConfirmation()
                    ->visible(fn (Post $record): bool => $record->status === PostStatus::Pending)
                    ->authorize(fn (Post $record): bool => auth('admin')->user()?->can('approve', $record) ?? false)
                    ->successNotificationTitle('Post approved')
                    ->action(fn (Post $record, ReviewPost $reviewPost): Post => $reviewPost->handle(
                        self::currentAdmin(),
                        $record,
                        PostStatus::Published,
                    )),
                Action::make('reject')
                    ->label('Reject')
                    ->color('danger')
                    ->icon(Heroicon::XCircle)
                    ->requiresConfirmation()
                    ->visible(fn (Post $record): bool => $record->status === PostStatus::Pending)
                    ->authorize(fn (Post $record): bool => auth('admin')->user()?->can('reject', $record) ?? false)
                    ->schema([
                        Textarea::make('reason')
                            ->label('Rejection reason')
                            ->required()
                            ->maxLength(2000),
                    ])
                    ->successNotificationTitle('Post rejected')
                    ->action(fn (Post $record, array $data, ReviewPost $reviewPost): Post => $reviewPost->handle(
                        self::currentAdmin(),
                        $record,
                        PostStatus::Rejected,
                        $data['reason'],
                    )),
                Action::make('remove')
                    ->label('Remove')
                    ->color('danger')
                    ->icon(Heroicon::XCircle)
                    ->requiresConfirmation()
                    ->visible(fn (Post $record): bool => $record->status === PostStatus::Published)
                    ->authorize(fn (Post $record): bool => auth('admin')->user()?->can('remove', $record) ?? false)
                    ->schema([
                        Textarea::make('reason')
                            ->label('Removal reason')
                            ->required()
                            ->maxLength(2000),
                    ])
                    ->successNotificationTitle('Post removed')
                    ->action(fn (Post $record, array $data, ReviewPost $reviewPost): Post => $reviewPost->handle(
                        self::currentAdmin(),
                        $record,
                        PostStatus::Removed,
                        $data['reason'],
                    )),
                Action::make('permanently_delete')
                    ->label('Delete permanently')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->authorize(fn (Post $record): bool => auth('admin')->user()?->can('forceDelete', $record) ?? false)
                    ->successNotificationTitle('Post permanently deleted')
                    ->action(function (Post $record, PermanentlyDeleteContent $permanentlyDeleteContent): void {
                        $permanentlyDeleteContent->handle(self::currentAdmin(), $record);
                    }),
            ]);
    }

    private static function currentAdmin(): Admin
    {
        $admin = auth('admin')->user();
        abort_unless($admin instanceof Admin, 403);

        return $admin;
    }
}
