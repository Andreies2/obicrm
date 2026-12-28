<?php

namespace Modules\Counterparties\Filament\Resources\CompanyResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class ContractsRelationManager extends RelationManager
{
    protected static string $relationship = 'contracts';
    protected static ?string $title = 'Договоры';
    protected static ?string $modelLabel = 'Договор';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('number')->label('Номер договора')->required()->maxLength(100),
            Forms\Components\DatePicker::make('signed_at')->label('Дата заключения')->required()->default(now()),
            Forms\Components\DatePicker::make('valid_until')->label('Действует до'),
            Forms\Components\Select::make('status')->label('Статус')->options([
                'draft' => 'Черновик',
                'active' => 'Действует',
                'expired' => 'Истёк',
                'terminated' => 'Расторгнут',
            ])->default('active')->required(),
            Forms\Components\FileUpload::make('file_path')->label('Скан договора (PDF)')->directory('contracts')->columnSpanFull(),
            Forms\Components\Textarea::make('notes')->label('Примечание')->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('number')
            ->columns([
                Tables\Columns\TextColumn::make('number')->label('Номер')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('signed_at')->label('От')->date('d.m.Y'),
                Tables\Columns\TextColumn::make('valid_until')->label('Действует до')->date('d.m.Y'),
                Tables\Columns\TextColumn::make('status')->label('Статус')->badge()->color(fn (string $state): string => match ($state) {
                    'active' => 'success',
                    'draft' => 'gray',
                    'expired' => 'warning',
                    'terminated' => 'danger',
                    default => 'gray',
                }),
            ])
            ->headerActions([Tables\Actions\CreateAction::make()->label('Добавить договор')])
            ->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()]);
    }
}