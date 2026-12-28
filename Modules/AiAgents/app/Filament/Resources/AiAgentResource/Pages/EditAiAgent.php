<?php

namespace Modules\AiAgents\Filament\Resources\AiAgentResource\Pages;

use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Modules\AiAgents\Filament\Resources\AiAgentResource;
use Modules\AiAgents\Services\AiAgentEngineService;

class EditAiAgent extends EditRecord
{
    protected static string $resource = AiAgentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('test_connection')
                ->label('Проверить связь')
                ->icon('heroicon-o-signal')
                ->color('primary')
                ->action(function () {
                    $res = AiAgentEngineService::testConnection($this->record);
                    if ($res['ok']) {
                        Notification::make()->title($res['message'])->success()->send();
                    } else {
                        Notification::make()->title('Ошибка подключения')->body($res['message'])->danger()->send();
                    }
                }),
            Actions\DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}