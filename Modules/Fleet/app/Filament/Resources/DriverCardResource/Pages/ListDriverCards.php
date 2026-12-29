<?php

namespace Modules\Fleet\Filament\Resources\DriverCardResource\Pages;

use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Modules\Counterparties\Models\Company;
use Modules\Fleet\Filament\Resources\DriverCardResource;
use Modules\Fleet\Services\DriverCardReaderService;

class ListDriverCards extends ListRecords
{
    protected static string $resource = DriverCardResource::class;

    protected function getHeaderActions(): array
    {
        return array(
            Actions\Action::make('detect_reader')
                ->label('Определить картридер на ПК')
                ->icon('heroicon-o-cpu-chip')
                ->color('info')
                ->size('sm')
                ->action(function (): void {
                    $res = DriverCardReaderService::detectLocalReader();
                    if (! empty($res['readers'])) {
                        $status = ($res['card_inserted'] ?? false)
                            ? 'Карта водителя СКЗИ вставлена и готова к чтению.'
                            : 'Считыватель подключён, вставьте карту водителя СКЗИ в слот.';
                        Notification::make()
                            ->title('Обнаружен считыватель: ' . implode(', ', $res['readers']))
                            ->body($status)
                            ->success()
                            ->send();
                    } else {
                        Notification::make()
                            ->title('Картридер на локальном ПК не найден')
                            ->body('Подключите USB-считыватель смарт-карт (ACR38U/ACR39U/Athena) или загрузите выгрузку .ddd/.c1b вручную.')
                            ->warning()
                            ->send();
                    }
                }),

            Actions\Action::make('read_skzi_card')
                ->label('Считать карту СКЗИ / Выгрузка')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('success')
                ->size('sm')
                ->form(array(
                    Forms\Components\Select::make('company_id')
                        ->label('Контрагент (Владелец автопарка)')
                        ->options(fn () => Company::pluck('name', 'id'))
                        ->searchable()
                        ->preload(),

                    Forms\Components\FileUpload::make('ddd_file')
                        ->label('Файл выгрузки с карты (.ddd / .c1b) — необязательно, если карта в считывателе')
                        ->disk('public')
                        ->directory('driver-cards')
                        ->maxSize(10240),

                    Forms\Components\TextInput::make('manual_card_number')
                        ->label('Номер карты СКЗИ (если считывается вручную)')
                        ->placeholder('RUD00000...'),

                    Forms\Components\TextInput::make('manual_driver_name')
                        ->label('ФИО водителя (при ручном вводе)'),
                ))
                ->action(function (array $data) {
                    $res = DriverCardReaderService::readAndStore(
                        $data['ddd_file'] ?? null,
                        isset($data['company_id']) ? (int) $data['company_id'] : null,
                        $data['manual_card_number'] ?? null,
                        $data['manual_driver_name'] ?? null
                    );

                    if (! $res['ok']) {
                        Notification::make()
                            ->title('Не удалось считать карту')
                            ->body($res['message'])
                            ->danger()
                            ->send();
                        return;
                    }

                    Notification::make()
                        ->title('Выгрузка сохранена в раздел «Карты»')
                        ->body($res['message'])
                        ->success()
                        ->send();

                    return redirect(DriverCardResource::getUrl('edit', array('record' => $res['card']->id)));
                }),

            Actions\CreateAction::make()->label('Добавить вручную')->size('sm'),
        );
    }
}