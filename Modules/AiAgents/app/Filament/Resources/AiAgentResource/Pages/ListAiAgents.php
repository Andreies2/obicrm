<?php
namespace Modules\AiAgents\Filament\Resources\AiAgentResource\Pages;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Modules\AiAgents\Filament\Resources\AiAgentResource;
class ListAiAgents extends ListRecords { protected static string $resource = AiAgentResource::class; protected function getHeaderActions(): array { return [Actions\CreateAction::make()]; } }
