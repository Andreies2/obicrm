<?php

namespace Modules\Communications\Filament\Resources\CommunicationMessageResource\Pages;
use Filament\Resources\Pages\CreateRecord;
use Modules\Communications\Filament\Resources\CommunicationMessageResource;
class CreateCommunicationMessage extends CreateRecord { protected static string $resource = CommunicationMessageResource::class; protected function getRedirectUrl(): string { return $this->getResource()::getUrl('index'); } }
