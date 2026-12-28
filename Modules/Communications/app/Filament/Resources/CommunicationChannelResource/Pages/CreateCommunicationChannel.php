<?php

namespace Modules\Communications\Filament\Resources\CommunicationChannelResource\Pages;
use Filament\Resources\Pages\CreateRecord;
use Modules\Communications\Filament\Resources\CommunicationChannelResource;
class CreateCommunicationChannel extends CreateRecord { protected static string $resource = CommunicationChannelResource::class; protected function getRedirectUrl(): string { return $this->getResource()::getUrl('index'); } }
