<?php

namespace Modules\Billing\Filament\Resources;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Modules\Billing\Filament\Resources\GlonasssoftSubscriptionResource\Pages;
use Modules\Billing\Models\GlonasssoftSubscription;
use Modules\Billing\Services\GlonasssoftBillingService;

class GlonasssoftSubscriptionResource extends Resource
{
    protected static ?string $model = GlonasssoftSubscription::class;
    protected static ?string $navigationIcon = 'heroicon-o-calculator';
    protected static ?string $navigationGroup = 'Биллинг и 1С';
    protected static ?string $navigationLabel = 'Абонплата ГЛОНАССSoft';
    protected static ?string $modelLabel = 'абонентский расчёт';
    protected static ?string $pluralModelLabel = 'Абонплата ГЛОНАССSoft';
    protected static ?int $navigationSort = 25;

    public static function recalcTotal(Forms\Get $get, Forms\Set $set): void
    {
        $own = max(0, (int) $get('own_vehicles_count')) * (float) $get('base_rate');
        $in = max(0, (int) $get('incoming_retrans_count')) * (float) $get('incoming_retrans_rate');
        $out = max(0, (int) $get('outgoing_retrans_count')) * (float) $get('outgoing_retrans_rate');
        $set('monthly_total', number_format($own + $in + $out, 2, '.', ''));
    }

    public static function form(Form $form): Form
    {
        $defaults = GlonasssoftBillingService::defaultRates();

        return $form->schema(array(
            Forms\Components\Section::make('Клиент и количество объектов ГЛОНАССSoft')->schema(array(
                Forms\Components\Select::make('company_id')
                    ->label('Контрагент (клиент)')
                    ->relationship('company', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),

                Forms\Components\TextInput::make('glonasssoft_agent_id')
                    ->label('UUID клиента в ГЛОНАССSoft (agentId)')
                    ->placeholder('Заполняется автоматически при импорте'),

                Forms\Components\TextInput::make('own_vehicles_count')
                    ->label('Основные объекты мониторинга (шт.)')
                    ->numeric()
                    ->default(0)
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn (Forms\Get $get, Forms\Set $set) => self::recalcTotal($get, $set)),

                Forms\Components\TextInput::make('incoming_retrans_count')
                    ->label('Входящая ретрансляция (шт.)')
                    ->numeric()
                    ->default(0)
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn (Forms\Get $get, Forms\Set $set) => self::recalcTotal($get, $set)),

                Forms\Components\TextInput::make('outgoing_retrans_count')
                    ->label('Исходящая ретрансляция (шт.)')
                    ->numeric()
                    ->default(0)
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn (Forms\Get $get, Forms\Set $set) => self::recalcTotal($get, $set)),

                Forms\Components\TextInput::make('recycled_vehicles_count')
                    ->label('Объектов в корзине (не тарифицируются)')
                    ->numeric()
                    ->default(0)
                    ->disabled(),
            ))->columns(2),

            Forms\Components\Section::make('Тарифы клиента и расчёт за месяц')->schema(array(
                Forms\Components\TextInput::make('base_rate')
                    ->label('Цена за основной объект (₽/мес)')
                    ->numeric()
                    ->default($defaults['base_rate'])
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn (Forms\Get $get, Forms\Set $set) => self::recalcTotal($get, $set)),

                Forms\Components\TextInput::make('incoming_retrans_rate')
                    ->label('Цена входящей ретрансляции (₽/мес)')
                    ->numeric()
                    ->default($defaults['incoming_retrans_rate'])
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn (Forms\Get $get, Forms\Set $set) => self::recalcTotal($get, $set)),

