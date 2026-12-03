<?php

namespace App\Filament\Resources\HomeBanners\Schemas;

use App\Models\HomeBanner;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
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
                    ->required()
                    ->helperText('Accepted formats: JPEG, PNG, or WebP. Maximum size: 5 MB. Crop to a 4:1 banner ratio.'),
                TextInput::make('alt_text')
                    ->label('Alternative text')
                    ->maxLength(255)
                    ->required()
                    ->helperText('Describe the banner image for screen readers.'),
                TextInput::make('sort_order')
                    ->label('Display order')
                    ->numeric()
                    ->integer()
                    ->minValue(1)
                    ->maxValue(HomeBanner::MAX_SLIDES)
                    ->default(function (): int {
                        $usedPositions = HomeBanner::query()->pluck('sort_order')->all();

                        for ($position = 1; $position <= HomeBanner::MAX_SLIDES; $position++) {
                            if (! in_array($position, $usedPositions, true)) {
                                return $position;
                            }
                        }

                        return HomeBanner::MAX_SLIDES;
                    })
                    ->required()
                    ->helperText('Choose a position from 1 to 10. Add up to 10 banner slides; drag rows to reorder them.'),
                Toggle::make('is_active')
                    ->label('Show banner on the home page')
                    ->default(true)
                    ->live(),
            ]);
    }
}
