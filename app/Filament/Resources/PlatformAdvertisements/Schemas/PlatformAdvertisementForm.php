<?php

namespace App\Filament\Resources\PlatformAdvertisements\Schemas;

use App\Support\EgyptianMobileNumber;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class PlatformAdvertisementForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                FileUpload::make('image_path')
                    ->label('Advertisement image')
                    ->image()
                    ->imageEditor()
                    ->imageEditorAspectRatioOptions(['1:1'])
                    ->imageAspectRatio('1:1')
                    ->automaticallyOpenImageEditorForAspectRatio()
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->maxSize(5120)
                    ->disk('public')
                    ->directory('platform-advertisements')
                    ->visibility('public')
                    ->nullable()
                    ->required(fn (Get $get): bool => (bool) $get('is_active'))
                    ->helperText('Accepted formats: JPEG, PNG, or WebP. Maximum size: 5 MB. Crop to a square.'),
                TextInput::make('alt_text')
                    ->label('Alternative text')
                    ->maxLength(255)
                    ->required(fn (Get $get): bool => (bool) $get('is_active'))
                    ->helperText('Describe the image for screen readers.'),
                Textarea::make('description')
                    ->label('Advertisement description')
                    ->maxLength(500)
                    ->rows(3)
                    ->helperText('Shown with the advertisement.'),
                TextInput::make('whatsapp_number')
                    ->label('Advertiser WhatsApp number')
                    ->tel()
                    ->nullable()
                    ->rules(['regex:'.EgyptianMobileNumber::validationPattern()])
                    ->required(fn (Get $get): bool => (bool) $get('is_active'))
                    ->helperText('Enter an Egyptian mobile number, e.g. 01012345678. Selecting the ad opens WhatsApp with a pre-filled message.'),
                Toggle::make('is_active')
                    ->label('Show advertisement')
                    ->default(false)
                    ->live(),
            ]);
    }
}
