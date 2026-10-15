<?php

namespace App\Filament\Resources\HomeBanners\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class HomeBannerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                FileUpload::make('image_path')
                    ->label('Banner image')
                    ->image()
                    ->imageEditor()
                    ->imageEditorAspectRatioOptions(['4:1'])
                    ->imageAspectRatio('4:1')
                    ->automaticallyOpenImageEditorForAspectRatio()
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->maxSize(5120)
                    ->disk('public')
                    ->directory('home-banners')
                    ->visibility('public')
                    ->nullable()
                    ->required(fn (Get $get): bool => (bool) $get('is_active'))
                    ->helperText('Accepted formats: JPEG, PNG, or WebP. Maximum size: 5 MB. Crop to a 4:1 banner ratio.'),
                TextInput::make('alt_text')
                    ->label('Alternative text')
                    ->maxLength(255)
                    ->required(fn (Get $get): bool => (bool) $get('is_active'))
                    ->helperText('Describe the banner image for screen readers.'),
                Toggle::make('is_active')
                    ->label('Show banner on the home page')
                    ->default(false)
                    ->live(),
            ]);
    }
}
