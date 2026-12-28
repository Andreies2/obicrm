<?php

namespace Modules\Communications\Filament\Resources\CommunicationChannelResource\Pages;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Modules\Communications\Filament\Resources\CommunicationChannelResource;
class ListCommunicationChannels extends ListRecords { protected static string $resource = CommunicationChannelResource::class; protected function getHeaderActions(): array { return [Actions\CreateAction::make()]; } }
