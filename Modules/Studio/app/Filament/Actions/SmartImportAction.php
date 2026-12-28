<?php

namespace Modules\Studio\Filament\Actions;

use Filament\Actions\Action;
use Filament\Forms;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Storage;
use Modules\Studio\Services\SmartEntityImportService;

class SmartImportAction
{
    public static function make(string $entityCode, string $entityLabel, string $modelClass): Action
    {
        return Action::make('smart_import')
            ->label('Импорт Excel / CSV')
            ->icon('heroicon-o-arrow-up-tray')
            ->color('gray')
            ->modalWidth('4xl')
            ->modalHeading("Умный импорт: {$entityLabel}")
            ->modalDescription('Загрузите CSV-файл (UTF-8 или Windows-1251 из Excel/1С). Если в файле есть новые колонки, которых ещё нет в сущности, система предложит создать их автоматически — вы сможете отредактировать их названия и типы перед импортом.')
            ->form([
                Forms\Components\FileUpload::make('csv_file')
                    ->label('Файл Excel (.xlsx) или CSV (.csv / .txt)')
                    ->disk('local')
                    ->maxSize(65536)
                    ->directory('imports')
                    ->acceptedFileTypes(['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'text/csv', 'text/plain', '.xlsx', '.csv', '.txt'])
                    ->live()
                    ->afterStateUpdated(function ($state, Forms\Set $set) use ($entityCode, $modelClass) {
                        if (! $state) {
                            return;
                        }
                        $file = is_array($state) ? reset($state) : $state;
                        $path = is_object($file) && method_exists($file, 'getRealPath') ? $file->getRealPath() : null;
                        if ($path && file_exists($path)) {
                            $parsed = SmartEntityImportService::parseFile($path, method_exists($file, 'getClientOriginalName') ? $file->getClientOriginalName() : null);
                            $mapping = SmartEntityImportService::analyzeHeaders($entityCode, $modelClass, $parsed['headers']);
                            $set('columns_mapping', $mapping);
                        }
                    })
                    ->required(),

                Forms\Components\Repeater::make('columns_mapping')
                    ->label('Найденные колонки файла (отредактируйте названия и отметьте новые поля для создания)')
                    ->schema([
                        Forms\Components\TextInput::make('header')
                            ->label('Колонка в файле')
                            ->disabled()
                            ->dehydrated(),
                        Forms\Components\TextInput::make('label')
                            ->label('Название поля в CRM (можно изменить)')
                            ->required(),
                        Forms\Components\Select::make('field_type')
                            ->label('Тип поля')
                            ->options([
                                'text' => 'Строка',
                                'textarea' => 'Текст',
                                'number' => 'Целое число',
                                'decimal' => 'Дробное число',
                                'currency' => 'Сумма ₽',
                                'date' => 'Дата',
                                'boolean' => 'Флажок Да/Нет',
                            ])
                            ->default('text')
                            
                            ->dehydrated(),
                        Forms\Components\Toggle::make('create_field')
                            ->label(fn (Forms\Get $get) => $get('is_new') ? 'Создать новое поле в CRM' : 'Уже есть в CRM')
                            
                            ->dehydrated()
                            ->inline(false),
                        Forms\Components\Toggle::make('show_in_list')
                            ->label('В списке')
                            ->default(true)
                            
                            ->dehydrated()
                            ->inline(false),
                        Forms\Components\Hidden::make('target'),
                        Forms\Components\Hidden::make('is_new'),
                    ])
                    ->columns(5)
                    ->addable(false)
                    ->deletable(false)
                    ->reorderable(false)
                    ->visible(fn (Forms\Get $get) => ! empty($get('columns_mapping'))),
            ])
            ->modalSubmitActionLabel('Запустить импорт и создать поля')
            ->action(function (array $data) use ($entityCode, $entityLabel, $modelClass) {
                $path = $data['csv_file'] ?? null;
                if (! $path || ! Storage::disk('local')->exists($path)) {
                    Notification::make()->title('Файл импорта не найден')->danger()->send();
                    return;
                }

                $fullPath = Storage::disk('local')->path($path);
                $parsed = SmartEntityImportService::parseFile($fullPath, $path);
                $mapping = $data['columns_mapping'] ?? SmartEntityImportService::analyzeHeaders($entityCode, $modelClass, $parsed['headers']);

                $result = SmartEntityImportService::executeImport($entityCode, $entityLabel, $modelClass, $parsed['rows'], $mapping);
                Storage::disk('local')->delete($path);

                Notification::make()
                    ->title("Импорт завершён: загружено записей {$result['imported']}")
                    ->body($result['created_fields'] > 0
                        ? "Автоматически создано новых полей в сущности: {$result['created_fields']}."
                        : 'Новые поля не требовались.')
                    ->success()
                    ->send();

                return redirect(request()->header('Referer') ?: url()->current());
            });
    }
}