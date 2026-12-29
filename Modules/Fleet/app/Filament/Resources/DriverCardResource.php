<?php

namespace Modules\Fleet\Filament\Resources;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;
use Modules\Fleet\Filament\Resources\DriverCardResource\Pages;
use Modules\Fleet\Models\DriverCard;

class DriverCardResource extends Resource
{
    protected static ?string $model = DriverCard::class;
    protected static ?string $navigationIcon = 'heroicon-o-identification';
    protected static ?string $navigationGroup = 'Автопарк и тахография';
    protected static ?string $navigationLabel = 'Карты';
    protected static ?string $modelLabel = 'карта водителя СКЗИ';
    protected static ?string $pluralModelLabel = 'Карты водителей СКЗИ';
    protected static ?int $navigationSort = 15;

    public static function form(Form $form): Form
    {
        return $form->schema(array(
            Forms\Components\Section::make('Реквизиты карты водителя СКЗИ')->schema(array(
                Forms\Components\TextInput::make('card_number')
                    ->label('Номер карты водителя (RUD...)')
                    ->required()
                    ->maxLength(32),

                Forms\Components\TextInput::make('driver_full_name')
                    ->label('ФИО водителя')
                    ->required(),

                Forms\Components\Select::make('company_id')
                    ->label('Предприятие (Контрагент)')
                    ->relationship('company', 'name')
                    ->searchable()
                    ->preload(),

                Forms\Components\TextInput::make('driver_license_number')
                    ->label('Водительское удостоверение'),

                Forms\Components\DatePicker::make('driver_birth_date')
                    ->label('Дата рождения'),

                Forms\Components\DatePicker::make('issued_at')
                    ->label('Дата выдачи карты'),

                Forms\Components\DatePicker::make('expires_at')
                    ->label('Срок действия до'),

                Forms\Components\TextInput::make('reader_name')
                    ->label('Считыватель / Источник выгрузки')
                    ->readOnly(),
            ))->columns(2),

            Forms\Components\Section::make('Аналитика с карты: графики РТО, нарушения и автомобили')->schema(array(
                Forms\Components\ViewField::make('analytics_preview')
                    ->view('fleet::filament.components.driver-card-analytics')
                    ->columnSpanFull(),
            )),
        ));
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns(array(
                Tables\Columns\TextColumn::make('card_number')
                    ->label('Номер карты СКЗИ')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->copyable(),

                Tables\Columns\TextColumn::make('driver_full_name')
                    ->label('ФИО водителя')
                    ->searchable()
                    ->sortable()
                    ->description(fn (DriverCard $r) => $r->company?->name),

                Tables\Columns\TextColumn::make('expires_at')
                    ->label('Действует до')
                    ->date('d.m.Y')
                    ->sortable()
                    ->color(fn (DriverCard $r) => $r->expires_at && $r->expires_at->isPast() ? 'danger' : 'success'),

                Tables\Columns\TextColumn::make('total_km')
                    ->label('Пробег по карте')
                    ->formatStateUsing(fn ($state) => number_format((int) $state, 0, '.', ' ') . ' км')
                    ->sortable(),

                Tables\Columns\TextColumn::make('violations_count')
                    ->label('Нарушения РТО')
                    ->badge()
                    ->color(fn ($state) => (int) $state > 0 ? 'danger' : 'success'),

                Tables\Columns\TextColumn::make('last_read_at')
                    ->label('Последняя выгрузка')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
            ))
            ->actions(array(
                Tables\Actions\Action::make('download_ddd')
                    ->label('Выгрузить файл')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->visible(fn (DriverCard $record) => filled($record->ddd_file_path) && Storage::disk('public')->exists($record->ddd_file_path))
                    ->url(fn (DriverCard $record) => Storage::disk('public')->url($record->ddd_file_path), shouldOpenInNewTab: true),

                Tables\Actions\EditAction::make()->label('Открыть карту'),
                Tables\Actions\DeleteAction::make(),
            ))
            ->defaultSort('last_read_at', 'desc');
    }

    public static function getPages(): array
    {
        return array(
            'index' => Pages\ListDriverCards::route('/'),
            'create' => Pages\CreateDriverCard::route('/create'),
            'edit' => Pages\EditDriverCard::route('/{record}/edit'),
        );
    }
}