                Forms\Components\TextInput::make('outgoing_retrans_rate')
                    ->label('Цена исходящей ретрансляции (₽/мес)')
                    ->numeric()
                    ->default($defaults['outgoing_retrans_rate'])
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn (Forms\Get $get, Forms\Set $set) => self::recalcTotal($get, $set)),

                Forms\Components\TextInput::make('monthly_total')
                    ->label('Итого абонплата за месяц (₽)')
                    ->numeric()
                    ->readOnly(),

                Forms\Components\Toggle::make('is_active')
                    ->label('Участвует в ежемесячном начислении')
                    ->default(true),

                Forms\Components\Textarea::make('notes')
                    ->label('Примечание по договору / ретрансляции')
                    ->rows(2)
                    ->columnSpanFull(),
            ))->columns(2),
        ));
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns(array(
                Tables\Columns\TextColumn::make('company.name')
                    ->label('Контрагент')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('own_vehicles_count')
                    ->label('Осн. ТС')
                    ->alignCenter()
                    ->description(fn (GlonasssoftSubscription $r) => number_format((float) $r->base_rate, 0, '.', ' ') . ' ₽/шт'),

                Tables\Columns\TextColumn::make('incoming_retrans_count')
                    ->label('Вход. ретр.')
                    ->alignCenter()
                    ->description(fn (GlonasssoftSubscription $r) => number_format((float) $r->incoming_retrans_rate, 0, '.', ' ') . ' ₽/шт'),

                Tables\Columns\TextColumn::make('outgoing_retrans_count')
                    ->label('Исход. ретр.')
                    ->alignCenter()
                    ->description(fn (GlonasssoftSubscription $r) => number_format((float) $r->outgoing_retrans_rate, 0, '.', ' ') . ' ₽/шт'),

                Tables\Columns\TextColumn::make('monthly_total')
                    ->label('Итого в месяц')
                    ->money('RUB')
                    ->sortable()
                    ->weight('bold')
                    ->color('success')
                    ->summarize(Tables\Columns\Summarizers\Sum::make()->money('RUB')->label('Всего в месяц')),

                Tables\Columns\TextColumn::make('glonasssoft_balance')
                    ->label('Баланс в ГЛОНАССSoft')
                    ->money('RUB')
                    ->toggleable(),

                Tables\Columns\IconColumn::make('is_active')
                    ->label('Активен')
                    ->boolean(),
            ))
            ->actions(array(
                Tables\Actions\Action::make('issue_invoice')
                    ->label('Выставить счёт')
                    ->icon('heroicon-o-document-plus')
                    ->color('success')
                    ->action(function (GlonasssoftSubscription $record): void {
                        $inv = GlonasssoftBillingService::createInvoiceForSubscription($record);
                        if ($inv) {
                            Notification::make()
                                ->title("Счёт {$inv->number} сформирован")
                                ->body("Сумма к оплате: {$inv->total_amount} ₽")
                                ->success()
                                ->send();
                        } else {
                            Notification::make()->title('Сумма начисления равна 0 ₽')->warning()->send();
                        }
                    }),
                Tables\Actions\Action::make('block_glonasssoft')
                    ->label('Заблокировать')
                    ->icon('heroicon-o-lock-closed')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Заблокировать клиента в CRM и ГЛОНАССSoft?')
                    ->modalDescription('Все пользователи этого клиента в ГЛОНАССSoft будут переведены в статус «Блокирован» (isEnabled = false, status = 4).')
                    ->visible(fn (GlonasssoftSubscription $record) => $record->company && ! $record->company->is_blocked)
                    ->action(function (GlonasssoftSubscription $record): void {
                        $res = GlonasssoftBillingService::setCompanyBlocked($record->company, true);
                        Notification::make()
                            ->title($res['ok'] ? 'Доступ заблокирован' : 'Внимание')
                            ->body($res['message'])
                            ->{$res['ok'] ? 'warning' : 'danger'}()
                            ->send();
                    }),

                Tables\Actions\Action::make('unblock_glonasssoft')
                    ->label('Разблокировать')
                    ->icon('heroicon-o-lock-open')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Разблокировать клиента в CRM и ГЛОНАССSoft?')
                    ->modalDescription('Все пользователи этого клиента в ГЛОНАССSoft будут снова активированы (isEnabled = true, status = 2).')
                    ->visible(fn (GlonasssoftSubscription $record) => $record->company && $record->company->is_blocked)
                    ->action(function (GlonasssoftSubscription $record): void {
                        $res = GlonasssoftBillingService::setCompanyBlocked($record->company, false);
                        Notification::make()
                            ->title($res['ok'] ? 'Доступ разблокирован' : 'Внимание')
                            ->body($res['message'])
                            ->{$res['ok'] ? 'success' : 'danger'}()
                            ->send();
                    }),

                Tables\Actions\EditAction::make()->label('Изменить'),
            ));
    }

    public static function getPages(): array
    {
        return array(
            'index' => Pages\ListGlonasssoftSubscriptions::route('/'),
            'create' => Pages\CreateGlonasssoftSubscription::route('/create'),
            'edit' => Pages\EditGlonasssoftSubscription::route('/{record}/edit'),
        );
    }
}