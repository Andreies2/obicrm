<?php

namespace Modules\Telematics\Filament\Resources\GlonasssoftClientResource\Pages;

use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Modules\Telematics\Filament\Resources\GlonasssoftClientResource;
use Modules\Telematics\Models\GlonasssoftClient;
use Modules\Telematics\Services\GlonasssoftClientSyncService;

class ListGlonasssoftClients extends ListRecords
{
    protected static string $resource = GlonasssoftClientResource::class;

    protected function getHeaderActions(): array
    {
        return array(
            Actions\Action::make('pull_glonasssoft')
                ->label('Загрузить клиентов из ГЛОНАССSoft')
                ->icon('heroicon-o-cloud-arrow-down')
                ->color('info')
                ->size('sm')
                ->action(function (): void {
                    $res = GlonasssoftClientSyncService::pullClientsFromGlonasssoft();
                    Notification::make()
                        ->title($res['ok'] ? 'Справочник ГЛОНАССSoft обновлён' : 'Ошибка загрузки')
                        ->body($res['message'])
                        ->{$res['ok'] ? 'success' : 'danger'}()
                        ->send();
                }),

            Actions\Action::make('push_all_to_billing')
                ->label('Перенести всех в расчёт абонплаты')
                ->icon('heroicon-o-calculator')
                ->color('success')
                ->size('sm')
                ->requiresConfirmation()
                ->modalHeading('Перенести всех клиентов ГЛОНАССSoft в учёт абонплаты?')
                ->modalDescription('Система создаст или обновит карточки начисления абонплаты по каждому клиенту из этого справочника с актуальным количеством объектов.')
                ->action(function (): void {
                    $cnt = 0;
                    foreach (GlonasssoftClient::all() as $client) {
                        GlonasssoftClientSyncService::pushToSubscriptionBilling($client);
                        $cnt++;
                    }
                    Notification::make()
                        ->title("Перенесено в расчёт абонплаты: {$cnt}")
                        ->body('Откройте раздел «Биллинг и 1С → Учёт абонплаты ГЛОНАССSoft» для проверки сумм и выставления счетов.')
                        ->success()
                        ->send();
                }),

            Actions\CreateAction::make()->label('Добавить вручную')->size('sm'),
        );
    }
}