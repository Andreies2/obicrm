<?php

namespace Modules\Telematics\Filament\Resources\TelematicsAccountResource\Pages;

use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Modules\Telematics\Filament\Resources\TelematicsAccountResource;
use Modules\Telematics\Services\GlonasssoftApiService;

class EditTelematicsAccount extends EditRecord
{
    protected static string $resource = TelematicsAccountResource::class;

    protected function getHeaderActions(): array
    {
        return array(
            Actions\Action::make('test_connection')
                ->label('Проверить подключение')
                ->icon('heroicon-o-signal')
                ->color('info')
                ->action(function (): void {
                    $res = GlonasssoftApiService::testConnection($this->record);
                    Notification::make()
                        ->title($res['ok'] ? 'Соединение установлено' : 'Ошибка подключения')
                        ->body($res['message'])
                        ->{$res['ok'] ? 'success' : 'danger'}()
                        ->send();
                }),

            Actions\Action::make('sync_now')
                ->label('Синхронизировать ТС и координаты')
                ->icon('heroicon-o-arrow-path')
                ->color('success')
                ->action(function (): void {
                    $res = GlonasssoftApiService::syncVehicles($this->record);
                    Notification::make()
                        ->title($res['ok'] ? 'Синхронизация завершена' : 'Ошибка синхронизации')
                        ->body($res['message'])
                        ->{$res['ok'] ? 'success' : 'danger'}()
                        ->send();
                }),

            Actions\DeleteAction::make(),
        );
    }
}