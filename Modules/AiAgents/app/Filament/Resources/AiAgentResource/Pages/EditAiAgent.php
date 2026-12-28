<?php
namespace Modules\AiAgents\Filament\Resources\AiAgentResource\Pages;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Modules\AiAgents\Filament\Resources\AiAgentResource;
class EditAiAgent extends EditRecord { protected static string $resource = AiAgentResource::class; protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; } }
