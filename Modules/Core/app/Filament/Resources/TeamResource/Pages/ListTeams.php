<?php

namespace Modules\Core\Filament\Resources\TeamResource\Pages;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Modules\Core\Filament\Resources\TeamResource;
class ListTeams extends ListRecords { protected static string $resource = TeamResource::class; protected function getHeaderActions(): array { return array(Actions\CreateAction::make()->label('Создать группу')); } }
