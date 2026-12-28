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

class UserResource extends Resource
{
    protected static ?string $model = User::class;
    protected static ?string $navigationIcon = 'heroicon-o-users';
    protected static ?string $navigationGroup = 'Администрирование';
    protected static bool $shouldRegisterNavigation = false;
    protected static ?string $navigationLabel = 'Пользователи и сотрудники';
    protected static ?string $modelLabel = 'сотрудник';
    protected static ?string $pluralModelLabel = 'Пользователи и сотрудники';

    public static function form(Form $form): Form
    {
        return $form->schema(array(
            Forms\Components\Section::make('Профиль сотрудника и фото')->schema(array(
                Forms\Components\FileUpload::make('avatar_url')
                    ->label('Аватар сотрудника')
                    ->image()
                    ->avatar()
                    ->imageEditor()
                    ->disk('public')
                    ->directory('avatars')
                    ->maxSize(4096)
                    ->columnSpanFull(),

                Forms\Components\TextInput::make('name')
                    ->label('ФИО сотрудника')
                    ->required()
                    ->maxLength(255),

                Forms\Components\TextInput::make('position')
                    ->label('Должность')
                    ->placeholder('Например: Инженер СКЗИ / Менеджер / Бухгалтер'),

                Forms\Components\TextInput::make('email')
                    ->label('Email (Логин для входа)')
                    ->email()
                    ->required()
                    ->unique(ignoreRecord: true),

                Forms\Components\TextInput::make('phone')
                    ->label('Рабочий телефон')
                    ->tel(),

                Forms\Components\TextInput::make('telegram')
                    ->label('Telegram (@username)'),

                Forms\Components\Select::make('teams')
                    ->label('Группы (Отделы)')
                    ->relationship('teams', 'name')
                    ->multiple()
                    ->preload()
                    ->searchable(),

                Forms\Components\Select::make('roles')
                    ->label('Роль в системе (Права доступа)')
                    ->relationship('roles', 'name')
                    ->multiple()
                    ->preload()
                    ->searchable(),
            ))->columns(2),

            Forms\Components\Section::make('Доступ и пароль')->schema(array(
                Forms\Components\TextInput::make('password')
                    ->label('Пароль')
                    ->password()
                    ->revealable()
                    ->dehydrateStateUsing(fn ($state) => Hash::make($state))
                    ->dehydrated(fn ($state) => filled($state))
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->helperText('При редактировании оставьте пустым, если не нужно менять пароль.'),
            )),
        ));
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns(array(
                Tables\Columns\ImageColumn::make('avatar_url')
                    ->label('')
                    ->circular()
                    ->disk('public')
                    ->defaultImageUrl(fn (User $record) => 'https://ui-avatars.com' . urlencode($record->name) . '&background=0284c7&color=fff'),

                Tables\Columns\TextColumn::make('name')
                    ->label('ФИО сотрудника')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->description(fn (User $record) => $record->position),

                Tables\Columns\TextColumn::make('email')
                    ->label('Email (Логин)')
                    ->searchable()
                    ->copyable(),

                Tables\Columns\TextColumn::make('phone')
                    ->label('Телефон')
                    ->searchable()
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('roles.name')
                    ->label('Роли')
                    ->badge()
                    ->color('primary'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Создан')
                    ->dateTime('d.m.Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ))
            ->actions(array(
                Tables\Actions\EditAction::make()->label('Изменить'),
                Tables\Actions\DeleteAction::make()
                    ->visible(fn (User $record) => (int) $record->id !== (int) auth()->id()),
            ));
    }

    public static function getPages(): array
    {
        return array(
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        );
    }
}