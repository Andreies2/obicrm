<x-filament-panels::page>
    @php
        $localVer = \Modules\Core\Services\SystemUpdateService::getLocalVersion();
        $updStatus = \Illuminate\Support\Facades\Cache::get('obicrm_update_check_status');
    @endphp
    <div class="mb-5 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 p-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <div class="text-sm font-bold text-gray-900 dark:text-white">
                Версия ObiCRM: <span class="font-mono text-primary-600">{{ $localVer['short_hash'] }}</span>
                @if (! empty($localVer['date']))
                    <span class="text-xs font-normal text-gray-500">({{ $localVer['date'] }})</span>
                @endif
            </div>
            <div class="text-xs text-gray-500 mt-0.5">
                @if ($updStatus)
                    {{ $updStatus['message'] }} (проверено: {{ $updStatus['checked_at'] ?? '' }})
                @else
                    {{ $localVer['message'] }} — нажмите «Проверить обновления» вверху справа.
                @endif
            </div>
        </div>
        @if (! empty($updStatus['has_update']))
            <span class="px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800">
                Доступна версия {{ $updStatus['remote']['short_hash'] ?? '' }}
            </span>
        @endif
    </div>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        {{-- Блок 1: Система и интерфейс --}}
        <x-filament::section>
            <x-slot name="heading">Система и интерфейс (UI)</x-slot>
            <x-slot name="description">Логотип, фон входа, цветовая тема, шрифты и конструктор меню</x-slot>
            <ul class="space-y-2.5 text-sm">
                <li>
                    <button type="button" wire:click="mountAction('system_settings')" class="text-primary-600 hover:underline font-medium">
                        &bull; Настройки системы, логотипа, тем и меню
                    </button>
                </li>
                <li>
                    <a href="{{ \Modules\Analytics\Filament\Resources\DashboardWidgetResource::getUrl('index') }}" class="text-primary-600 hover:underline font-medium">
                        &bull; Конструктор виджетов и графиков главной страницы
                    </a>
                </li>
                <li>
                    <a href="{{ \Modules\Telematics\Filament\Resources\TelematicsAccountResource::getUrl() }}" class="text-primary-600 hover:underline font-medium">
                        &bull; Серверы телематики (ГЛОНАССSoft / Wialon)
                    </a>
                </li>
                <li>
                    <a href="{{ \Modules\Core\Filament\Pages\DatabaseBackupPage::getUrl() }}" class="text-primary-600 hover:underline font-medium">
                        &bull; Резервное копирование и импорт базы данных
                    </a>
                </li>
                <li>
                    <button type="button" wire:click="mountAction('clear_cache')" class="text-amber-600 hover:underline">
                        &bull; Очистить кэш приложения и шаблонов
                    </button>
                </li>
                <li>
                    <button type="button" wire:click="mountAction('rebuild_app')" class="text-emerald-600 hover:underline">
                        &bull; Перестроить права доступа и конфигурацию
                    </button>
                </li>
            </ul>
        </x-filament::section>

        {{-- Блок 2: Индивидуальная настройка (Studio / EspoCRM Entity Manager) --}}
        <x-filament::section>
            <x-slot name="heading">Сущности и поля (Studio)</x-slot>
            <x-slot name="description">Создание объектов, редактирование названий, типов и секций полей</x-slot>
            <ul class="space-y-2.5 text-sm">
                <li>
                    <a href="{{ \Modules\Studio\Filament\Resources\CustomEntityResource::getUrl('index') }}" class="text-primary-600 hover:underline font-medium">
                        &bull; Менеджер сущностей и полей (Entity & Field Manager)
                    </a>
                </li>
                <li>
                    <a href="{{ \Modules\Studio\Filament\Resources\CustomEntityResource::getUrl('create') }}" class="text-primary-600 hover:underline">
                        &bull; + Создать новую сущность (объект)
                    </a>
                </li>
                <li>
                    <a href="{{ \Modules\Studio\Filament\Resources\CustomDictionaryResource::getUrl('index') }}" class="text-primary-600 hover:underline font-medium">
                        &bull; Справочники и выпадающие списки (Enum)
                    </a>
                </li>
                <li>
                    <a href="{{ \Modules\Studio\Filament\Resources\CustomEntityRecordResource::getUrl('index') }}" class="text-primary-600 hover:underline">
                        &bull; Записи пользовательских объектов
                    </a>
                </li>
            </ul>
        </x-filament::section>

        {{-- Блок 3: Пользователи, роли и интеграции --}}
        <x-filament::section>
            <x-slot name="heading">Доступ, ИИ и интеграции</x-slot>
            <x-slot name="description">Сотрудники, права Shield, API-ключи, ИИ-агенты и MCP</x-slot>
            <ul class="space-y-2.5 text-sm">
                <li>
                    <a href="{{ \Modules\Core\Filament\Resources\UserResource::getUrl('index') }}" class="text-primary-600 hover:underline font-medium">
                        &bull; Пользователи и сотрудники (админы, мастера, клиенты)
                    </a>
                </li>
                <li>
                    <a href="{{ \Modules\Core\Filament\Resources\TeamResource::getUrl('index') }}" class="text-primary-600 hover:underline font-medium">
                        &bull; Группы — Управление группами
                    </a>
                </li>
                <li>
                    <a href="{{ \Modules\Core\Filament\Resources\RoleResource::getUrl('index') }}" class="text-primary-600 hover:underline font-medium">&bull; Роли — Управление ролями и матрица прав доступа</a>
                </li>
                <li>
                    <a href="{{ \Modules\AiAgents\Filament\Resources\AiAgentResource::getUrl('index') }}" class="text-primary-600 hover:underline">
                        &bull; Настройка ИИ-агентов (GigaChat / YandexGPT)
                    </a>
                </li>
                <li>
                    <a href="{{ \Modules\AiAgents\Filament\Resources\McpEndpointResource::getUrl('index') }}" class="text-primary-600 hover:underline">
                        &bull; MCP-сервер и внешние подключения
                    </a>
                </li>
            </ul>
        </x-filament::section>
    </div>
</x-filament-panels::page>