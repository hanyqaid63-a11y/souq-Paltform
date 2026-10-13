<?php

namespace App\Filament\Resources\Posts\Schemas;

use App\Models\PostImage;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PostInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Post')
                    ->schema([
                        TextEntry::make('caption')
                            ->label('Full caption')
                            ->columnSpanFull(),
                        TextEntry::make('user.name')
                            ->label('Author'),
                        TextEntry::make('user_id')
                            ->label('Author ID'),
                        TextEntry::make('status')
                            ->label('Status')
                            ->badge()
                            ->formatStateUsing(fn ($state): string => $state->label()),
                        TextEntry::make('created_at')
                            ->label('Submitted')
                            ->dateTime('M j, Y H:i'),
                        TextEntry::make('rejection_reason')
                            ->label('Review reason')
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
                Section::make('Images')
                    ->schema([
                        RepeatableEntry::make('images')
                            ->label('')
                            ->schema([
                                ImageEntry::make('authorized_image')
                                    ->label('Processed image')
                                    ->state(fn (PostImage $record): string => route(
                                        'supervisor.posts.images.show',
                                        $record,
                                    ))
                                    ->imageHeight(420)
                                    ->columnSpanFull(),
                                TextEntry::make('dimensions')
                                    ->label('Dimensions')
                                    ->state(fn (PostImage $record): string => $record->width.' × '.$record->height),
                                TextEntry::make('size_bytes')
                                    ->label('Processed size')
                                    ->formatStateUsing(fn (int $state): string => number_format($state).' bytes'),
                            ])
                            ->columns(2),
                    ]),
            ]);
    }
}
