<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ApiKeyResource\Pages;
use App\Models\User;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;

class ApiKeyResource extends Resource
{
    protected static ?string $model = PersonalAccessToken::class;

    protected static ?string $navigationIcon = 'heroicon-o-key';

    protected static ?string $navigationLabel = 'Ключи API';

    public static function getModelLabel(): string
    {
        return 'ключ API';
    }

    public static function getPluralModelLabel(): string
    {
        return 'Ключи API';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('name')
                    ->label('Название ключа')
                    ->required()
                    ->maxLength(255),
                Select::make('tokenable_id')
                    ->label('Пользователь')
                    ->required()
                    ->options(User::all()->pluck('name', 'id'))
                    ->searchable(),
                DateTimePicker::make('expires_at')
                    ->label('Истекает'),
                TextInput::make('token')
                    ->label('Токен')
                    ->visibleOn('create')
                    ->disabled()
                    ->dehydrated(false)
                    ->required(fn ($context) => $context === 'create')
                    ->helperText('Скопируйте этот токен. Он не будет показан снова.'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Название')->searchable(),
                TextColumn::make('tokenable.name')->label('Пользователь')->searchable(),
                TextColumn::make('token-short')->label('Токен')
                    ->getStateUsing(fn ($record) => substr($record->token, -4)),
                TextColumn::make('created_at')->label('Создан')->dateTime(),
                TextColumn::make('expires_at')->label('Истекает')->dateTime(),
            ])
            ->filters([
                //
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListApiKeys::route('/'),
            'create' => Pages\CreateApiKey::route('/create'),
            'edit' => Pages\EditApiKey::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('tokenable_type', 'App\\Models\\User');
    }
}
