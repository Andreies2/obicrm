<?php

namespace Modules\Core\Filament\Resources\TeamResource\Pages;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Modules\Core\Filament\Resources\TeamResource;
class EditTeam extends EditRecord { protected static string $resource = TeamResource::class; protected function getHeaderActions(): array { return array(Actions\DeleteAction::make()); } }
