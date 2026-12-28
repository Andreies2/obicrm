<?php

namespace Modules\Core\Filament\Pages;

use Filament\Actions\Action;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Artisan;
use Modules\Core\Models\SystemSetting;

class AdministrationPage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';
    protected static ?string $navigationGroup = 'Администрирование';
    protected static ?string $navigationLabel = 'Панель администрирования';
    protected static ?string $title = 'Администрирование ObiCRM';
    protected static ?int $navigationSort = 1;

    protected static string $view = 'core::filament.pages.administration';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('system_settings')
                ->label('Системные настройки')
                ->icon('heroicon-o-adjustments-horizontal')
                ->color('gray')
                ->form([
                    Forms\Components\TextInput::make('crm_name')
                        ->label('Название системы')
                        ->default(fn () => SystemSetting::getValue('crm_name', 'ObiCRM'))
                        ->required(),
                    Forms\Components\TextInput::make('portal_url')
                        ->label('Адрес клиентского портала')
                        ->default(fn () => SystemSetting::getValue('portal_url', '/portal'))
                        ->required(),
                    Forms\Components\Toggle::make('portal_registration')
                        ->label('Разрешить самостоятельную регистрацию в портале')
                        ->default(fn () => (bool) SystemSetting::getValue('portal_registration', false)),
                    Forms\Components\TextInput::make('ai_provider')
                        ->label('Основной ИИ-провайдер (GigaChat / YandexGPT)')
                        ->default(fn () => SystemSetting::getValue('ai_provider', 'GigaChat')),
                    Forms\Components\TextInput::make('mcp_endpoint')
                        ->label('MCP Endpoint URL')
                        ->default(fn () => SystemSetting::getValue('mcp_endpoint', '/api/v1/mcp')),
                ])
                ->action(function (array $data): void {
                    foreach ($data as $k => $v) {
                        SystemSetting::setValue($k, $v);
                    }
                    Notification::make()->title('Системные настройки сохранены')->success()->send();
                }),

            Action::make('clear_cache')
                ->label('Очистить кэш')
                ->icon('heroicon-o-sparkles')
                ->color('warning')
                ->action(function (): void {
                    Artisan::call('optimize:clear');
                    Notification::make()->title('Кэш сервера успешно очищен')->success()->send();
                }),

            Action::make('rebuild_app')
                ->label('Перестроить ПО')
                ->icon('heroicon-o-arrow-path')
                ->color('primary')
                ->requiresConfirmation()
                ->action(function (): void {
                    Artisan::call('shield:generate', ['--all' => true, '--panel' => 'admin']);
                    Artisan::call('optimize:clear');
                    Notification::make()->title('Права доступа и кэш перестроены')->success()->send();
                }),
        ];
    }
}