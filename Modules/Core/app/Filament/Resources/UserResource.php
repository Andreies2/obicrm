<?php

namespace Modules\Core\Filament\Resources;

use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Hash;
use Modules\Core\Filament\Resources\UserResource\Pages;
use Modules\Counterparties\Models\Company;
use Modules\Warehouse\Models\Warehouse;

class UserResource extends Resource
{
    protected static bool $hasTitleCaseModelLabel = false;
    protected static ?string $model = User::class;
    protected static ?string $navigationIcon = 'heroicon-o-users';
    protected static ?string $navigationGroup = 'Администрирование';
    protected static bool $shouldRegisterNavigation = false;
    protected static ?string $navigationLabel = 'Пользователи и портал';
    protected static ?string $modelLabel = 'Пользователь';
    protected static ?string $pluralModelLabel = 'Пользователи';
    protected static ?int $navigationSort = 10;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Учётная запись и доступ')->schema([
                Forms\Components\TextInput::make('name')->label('ФИО / Имя')->required()->maxLength(255),
                Forms\Components\TextInput::make('email')->label('Email (логин)')->email()->required()->unique(ignoreRecord: true),
                Forms\Components\TextInput::make('password')
                    ->label('Пароль')
                    ->password()
                    ->dehydrateStateUsing(fn ($state) => filled($state) ? Hash::make($state) : null)
                    ->dehydrated(fn ($state) => filled($state))
                    ->required(fn (string $operation): bool => $operation === 'create'),
                Forms\Components\Select::make('user_type')
                    ->label('Тип учётной записи')
                    ->options([
                        'staff' => 'Сотрудник (доступ в Админ-панель)',
                        'client' => 'Пользователь портала (клиент)',
                    ])
                    ->default('staff')
                    ->required()
                    ->live(),
                Forms\Components\Select::make('roles')
                    ->label('Роли и права доступа')
                    ->relationship('roles', 'name')
                    ->multiple()
                    ->preload()
                    ->searchable(),
            ])->columns(2),

            Forms\Components\Section::make('Привязка к организации / складу')->schema([
                Forms\Components\Select::make('company_id')
                    ->label('Контрагент (для пользователя портала)')
                    ->options(fn () => Company::pluck('name', 'id'))
                    ->searchable()
                    ->visible(fn (Forms\Get $get) => $get('user_type') === 'client'),
                Forms\Components\Select::make('warehouse_id')
                    ->label('Личный склад / бригада мастера')
                    ->options(fn () => Warehouse::pluck('name', 'id'))
                    ->searchable()
                    ->visible(fn (Forms\Get $get) => $get('user_type') === 'staff'),
            ])->columns(2),

            Forms\Components\Section::make('Идентификаторы мессенджеров (для ботов и уведомлений)')->schema([
                Forms\Components\TextInput::make('telegram_chat_id')->label('Telegram Chat ID'),
                Forms\Components\TextInput::make('max_chat_id')->label('MAX Chat ID'),
                Forms\Components\TextInput::make('vk_user_id')->label('ВКонтакте User ID'),
            ])->columns(3),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Имя')->searchable()->sortable()->weight('bold'),
                Tables\Columns\TextColumn::make('email')->label('Email')->searchable()->copyable(),
                Tables\Columns\TextColumn::make('user_type')->label('Тип')->badge()->color(fn (string $s) => $s === 'staff' ? 'info' : 'success')->formatStateUsing(fn (string $s) => $s === 'staff' ? 'Сотрудник' : 'Портал (клиент)'),
                Tables\Columns\TextColumn::make('roles.name')->label('Роли')->badge(),
                Tables\Columns\TextColumn::make('created_at')->label('Создан')->date('d.m.Y'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('user_type')->label('Тип')->options([
                    'staff' => 'Сотрудники',
                    'client' => 'Пользователи портала',
                ]),
            ])
            ->actions([Tables\Actions\EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}