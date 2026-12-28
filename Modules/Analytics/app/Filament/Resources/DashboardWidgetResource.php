<?php

namespace Modules\Analytics\Filament\Resources;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Modules\Analytics\Filament\Resources\DashboardWidgetResource\Pages;
use Modules\Analytics\Models\DashboardWidget;

class DashboardWidgetResource extends Resource
{
    protected static bool $hasTitleCaseModelLabel = false;
    protected static ?string $model = DashboardWidget::class;
    protected static ?string $navigationIcon = 'heroicon-o-chart-bar-square';
    protected static ?string $navigationGroup = 'Администрирование';
    protected static bool $shouldRegisterNavigation = false;
    protected static ?string $navigationLabel = 'Виджеты главной (Дашборд)';
    protected static ?string $modelLabel = 'Виджет';
    protected static ?string $pluralModelLabel = 'Виджеты главной страницы';
    protected static ?int $navigationSort = 25;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('title')
                ->label('Заголовок виджета на главной')
                ->required()
                ->maxLength(255),
            Forms\Components\Select::make('widget_type')
                ->label('Тип визуализации')
                ->options([
                    'kpi_card' => 'Карточки ключевых показателей (KPI)',
                    'line_chart' => 'Линейный график (динамика выручки)',
                    'funnel_chart' => 'Столбчатая диаграмма / Воронка заявок',
                    'expiring_skzi_table' => 'Таблица истекающих сроков СКЗИ и калибровки',
                ])
                ->required(),
            Forms\Components\Select::make('metric_source')
                ->label('Источник данных')
                ->options([
                    'summary_kpi' => 'Сводка: заявки, выручка, автопарк, СКЗИ',
                    'revenue_by_month' => 'Оплаченные счета 1С по месяцам',
                    'orders_funnel' => 'Заявки по статусам воронки',
                    'skzi_expiring' => 'Серийные блоки СКЗИ и калибровка (до 45 дней)',
                ])
                ->required(),
            Forms\Components\TextInput::make('sort_order')
                ->label('Порядок отображения')
                ->numeric()
                ->default(10),
            Forms\Components\Toggle::make('is_active')
                ->label('Показывать на главной странице')
                ->default(true)
                ->inline(false),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('sort_order')->label('№')->sortable(),
                Tables\Columns\TextColumn::make('title')->label('Заголовок виджета')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('widget_type')->label('Тип')->badge()->formatStateUsing(fn (?string $state) => match ($state) {
                    'kpi_card' => 'KPI-карточки',
                    'line_chart' => 'Линейный график',
                    'funnel_chart' => 'Воронка / Диаграмма',
                    'expiring_skzi_table' => 'Таблица СКЗИ',
                    default => $state,
                }),
                Tables\Columns\ToggleColumn::make('is_active')->label('Активен'),
            ])
            ->defaultSort('sort_order')
            ->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDashboardWidgets::route('/'),
            'create' => Pages\CreateDashboardWidget::route('/create'),
            'edit' => Pages\EditDashboardWidget::route('/{record}/edit'),
        ];
    }
}