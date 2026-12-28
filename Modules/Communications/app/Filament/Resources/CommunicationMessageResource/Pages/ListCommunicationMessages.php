<?php

namespace Modules\Communications\Filament\Resources\CommunicationMessageResource\Pages;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Modules\Communications\Filament\Resources\CommunicationMessageResource;
class ListCommunicationMessages extends ListRecords { protected static string $resource = CommunicationMessageResource::class; protected function getHeaderActions(): array { return [Actions\CreateAction::make()]; } }
