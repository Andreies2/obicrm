<?php
namespace Modules\AiAgents\Filament\Resources\McpEndpointResource\Pages;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Modules\AiAgents\Filament\Resources\McpEndpointResource;
class ListMcpEndpoints extends ListRecords { protected static string $resource = McpEndpointResource::class; protected function getHeaderActions(): array { return [Actions\CreateAction::make()]; } }
