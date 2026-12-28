<?php

namespace Modules\Studio\Filament\Resources\CustomEntityResource\Pages;

use Filament\Resources\Pages\EditRecord;
use Modules\Studio\Filament\Resources\CustomEntityResource;
use Modules\Studio\Services\EntityFieldSyncService;

class EditCustomEntity extends EditRecord
{
    protected static string $resource = CustomEntityResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);
        if ($this->record && ! empty($this->record->code)) {
            EntityFieldSyncService::syncEntity($this->record->code);
        }
    }
}