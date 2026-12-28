<?php
namespace Modules\AiAgents\Filament\Resources\AiKnowledgeEntryResource\Pages;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Modules\AiAgents\Filament\Resources\AiKnowledgeEntryResource;
class ListAiKnowledgeEntries extends ListRecords { protected static string $resource = AiKnowledgeEntryResource::class; protected function getHeaderActions(): array { return [Actions\CreateAction::make()]; } }
