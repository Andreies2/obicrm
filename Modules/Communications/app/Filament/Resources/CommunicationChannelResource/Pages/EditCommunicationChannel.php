<?php

namespace Modules\Communications\Filament\Resources\CommunicationChannelResource\Pages;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Modules\Communications\Filament\Resources\CommunicationChannelResource;
class EditCommunicationChannel extends EditRecord { protected static string $resource = CommunicationChannelResource::class; protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; } protected function getRedirectUrl(): string { return $this->getResource()::getUrl('index'); } }
