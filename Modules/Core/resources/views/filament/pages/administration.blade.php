<x-filament-panels::page>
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
                    <a href="{{ url('/admin/shield/roles') }}" class="text-primary-600 hover:underline">
                        &bull; Роли и матрица прав доступа (Shield)
                    </a>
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