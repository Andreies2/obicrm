<?php
namespace Modules\AiAgents\Filament\Resources\McpEndpointResource\Pages;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Modules\AiAgents\Filament\Resources\McpEndpointResource;
class EditMcpEndpoint extends EditRecord { protected static string $resource = McpEndpointResource::class; protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; } 
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}