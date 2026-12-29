<?php

namespace Modules\Fleet\Filament\Resources\DriverCardResource\Pages;

use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Storage;
use Modules\Fleet\Filament\Resources\DriverCardResource;

class EditDriverCard extends EditRecord
{
    protected static string $resource = DriverCardResource::class;

    protected function getHeaderActions(): array
    {
        return array(
            Actions\Action::make('download_card_file')
                ->label('Выгрузить файл карты (.ddd)')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->visible(fn () => filled($this->record->ddd_file_path) && Storage::disk('public')->exists($this->record->ddd_file_path))
                ->url(fn () => Storage::disk('public')->url($this->record->ddd_file_path), shouldOpenInNewTab: true),

            Actions\DeleteAction::make(),
        );
    }
}