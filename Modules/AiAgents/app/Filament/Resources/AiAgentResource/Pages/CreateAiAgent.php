<?php
namespace Modules\AiAgents\Filament\Resources\AiAgentResource\Pages;
use Filament\Resources\Pages\CreateRecord;
use Modules\AiAgents\Filament\Resources\AiAgentResource;
class CreateAiAgent extends CreateRecord { protected static string $resource = AiAgentResource::class; 
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}