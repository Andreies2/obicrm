<?php

namespace Modules\Telematics\Filament\Resources\GlonasssoftClientResource\Pages;

use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Modules\Telematics\Filament\Resources\GlonasssoftClientResource;
use Modules\Telematics\Services\GlonasssoftClientSyncService;

class EditGlonasssoftClient extends EditRecord
{
    protected static string $resource = GlonasssoftClientResource::class;

    protected function getHeaderActions(): array
    {
        return array(
            Actions\Action::make('push_billing')
                ->label('В абонплату')
                ->icon('heroicon-o-calculator')
                ->color('primary')
                ->action(function (): void {
                    $sub = GlonasssoftClientSyncService::pushToSubscriptionBilling($this->record);
                    Notification::make()
                        ->title('Перенесено в расчёт абонплаты')
                        ->body("Осн. ТС: {$sub->own_vehicles_count}, Итого: {$sub->monthly_total} ₽/мес")
                        ->success()
                        ->send();
                }),

            Actions\Action::make('block_in_card')
                ->label('Заблокировать')
                ->icon('heroicon-o-lock-closed')
                ->color('danger')
                ->requiresConfirmation()
                ->visible(fn () => ! $this->record->is_blocked)
                ->action(function (): void {
                    $res = GlonasssoftClientSyncService::toggleClientBlock($this->record, true);
                    Notification::make()
                        ->title($res['ok'] ? 'Клиент заблокирован' : 'Ошибка')
                        ->body($res['message'])
                        ->{$res['ok'] ? 'warning' : 'danger'}()
                        ->send();
                }),

            Actions\Action::make('unblock_in_card')
                ->label('Разблокировать')
                ->icon('heroicon-o-lock-open')
                ->color('success')
                ->requiresConfirmation()
                ->visible(fn () => $this->record->is_blocked)
                ->action(function (): void {
                    $res = GlonasssoftClientSyncService::toggleClientBlock($this->record, false);
                    Notification::make()
                        ->title($res['ok'] ? 'Клиент разблокирован' : 'Ошибка')
                        ->body($res['message'])
                        ->{$res['ok'] ? 'success' : 'danger'}()
                        ->send();
                }),

            Actions\DeleteAction::make(),
        );
    }
}