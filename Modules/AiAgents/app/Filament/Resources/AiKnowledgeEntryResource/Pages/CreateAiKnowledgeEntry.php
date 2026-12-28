<?php
namespace Modules\AiAgents\Filament\Resources\AiKnowledgeEntryResource\Pages;
use Filament\Resources\Pages\CreateRecord;
use Modules\AiAgents\Filament\Resources\AiKnowledgeEntryResource;
class CreateAiKnowledgeEntry extends CreateRecord { protected static string $resource = AiKnowledgeEntryResource::class; 
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}