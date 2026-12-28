<?php
namespace Modules\AiAgents\Filament\Resources\McpEndpointResource\Pages;
use Filament\Resources\Pages\CreateRecord;
use Modules\AiAgents\Filament\Resources\McpEndpointResource;
class CreateMcpEndpoint extends CreateRecord { protected static string $resource = McpEndpointResource::class; 
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}