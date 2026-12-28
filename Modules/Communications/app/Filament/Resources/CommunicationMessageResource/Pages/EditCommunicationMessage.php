<?php

namespace Modules\Communications\Filament\Resources\CommunicationMessageResource\Pages;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Modules\Communications\Filament\Resources\CommunicationMessageResource;
class EditCommunicationMessage extends EditRecord { protected static string $resource = CommunicationMessageResource::class; protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; } protected function getRedirectUrl(): string { return $this->getResource()::getUrl('index'); } }
