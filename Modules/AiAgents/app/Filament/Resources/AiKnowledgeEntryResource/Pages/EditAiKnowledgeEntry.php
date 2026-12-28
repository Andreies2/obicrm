<?php
namespace Modules\AiAgents\Filament\Resources\AiKnowledgeEntryResource\Pages;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Modules\AiAgents\Filament\Resources\AiKnowledgeEntryResource;
class EditAiKnowledgeEntry extends EditRecord { protected static string $resource = AiKnowledgeEntryResource::class; protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; } 
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}