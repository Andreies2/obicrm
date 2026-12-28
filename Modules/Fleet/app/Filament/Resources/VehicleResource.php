<?php

namespace Modules\Fleet\Filament\Resources;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Modules\Fleet\Filament\Resources\VehicleResource\Pages;
use Modules\Fleet\Models\Vehicle;
use Modules\Studio\Services\StudioSchemaBuilder;

class VehicleResource extends Resource
{
    protected static bool $hasTitleCaseModelLabel = false;
    protected static ?string $model = Vehicle::class;
    protected static ?string $navigationIcon = 'heroicon-o-truck';
    protected static ?string $navigationGroup = 'Автопарк и телематика';
    protected static ?string $navigationLabel = 'Транспортные средства';
    protected static ?string $modelLabel = 'Транспортное средство';
    protected static ?string $pluralModelLabel = 'Транспортные средства';
    protected static ?int $navigationSort = 10;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Основные сведения о ТС')->schema([
                Forms\Components\Select::make('company_id')
                    ->label('Контрагент (владелец)')
                    ->relationship('company', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Forms\Components\TextInput::make('plate_number')
                    ->label('Госномер')
                    ->placeholder('А123ВС86')
                    ->required()
                    ->maxLength(20),
                Forms\Components\TextInput::make('brand')
                    ->label('Марка')
                    ->placeholder('КАМАЗ'),
                Forms\Components\TextInput::make('model')
                    ->label('Модель')
                    ->placeholder('5490'),
                Forms\Components\TextInput::make('vin')
                    ->label('VIN')
                    ->maxLength(17),
                Forms\Components\TextInput::make('year')
                    ->label('Год выпуска')
                    ->numeric()
                    ->minValue(1980)
                    ->maxValue(2030),
                Forms\Components\TextInput::make('garage_number')
                    ->label('Гаражный номер'),
                Forms\Components\Select::make('status')
                    ->label('Статус обслуживания')
                    ->options([
                        'active' => 'Активен',
                        'service' => 'На обслуживании',
                        'blocked' => 'Заблокирован (долг)',
                        'archived' => 'Списан / Архив',
                    ])
                    ->default('active')
                    ->required(),
            ])->columns(3),

            Forms\Components\Section::make('Телематика и терминал')->schema([
                Forms\Components\Select::make('telematics_provider')
                    ->label('Система мониторинга')
                    ->options([
                        'glonassoft' => 'Глонассофт',
                        'omnicomm' => 'Omnicomm Online',
                    ]),
                Forms\Components\TextInput::make('telematics_object_id')
                    ->label('ID объекта в телематике'),
                Forms\Components\TextInput::make('tracker_imei')
                    ->label('IMEI терминала')
                    ->maxLength(30),
                Forms\Components\TextInput::make('sim_number')
                    ->label('Номер SIM-карты')
                    ->maxLength(30),
                Forms\Components\TextInput::make('last_lat')
                    ->label('Широта (Lat)')
                    ->numeric(),
                Forms\Components\TextInput::make('last_lng')
                    ->label('Долгота (Lng)')
                    ->numeric(),
            ])->columns(3),

                        Forms\Components\Section::make('Дополнительные поля')
                ->visible(fn () => count(StudioSchemaBuilder::getFormComponents('vehicle')) > 0)
                ->schema(fn () => StudioSchemaBuilder::getFormComponents('vehicle'))
                ->columns(2),
            Forms\Components\Textarea::make('notes')
                ->label('Примечание')
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('plate_number')
                    ->label('Госномер')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->copyable(),
                Tables\Columns\TextColumn::make('brand')
                    ->label('Марка / Модель')
                    ->formatStateUsing(fn (Vehicle $record) => trim("{$record->brand} {$record->model}"))
                    ->searchable(),
                Tables\Columns\TextColumn::make('company.name')
                    ->label('Контрагент')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('telematics_provider')
                    ->label('Телематика')
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => match ($state) {
                        'glonassoft' => 'Глонассофт',
                        'omnicomm' => 'Omnicomm',
                        default => 'Не подключено',
                    }),
                Tables\Columns\TextColumn::make('status')
                    ->label('Статус')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'service' => 'warning',
                        'blocked' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        'active' => 'Активен',
                        'service' => 'На ТО',
                        'blocked' => 'Заблокирован',
                        'archived' => 'Архив',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('last_seen_at')
                    ->label('На связи')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
                ...StudioSchemaBuilder::getTableColumns('vehicle'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('company_id')
                    ->label('Контрагент')
                    ->relationship('company', 'name')
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('status')
                    ->label('Статус')
                    ->options([
                        'active' => 'Активен',
                        'service' => 'На ТО',
                        'blocked' => 'Заблокирован',
                        'archived' => 'Архив',
                    ]),
            ])
            ->actions([Tables\Actions\EditAction::make()])
            ->bulkActions([Tables\Actions\BulkActionGroup::make([Tables\Actions\DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVehicles::route('/'),
            'create' => Pages\CreateVehicle::route('/create'),
            'edit' => Pages\EditVehicle::route('/{record}/edit'),
        ];
    }
}