<?php

namespace Modules\Core\Filament\Pages;

use Filament\Actions\Action;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Modules\Core\Models\SystemSetting;
use Modules\Core\Services\SystemUpdateService;

class AdministrationPage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';
    protected static ?string $navigationGroup = 'Администрирование';
    protected static bool $shouldRegisterNavigation = false;
    protected static ?string $navigationLabel = 'Панель администрирования';
    protected static ?string $title = 'Администрирование ObiCRM';
    protected static ?int $navigationSort = 1;

    protected static string $view = 'core::filament.pages.administration';

    

    public static function defaultMenuItems(): array
    {
        return [
            ['group' => 'Справочники и клиенты', 'label' => 'Контрагенты ГЛОНАССSoft', 'visible' => true],
            ['group' => 'Справочники и клиенты', 'label' => 'Контрагенты', 'visible' => true],
            ['group' => 'Справочники и клиенты', 'label' => 'Наши организации', 'visible' => true],
            ['group' => 'Автопарк и телематика', 'label' => 'Карты', 'visible' => true],
            ['group' => 'Автопарк и телематика', 'label' => 'Транспортные средства', 'visible' => true],
            ['group' => 'Автопарк и телематика', 'label' => 'Карта автопарка', 'visible' => true],
            ['group' => 'Автопарк и телематика', 'label' => 'Серверы телематики', 'visible' => true],
            ['group' => 'Склад и оборудование', 'label' => 'Склады', 'visible' => true],
            ['group' => 'Склад и оборудование', 'label' => 'Типы позиций', 'visible' => true],
            ['group' => 'Склад и оборудование', 'label' => 'Номенклатура и услуги', 'visible' => true],
            ['group' => 'Склад и оборудование', 'label' => 'Серийные номера (СКЗИ / ТО)', 'visible' => true],
            ['group' => 'Склад и оборудование', 'label' => 'Складские документы', 'visible' => true],
            ['group' => 'Заявки и работы', 'label' => 'Заявки и наряды', 'visible' => true],
            ['group' => 'Заявки и работы', 'label' => 'Бонусы сотрудников', 'visible' => true],
            ['group' => 'Биллинг и 1С', 'label' => 'Банк и выписки 1С', 'visible' => true],
            ['group' => 'Биллинг и 1С', 'label' => 'Учёт абонплаты ГЛОНАССSoft', 'visible' => true],
            ['group' => 'Биллинг и 1С', 'label' => 'Счета на оплату', 'visible' => true],
            ['group' => 'Биллинг и 1С', 'label' => 'Тарифы мониторинга', 'visible' => true],
            ['group' => 'Биллинг и 1С', 'label' => 'Подписки ТС', 'visible' => true],
            ['group' => 'AI Agent RU', 'label' => 'AI-агенты', 'visible' => true],
            ['group' => 'AI Agent RU', 'label' => 'База знаний ИИ', 'visible' => true],
            ['group' => 'AI Agent RU', 'label' => 'Журнал диалогов AI', 'visible' => true],
            ['group' => 'Коммуникации', 'label' => 'Чаты', 'visible' => true],
            ['group' => 'Коммуникации', 'label' => 'Каналы связи и боты', 'visible' => true],
            ['group' => 'Коммуникации', 'label' => 'Входящие и диалоги', 'visible' => true],
            ['group' => 'MCP-сервер', 'label' => 'Точки подключения MCP', 'visible' => true],
        ];
    }

    protected function getHeaderActions(): array
    {
        $status = Cache::get('obicrm_update_check_status', array());
        $hasUpdate = (bool) ($status['has_update'] ?? false);

        return [
            Action::make('check_updates')
                ->label('Проверить обновления')
                ->icon('heroicon-o-arrow-path')
                ->color('info')
                ->size('sm')
                ->action(function () {
                    $res = SystemUpdateService::checkUpdates();
                    Notification::make()
                        ->title($res['has_update'] ? 'Найдено новое обновление!' : 'Проверка завершена')
                        ->body($res['message'])
                        ->{$res['ok'] ? ($res['has_update'] ? 'warning' : 'success') : 'danger'}()
                        ->persistent()
                        ->send();
                    return redirect(static::getUrl());
                }),

            Action::make('install_update')
                ->label('Скачать и установить обновление')
                ->icon('heroicon-o-cloud-arrow-down')
                ->color('success')
                ->size('sm')
                ->visible($hasUpdate)
                ->requiresConfirmation()
                ->modalHeading('Скачать и установить обновление ObiCRM?')
                ->modalDescription('Система автоматически создаст резервную копию базы данных, загрузит изменения из GitHub, выполнит миграции и обновит кэш.')
                ->action(function () {
                    $res = SystemUpdateService::installUpdate();
                    Notification::make()
                        ->title($res['ok'] ? 'Обновление установлено' : 'Ошибка обновления')
                        ->body($res['message'])
                        ->{$res['ok'] ? 'success' : 'danger'}()
                        ->persistent()
                        ->send();
                    return redirect(static::getUrl());
                }),

            Action::make('system_settings')
                ->label('Настройки системы и интерфейса')
                ->icon('heroicon-o-adjustments-horizontal')
                ->color('gray')
                ->modalWidth('4xl')
                ->form([
                    Forms\Components\Tabs::make('settings_tabs')->tabs([
                        Forms\Components\Tabs\Tab::make('Общие')->schema([
                            Forms\Components\TextInput::make('crm_name')
                                ->label('Название системы')
                                ->default(fn () => SystemSetting::getValue('crm_name', 'ObiCRM'))
                                ->required(),
                            Forms\Components\TextInput::make('footer_text')
                                ->label('Текст в нижней части экрана (подвал)')
                                ->default(fn () => SystemSetting::getValue('footer_text', '© ObiCRM — Управление автопарком и бизнесом')),
                            Forms\Components\TextInput::make('portal_url')
                                ->label('Адрес клиентского портала')
                                ->default(fn () => SystemSetting::getValue('portal_url', '/portal'))
                                ->required(),
                            Forms\Components\Toggle::make('portal_registration')
                                ->label('Разрешить самостоятельную регистрацию в портале')
                                ->default(fn () => (bool) SystemSetting::getValue('portal_registration', false)),
                        ])->columns(2),

                        Forms\Components\Tabs\Tab::make('Логотип и страница входа')->schema([
                            Forms\Components\FileUpload::make('brand_logo')
                                ->label('Логотип приложения (в шапке и на входе)')
                                ->image()
                                ->directory('branding')
                                ->default(fn () => SystemSetting::getValue('brand_logo')),
                            Forms\Components\FileUpload::make('brand_favicon')
                                ->label('Иконка вкладки браузера (Favicon)')
                                ->image()
                                ->directory('branding')
                                ->default(fn () => SystemSetting::getValue('brand_favicon')),
                            Forms\Components\TextInput::make('brand_logo_height')
                                ->label('Высота логотипа (например: 2.5rem или 40px)')
                                ->default(fn () => SystemSetting::getValue('brand_logo_height', '2.25rem')),
                            Forms\Components\FileUpload::make('login_bg_image')
                                ->label('Фоновое изображение страницы авторизации')
                                ->image()
                                ->directory('branding')
                                ->default(fn () => SystemSetting::getValue('login_bg_image')),
                        ])->columns(2),
                        Forms\Components\Tabs\Tab::make('Темы и боковое меню')->schema([
                            Forms\Components\Select::make('theme_color')
                                ->label('Основной цвет темы')
                                ->options([
                                    'amber' => 'Янтарный (Amber — по умолчанию)',
                                    'blue' => 'Синий корпоративный (Blue)',
                                    'emerald' => 'Изумрудный (Emerald)',
                                    'indigo' => 'Индиго (Indigo)',
                                    'rose' => 'Рубиновый (Rose)',
                                    'slate' => 'Графитовый строгий (Slate)',
                                ])
                                ->default(fn () => SystemSetting::getValue('theme_color', 'amber'))
                                ->required(),
                            Forms\Components\Select::make('sidebar_style')
                                ->label('Тип навигационного меню')
                                ->options([
                                    'collapsible' => 'Левое боковое сворачиваемое (по умолчанию)',
                                    'fully_collapsible' => 'Левое боковое полностью скрываемое',
                                    'fixed' => 'Левое боковое фиксированное',
                                    'top_navigation' => 'Верхнее горизонтальное меню (как в EspoCRM)',
                                ])
                                ->default(fn () => SystemSetting::getValue('sidebar_style', 'collapsible'))
                                ->required(),
                            Forms\Components\TextInput::make('sidebar_width')
                                ->label('Ширина бокового меню (например: 18rem или 280px)')
                                ->default(fn () => SystemSetting::getValue('sidebar_width', '18rem')),
                            Forms\Components\Textarea::make('custom_css')
                                ->label('Пользовательские стили (Custom CSS)')
                                ->placeholder('.fi-sidebar { border-right: 1px solid #e5e7eb; }')
                                ->rows(4)
                                ->columnSpanFull()
                                ->default(fn () => SystemSetting::getValue('custom_css', '')),
                        ])->columns(2),

                        Forms\Components\Tabs\Tab::make('Конструктор пунктов меню')->schema([
                            Forms\Components\Repeater::make('menu_builder')
                                ->label('Порядок, группировка и видимость разделов (перетаскивайте для сортировки)')
                                ->schema([
                                    Forms\Components\TextInput::make('group')->label('Группа меню')->required(),
                                    Forms\Components\TextInput::make('label')->label('Название пункта')->disabled()->dehydrated(),
                                    Forms\Components\Toggle::make('visible')->label('Показывать')->default(true)->inline(false),
                                ])
                                ->columns(3)
                                ->addable(false)
                                ->deletable(false)
                                ->reorderable()
                                ->default(function () {
                                    $saved = SystemSetting::getValue('menu_builder');
                                    return is_string($saved) ? (json_decode($saved, true) ?: self::defaultMenuItems()) : self::defaultMenuItems();
                                }),
                        ]),
                    ]),
                ])
                ->action(function (array $data): void {
                    foreach ($data as $k => $v) {
                        SystemSetting::setValue($k, $v);
                    }
                    Notification::make()->title('Настройки системы и интерфейса сохранены')->success()->send();
                }),

            Action::make('clear_cache')
                ->label('Очистить кэш')
                ->icon('heroicon-o-sparkles')
                ->color('warning')
                ->action(function () {
                    Artisan::call('optimize:clear');
                    Notification::make()->title('Кэш сервера успешно очищен')->success()->send();
                }),

            Action::make('rebuild_app')
                ->label('Перестроить ПО')
                ->icon('heroicon-o-arrow-path')
                ->color('primary')
                ->requiresConfirmation()
                ->action(function () {
                    Artisan::call('shield:generate', ['--all' => true, '--panel' => 'admin']);
                    Artisan::call('optimize:clear');
                    Notification::make()->title('Права доступа и кэш перестроены')->success()->send();
                }),
        ];
    }
}