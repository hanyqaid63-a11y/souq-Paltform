<?php

namespace App\Filament\Resources\ContentReports;

use App\Actions\ReviewContentReport;
use App\Enums\CommentStatus;
use App\Enums\ContentReportAction;
use App\Enums\ContentReportStatus;
use App\Enums\PostStatus;
use App\Filament\Resources\ContentReports\Pages\ManageContentReports;
use App\Models\Admin;
use App\Models\Comment;
use App\Models\ContentReport;
use App\Models\Post;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ContentReportResource extends Resource
{
    protected static ?string $model = ContentReport::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFlag;

    protected static ?string $navigationLabel = 'Reports';

    protected static ?string $modelLabel = 'Report';

    protected static ?string $pluralModelLabel = 'Reports';

    protected static string|\UnitEnum|null $navigationGroup = 'Moderation';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('reportable_type')
                    ->label('Target')
                    ->formatStateUsing(fn (string $state): string => $state === Post::class ? 'Post' : 'Comment'),
                TextColumn::make('reportable_id')
                    ->label('Target ID')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('reported_content')
                    ->label('Reported content')
                    ->wrap()
                    ->grow()
                    ->lineClamp(4)
                    ->tooltip(fn (ContentReport $record): string => $record->reported_content)
                    ->searchable(),
                TextColumn::make('reason')
                    ->label('Report reason')
                    ->wrap()
                    ->lineClamp(3)
                    ->tooltip(fn (ContentReport $record): string => $record->reason)
                    ->searchable(),
                TextColumn::make('reporter.name')
                    ->label('Reported by')
                    ->description(fn (ContentReport $record): ?string => self::userContactDetails($record->reporter))
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query
                        ->whereHas('reporter', fn (Builder $reporters): Builder => $reporters
                            ->where('name', 'like', '%'.$search.'%'))),
                TextColumn::make('reported_user_name')
                    ->label('Content owner')
                    ->description(fn (ContentReport $record): ?string => self::userContactDetails($record->reportedUser))
                    ->searchable(),
                TextColumn::make('status')
                    ->state(fn (ContentReport $record): string => $record->status->value)
                    ->formatStateUsing(fn (string $state): string => ucfirst($state))
                    ->badge()
                    ->color(fn (string $state): string => match (ContentReportStatus::from($state)) {
                        ContentReportStatus::Pending => 'warning',
                        ContentReportStatus::Accepted => 'success',
                        ContentReportStatus::Rejected => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('created_at')->label('Submitted')->dateTime('M j, Y H:i')->sortable(),
                TextColumn::make('reviewer.name')
                    ->label('Reviewed by')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('moderation_action')
                    ->label('Action taken')
                    ->formatStateUsing(fn (?string $state): string => ContentReportAction::tryFrom($state ?? '')?->label() ?? 'Not reviewed')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('review_note')
                    ->label('Review note')
                    ->wrap()
                    ->lineClamp(2)
                    ->tooltip(fn (ContentReport $record): ?string => $record->review_note)
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        ContentReportStatus::Pending->value => 'Pending',
                        ContentReportStatus::Accepted->value => 'Accepted',
                        ContentReportStatus::Rejected->value => 'Rejected',
                    ])
                    ->default(ContentReportStatus::Pending->value),
            ])
            ->recordActions([
                Action::make('review')
                    ->label('Review')
                    ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                    ->visible(fn (ContentReport $record): bool => $record->status === ContentReportStatus::Pending)
                    ->authorize(fn (): bool => auth('admin')->user() instanceof Admin)
                    ->schema([
                        Select::make('decision')
                            ->label('Decision')
                            ->options([
                                ContentReportStatus::Accepted->value => 'Accept report',
                                ContentReportStatus::Rejected->value => 'Reject report',
                            ])
                            ->live()
                            ->afterStateUpdated(function (Set $set, ?string $state): void {
                                if ($state === ContentReportStatus::Rejected->value) {
                                    $set('moderation_action', ContentReportAction::None->value);
                                }
                            })
                            ->required(),
                        Select::make('moderation_action')
                            ->label('Additional moderation action')
                            ->options(fn (Get $get, ContentReport $record): array => $get('decision') === ContentReportStatus::Rejected->value
                                ? [ContentReportAction::None->value => ContentReportAction::None->label()]
                                : self::moderationActionOptions($record))
                            ->default(ContentReportAction::None->value)
                            ->live()
                            ->required(),
                        Toggle::make('issue_strike')
                            ->label('Issue a strike if removing this comment')
                            ->default(true)
                            ->inline()
                            ->visible(fn (Get $get, ContentReport $record): bool => $record->reportable_type === Comment::class
                                && self::removesContent($get)),
                        Textarea::make('block_reason')
                            ->label('Account block reason')
                            ->required(fn (Get $get): bool => self::blocksAccount($get))
                            ->maxLength(500)
                            ->visible(fn (Get $get): bool => self::blocksAccount($get)),
                        Textarea::make('review_note')
                            ->label('Review note')
                            ->required()
                            ->maxLength(2000),
                    ])
                    ->successNotificationTitle('Report reviewed')
                    ->action(fn (
                        ContentReport $record,
                        array $data,
                        ReviewContentReport $reviewContentReport,
                    ): ContentReport => $reviewContentReport->handle(
                        self::currentAdmin(),
                        $record,
                        ContentReportStatus::from($data['decision']),
                        $data['review_note'],
                        ContentReportAction::from($data['moderation_action']),
                        (bool) ($data['issue_strike'] ?? true),
                        $data['block_reason'] ?? null,
                    )),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with([
                'reporter:id,name,email,phone',
                'reportedUser:id,name,email,phone',
                'reviewer:id,name',
                'reportable' => fn (MorphTo $morphTo) => $morphTo->morphWith([
                    Post::class => ['user:id,name,email,phone'],
                    Comment::class => ['user:id,name,email,phone'],
                ]),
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

    public static function getNavigationBadge(): ?string
    {
        $pendingReports = ContentReport::query()
            ->where('status', ContentReportStatus::Pending->value)
            ->count();

        return $pendingReports > 0 ? (string) $pendingReports : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'warning';
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageContentReports::route('/'),
        ];
    }

    private static function currentAdmin(): Admin
    {
        $admin = auth('admin')->user();
        abort_unless($admin instanceof Admin, 403);

        return $admin;
    }

    /**
     * @return array<string, string>
     */
    private static function moderationActionOptions(ContentReport $report): array
    {
        $options = [
            ContentReportAction::None->value => ContentReportAction::None->label(),
        ];
        $canRemoveContent = match ($report->reportable_type) {
            Post::class => $report->reportable instanceof Post && $report->reportable->status === PostStatus::Published,
            Comment::class => $report->reportable instanceof Comment && $report->reportable->status === CommentStatus::Visible,
            default => false,
        };
        $canBlockAccount = $report->reportedUser instanceof User && ! $report->reportedUser->isBlocked();

        if ($canRemoveContent) {
            $options[ContentReportAction::RemoveContent->value] = ContentReportAction::RemoveContent->label();
        }

        if ($canBlockAccount) {
            $options[ContentReportAction::BlockAccount->value] = ContentReportAction::BlockAccount->label();
        }

        if ($canRemoveContent && $canBlockAccount) {
            $options[ContentReportAction::RemoveContentAndBlockAccount->value] = ContentReportAction::RemoveContentAndBlockAccount->label();
        }

        return $options;
    }

    private static function removesContent(Get $get): bool
    {
        return in_array($get('moderation_action'), [
            ContentReportAction::RemoveContent->value,
            ContentReportAction::RemoveContentAndBlockAccount->value,
        ], true);
    }

    private static function blocksAccount(Get $get): bool
    {
        return in_array($get('moderation_action'), [
            ContentReportAction::BlockAccount->value,
            ContentReportAction::RemoveContentAndBlockAccount->value,
        ], true);
    }

    private static function userContactDetails(?User $user): ?string
    {
        if (! $user instanceof User) {
            return null;
        }

        return implode(' · ', array_filter([$user->email, $user->phone]));
    }
}
