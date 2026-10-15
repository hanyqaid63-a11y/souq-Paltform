<?php

namespace App\Filament\Resources\LegalPages\Pages;

use App\Actions\UpdateLegalPage as UpdateLegalPageAction;
use App\Filament\Resources\LegalPages\LegalPageResource;
use App\Models\Admin;
use App\Models\LegalPage;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class EditLegalPage extends EditRecord
{
    protected static string $resource = LegalPageResource::class;

    protected function getHeaderActions(): array
    {
        /** @var LegalPage $record */
        $record = $this->record;

        return [
            Action::make('viewPublic')
                ->label('View public page')
                ->url(fn (): string => route($record->slug === 'terms' ? 'legal.terms' : 'legal.privacy'))
                ->openUrlInNewTab(),
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $admin = Auth::guard('admin')->user();

        abort_unless($admin instanceof Admin && $record instanceof LegalPage, 403);

        return app(UpdateLegalPageAction::class)->handle($record, $data, $admin);
    }
}
