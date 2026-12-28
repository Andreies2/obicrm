<?php

namespace Modules\Core\Filament\Pages;

use Filament\Actions\Action;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\File;
use Modules\Billing\Models\Invoice;
use Modules\Core\Services\DatabaseBackupService;
use Modules\Counterparties\Models\Company;
use Modules\Fleet\Models\Vehicle;
use Modules\Orders\Models\Order;
use Modules\Warehouse\Models\Product;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class DatabaseBackupPage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-circle-stack';
    protected static ?string $navigationGroup = 'Администрирование';
    protected static bool $shouldRegisterNavigation = false;
    protected static ?string $title = 'Экспорт, импорт и резервное копирование БД';
    protected static string $view = 'core::filament.pages.database-backup';

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole('super_admin') ?? true;
    }

    protected function getHeaderActions(): array
    {
        return array(
            Action::make('export_sqlite')
                ->label('Экспорт БД (.sqlite)')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('primary')
                ->action(function (): BinaryFileResponse {
                    $name = DatabaseBackupService::createSnapshot('export');
                    $path = DatabaseBackupService::backupDir() . DIRECTORY_SEPARATOR . $name;

                    return response()->download($path, $name)->deleteFileAfterSend(true);
                }),

            Action::make('export_sql')
                ->label('Экспорт SQL (.sql)')
                ->icon('heroicon-o-document-text')
                ->color('gray')
                ->action(function () {
                    $sql = DatabaseBackupService::exportSqlDump();
                    $fileName = 'obicrm_dump_' . now()->format('Y-m-d_H-i-s') . '.sql';

                    return response()->streamDownload(function () use ($sql): void {
                        echo $sql;
                    }, $fileName, array('Content-Type' => 'application/sql; charset=UTF-8'));
                }),

            Action::make('create_backup')
                ->label('Создать резервную копию сейчас')
                ->icon('heroicon-o-shield-check')
                ->color('success')
                ->action(function (): void {
                    $name = DatabaseBackupService::createSnapshot('manual');
                    Notification::make()
                        ->title("Резервная копия создана: {$name}")
                        ->success()
                        ->send();
                }),

            Action::make('import_database')
                ->label('Импортировать базу данных (.sqlite / .sql)')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('warning')
                ->modalHeading('Импорт / восстановление базы данных ObiCRM')
                ->modalDescription('Перед загрузкой система автоматически создаст страховочную копию текущей БД. После импорта автоматически выполнятся актуальные миграции.')
                ->form(array(
                    Forms\Components\FileUpload::make('db_file')
                        ->label('Файл базы данных (.sqlite, .db или .sql)')
                        ->disk('local')
                        ->directory('db_imports')
                        ->maxSize(262144)
                        ->required(),
                ))
                ->action(function (array $data) {
                    try {
                        $res = DatabaseBackupService::importDatabase($data['db_file']);
                        Notification::make()
                            ->title('База данных успешно импортирована!')
                            ->body("Страховочная копия до импорта: {$res['safety_backup']}")
                            ->success()
                            ->send();

                        return redirect(static::getUrl());
                    } catch (Throwable $e) {
                        Notification::make()
                            ->title('Ошибка импорта базы данных')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),
        );
    }

    public function downloadSnapshot(string $fileName): BinaryFileResponse
    {
        $safe = basename($fileName);
        $path = DatabaseBackupService::backupDir() . DIRECTORY_SEPARATOR . $safe;
        abort_unless(File::exists($path), 404);

        return response()->download($path);
    }

    public function restoreSnapshot(string $fileName)
    {
        $safe = basename($fileName);
        $path = DatabaseBackupService::backupDir() . DIRECTORY_SEPARATOR . $safe;
        abort_unless(File::exists($path), 404);

        DatabaseBackupService::createSnapshot('auto_before_restore');
        $dbPath = config('database.connections.sqlite.database');
        File::copy($path, $dbPath);

        Notification::make()
            ->title("База данных восстановлена из {$safe}")
            ->success()
            ->send();

        return redirect(static::getUrl());
    }

    public function deleteSnapshot(string $fileName): void
    {
        $safe = basename($fileName);
        $path = DatabaseBackupService::backupDir() . DIRECTORY_SEPARATOR . $safe;
        if (File::exists($path)) {
            File::delete($path);
            Notification::make()->title("Копия {$safe} удалена")->info()->send();
        }
    }

    public function getStatsProperty(): array
    {
        return array(
            'companies' => Company::count(),
            'vehicles' => Vehicle::count(),
            'orders' => Order::count(),
            'products' => Product::count(),
            'invoices' => Invoice::count(),
        );
    }

    public function getSnapshotsProperty(): array
    {
        return DatabaseBackupService::listSnapshots();
    }
}