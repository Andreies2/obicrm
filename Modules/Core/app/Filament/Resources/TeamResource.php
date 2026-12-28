<?php

namespace Modules\Core\Filament\Resources;

use App\Models\Team;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Modules\Core\Filament\Resources\TeamResource\Pages;

class TeamResource extends Resource
{
    protected static ?string $model = Team::class;
    protected static ?string $navigationIcon = 'heroicon-o-user-group';
    protected static ?string $navigationGroup = 'Администрирование';
    protected static bool $shouldRegisterNavigation = false;
    protected static ?string $navigationLabel = 'Группы';
    protected static ?string $modelLabel = 'группа';
    protected static ?string $pluralModelLabel = 'Группы (отделы и команды)';

    public static function form(Form $form): Form
    {
        return $form->schema(array(
            Forms\Components\Section::make('Параметры группы / отдела')->schema(array(
                Forms\Components\TextInput::make('name')
                    ->label('Название группы / отдела')
                    ->placeholder('Например: Отдел мониторинга ГЛОНАСС / Мастерская СКЗИ')
                    ->required()
                    ->maxLength(255),

                Forms\Components\Select::make('default_role_id')
                    ->label('Роль группы по умолчанию')
                    ->relationship('defaultRole', 'name')
                    ->searchable()
                    ->preload()
                    ->helperText('Права этой роли применяются ко всем участникам группы.'),

                Forms\Components\Textarea::make('description')
                    ->label('Описание задач отдела')
                    ->rows(2)
                    ->columnSpanFull(),
            ))->columns(2),

            Forms\Components\Section::make('Участники группы')->schema(array(
                Forms\Components\Select::make('users')
                    ->label('Сотрудники в группе')
                    ->relationship('users', 'name')
                    ->multiple()
                    ->preload()
                    ->searchable()
                    ->columnSpanFull(),
            )),
        ));
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns(array(
                Tables\Columns\TextColumn::make('name')
                    ->label('Название группы')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->description(fn (Team $record) => $record->description),

                Tables\Columns\TextColumn::make('defaultRole.name')
                    ->label('Роль по умолчанию')
                    ->badge()
                    ->color('primary')
                    ->placeholder('Не задана'),

                Tables\Columns\TextColumn::make('users_count')
                    ->counts('users')
                    ->label('Участников')
                    ->badge()
                    ->color('info'),

                Tables\Columns\TextColumn::make('users.name')
                    ->label('Состав сотрудников')
                    ->listWithLineBreaks()
                    ->limitList(3),
            ))
            ->actions(array(
                Tables\Actions\EditAction::make()->label('Настроить'),
                Tables\Actions\DeleteAction::make(),
            ));
    }

    public static function getPages(): array
    {
        return array(
            'index' => Pages\ListTeams::route('/'),
            'create' => Pages\CreateTeam::route('/create'),
            'edit' => Pages\EditTeam::route('/{record}/edit'),
        );
    }
}