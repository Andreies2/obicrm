<?php

namespace Modules\Communications\Filament\Resources;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Modules\Communications\Filament\Resources\CommunicationMessageResource\Pages;
use Modules\Communications\Models\CommunicationMessage;

class CommunicationMessageResource extends Resource
{
    protected static bool $hasTitleCaseModelLabel = false;
    protected static ?string $model = CommunicationMessage::class;
    protected static ?string $navigationIcon = 'heroicon-o-inbox-stack';
    protected static ?string $navigationGroup = 'Коммуникации';
    protected static ?string $navigationLabel = 'Входящие и диалоги';
    protected static ?string $modelLabel = 'Сообщение';
    protected static ?string $pluralModelLabel = 'Входящие и диалоги';
    protected static ?int $navigationSort = 20;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('channel_id')->label('Канал')->relationship('channel', 'name'),
            Forms\Components\Select::make('company_id')->label('Контрагент')->relationship('company', 'name')->searchable()->preload(),
            Forms\Components\Select::make('order_id')->label('Связанная заявка')->relationship('order', 'number')->searchable()->preload(),
            Forms\Components\TextInput::make('sender_name')->label('Отправитель'),
            Forms\Components\Textarea::make('body')->label('Текст сообщения')->rows(4)->columnSpanFull()->required(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('created_at')->label('Дата')->dateTime('d.m.Y H:i')->sortable(),
                Tables\Columns\TextColumn::make('channel.name')->label('Канал')->badge(),
                Tables\Columns\TextColumn::make('direction')->label('Тип')->badge()->color(fn (?string $state) => $state === 'incoming' ? 'info' : 'success')->formatStateUsing(fn (?string $state) => $state === 'incoming' ? 'Входящее' : 'Исходящее'),
                Tables\Columns\TextColumn::make('sender_name')->label('Отправитель')->searchable(),
                Tables\Columns\TextColumn::make('order.number')->label('Заявка')->badge()->placeholder('—'),
                Tables\Columns\TextColumn::make('body')->label('Сообщение')->limit(60)->searchable(),
            ])
            ->defaultSort('id', 'desc')
            ->actions([Tables\Actions\EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCommunicationMessages::route('/'),
            'create' => Pages\CreateCommunicationMessage::route('/create'),
            'edit' => Pages\EditCommunicationMessage::route('/{record}/edit'),
        ];
    }
}