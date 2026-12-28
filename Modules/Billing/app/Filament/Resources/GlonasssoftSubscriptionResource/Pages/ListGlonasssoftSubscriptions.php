<?php

namespace Modules\Billing\Filament\Resources\GlonasssoftSubscriptionResource\Pages;

use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Modules\Billing\Filament\Resources\GlonasssoftSubscriptionResource;
use Modules\Billing\Models\GlonasssoftSubscription;
use Modules\Billing\Services\GlonasssoftBillingService;

class ListGlonasssoftSubscriptions extends ListRecords
{
    protected static string $resource = GlonasssoftSubscriptionResource::class;

    protected function getHeaderActions(): array
    {
        return array(
            Actions\CreateAction::make()
                ->label('Добавить')
                ->icon('heroicon-o-plus')
                ->size('sm'),

            Actions\Action::make('issue_all_invoices')
                ->label('Выставить счета всем')
                ->icon('heroicon-o-banknotes')
                ->color('success')
                ->size('sm')
                ->requiresConfirmation()
                ->modalHeading('Массовое выставление счетов за абонплату')
                ->modalDescription('Система сформирует счета на оплату по всем активным клиентам с ненулевой суммой начисления.')
                ->action(function (): void {
                    $created = 0;
                    $sum = 0;
                    foreach (GlonasssoftSubscription::where('is_active', true)->where('monthly_total', '>', 0)->get() as $sub) {
                        $inv = GlonasssoftBillingService::createInvoiceForSubscription($sub);
                        if ($inv) {
                            $created++;
                            $sum += (float) $inv->total_amount;
                        }
                    }
                    Notification::make()
                        ->title("Сформировано счетов: {$created}")
                        ->body('Общая сумма начислений: ' . number_format($sum, 2, '.', ' ') . ' ₽')
                        ->success()
                        ->send();
                }),

            Actions\ActionGroup::make(array(
                Actions\Action::make('configure_rates')
                    ->label('Тарифы (500 / 250 / 250 ₽)')
                    ->icon('heroicon-o-adjustments-horizontal')
                    ->color('warning')
                    ->form(function (): array {
                        $rates = GlonasssoftBillingService::defaultRates();
                        return array(
                            Forms\Components\TextInput::make('base_rate')
                                ->label('Базовая абонплата за основной объект (₽/мес)')
                                ->numeric()
                                ->default($rates['base_rate'])
                                ->required(),
                            Forms\Components\TextInput::make('incoming_retrans_rate')
                                ->label('Входящая ретрансляция за объект (₽/мес)')
                                ->numeric()
                                ->default($rates['incoming_retrans_rate'])
                                ->required(),
                            Forms\Components\TextInput::make('outgoing_retrans_rate')
                                ->label('Исходящая ретрансляция за объект (₽/мес)')
                                ->numeric()
                                ->default($rates['outgoing_retrans_rate'])
                                ->required(),
                            Forms\Components\Toggle::make('apply_to_existing')
                                ->label('Применить новые цены сразу ко всем текущим клиентам и пересчитать суммы')
                                ->default(true),
                        );
                    })
                    ->action(function (array $data): void {
                        GlonasssoftBillingService::updateGlobalRates(
                            (float) $data['base_rate'],
                            (float) $data['incoming_retrans_rate'],
                            (float) $data['outgoing_retrans_rate'],
                            (bool) ($data['apply_to_existing'] ?? true)
                        );
                        Notification::make()
                            ->title('Тарифы абонентской платы обновлены')
                            ->body("Осн.: {$data['base_rate']} ₽ | Вход. ретр.: {$data['incoming_retrans_rate']} ₽ | Исход. ретр.: {$data['outgoing_retrans_rate']} ₽")
                            ->success()
                            ->send();
                    }),

                Actions\Action::make('sync_glonasssoft')
                    ->label('Обновить объекты из ГЛОНАССSoft')
                    ->icon('heroicon-o-arrow-path')
                    ->color('info')
                    ->action(function (): void {
                        $res = GlonasssoftBillingService::syncAllFromGlonasssoft();
                        Notification::make()
                            ->title('Синхронизация завершена')
                            ->body($res['message'])
                            ->success()
                            ->send();
                    }),

                Actions\Action::make('check_overdue')
                    ->label('Проверить должников (Блокировка / Разблокировка)')
                    ->icon('heroicon-o-shield-exclamation')
                    ->color('danger')
                    ->action(function (): void {
                        $res = GlonasssoftBillingService::processOverdueClients();
                        Notification::make()
                            ->title('Контроль оплат выполнен')
                            ->body($res['message'])
                            ->success()
                            ->send();
                    }),
            ))
                ->label('Операции ГЛОНАССSoft')
                ->icon('heroicon-o-cog-6-tooth')
                ->color('gray')
                ->button()
                ->size('sm'),
        );
    }
}