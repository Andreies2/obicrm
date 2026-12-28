<x-filament-panels::page>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        {{-- Блок 1: Система --}}
        <div class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 overflow-hidden shadow-sm">
            <div class="px-5 py-3.5 border-b border-gray-200 dark:border-gray-700 font-semibold text-base">
                Система
            </div>
            <div class="divide-y divide-gray-100 dark:divide-gray-800">
                <button type="button" wire:click="mountAction('system_settings')" class="w-full text-left px-5 py-3 hover:bg-gray-50 dark:hover:bg-gray-800/60 flex items-start gap-3 transition">
                    <x-heroicon-o-cog-6-tooth class="w-5 h-5 text-amber-500 shrink-0 mt-0.5" />
                    <div>
                        <div class="font-medium text-sm">Настройки системы</div>
                        <div class="text-xs text-gray-500">Название CRM, адрес портала, провайдеры ИИ и MCP.</div>
                    </div>
                </button>
                <a href="{{ \Modules\Counterparties\Filament\Resources\OwnCompanyResource::getUrl() }}" class="px-5 py-3 hover:bg-gray-50 dark:hover:bg-gray-800/60 flex items-start gap-3 transition">
                    <x-heroicon-o-briefcase class="w-5 h-5 text-amber-500 shrink-0 mt-0.5" />
                    <div>
                        <div class="font-medium text-sm">Наши организации (1С и НДС)</div>
                        <div class="text-xs text-gray-500">Реквизиты поставщиков, ставки НДС, печать и подпись для счетов.</div>
                    </div>
                </a>
                <button type="button" wire:click="mountAction('clear_cache')" class="w-full text-left px-5 py-3 hover:bg-gray-50 dark:hover:bg-gray-800/60 flex items-start gap-3 transition">
                    <x-heroicon-o-sparkles class="w-5 h-5 text-amber-500 shrink-0 mt-0.5" />
                    <div>
                        <div class="font-medium text-sm">Очистить кэш</div>
                        <div class="text-xs text-gray-500">Сбросить кэш конфигурации, маршрутов, шаблонов и Filament.</div>
                    </div>
                </button>
                <button type="button" wire:click="mountAction('rebuild_app')" class="w-full text-left px-5 py-3 hover:bg-gray-50 dark:hover:bg-gray-800/60 flex items-start gap-3 transition">
                    <x-heroicon-o-arrow-path class="w-5 h-5 text-amber-500 shrink-0 mt-0.5" />
                    <div>
                        <div class="font-medium text-sm">Перестроить ПО</div>
                        <div class="text-xs text-gray-500">Перегенерировать матрицу прав доступа и пересобрать кэш сервера.</div>
                    </div>
                </button>
            </div>
        </div>

        {{-- Блок 2: Пользователи --}}
        <div class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 overflow-hidden shadow-sm">
            <div class="px-5 py-3.5 border-b border-gray-200 dark:border-gray-700 font-semibold text-base">
                Пользователи и доступ
            </div>
            <div class="divide-y divide-gray-100 dark:divide-gray-800">
                <a href="{{ \Modules\Core\Filament\Resources\UserResource::getUrl() }}" class="px-5 py-3 hover:bg-gray-50 dark:hover:bg-gray-800/60 flex items-start gap-3 transition">
                    <x-heroicon-o-users class="w-5 h-5 text-amber-500 shrink-0 mt-0.5" />
                    <div>
                        <div class="font-medium text-sm">Пользователи</div>
                        <div class="text-xs text-gray-500">Управление сотрудниками, привязка личных складов и мессенджеров.</div>
                    </div>
                </a>
                <a href="{{ \App\Filament\Resources\RoleResource::getUrl() }}" class="px-5 py-3 hover:bg-gray-50 dark:hover:bg-gray-800/60 flex items-start gap-3 transition">
                    <x-heroicon-o-shield-check class="w-5 h-5 text-amber-500 shrink-0 mt-0.5" />
                    <div>
                        <div class="font-medium text-sm">Роли и права (Shield)</div>
                        <div class="text-xs text-gray-500">Матрица прав доступа к разделам, действиям и записям.</div>
                    </div>
                </a>
                <a href="{{ \App\Filament\Resources\ApiKeyResource::getUrl() }}" class="px-5 py-3 hover:bg-gray-50 dark:hover:bg-gray-800/60 flex items-start gap-3 transition">
                    <x-heroicon-o-key class="w-5 h-5 text-amber-500 shrink-0 mt-0.5" />
                    <div>
                        <div class="font-medium text-sm">API пользователи и ключи (Sanctum)</div>
                        <div class="text-xs text-gray-500">Токены доступа для 1С, мобильного приложения и внешних интеграций.</div>
                    </div>
                </a>
                <a href="{{ \Modules\Orders\Filament\Resources\UserServiceBonusResource::getUrl() }}" class="px-5 py-3 hover:bg-gray-50 dark:hover:bg-gray-800/60 flex items-start gap-3 transition">
                    <x-heroicon-o-currency-dollar class="w-5 h-5 text-amber-500 shrink-0 mt-0.5" />
                    <div>
                        <div class="font-medium text-sm">Схемы бонусов мастеров</div>
                        <div class="text-xs text-gray-500">Индивидуальные проценты и фиксированные ставки сотрудников по услугам.</div>
                    </div>
                </a>
            </div>
        </div>

        {{-- Блок 3: Индивидуальная настройка (Studio) --}}
        <div class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 overflow-hidden shadow-sm">
            <div class="px-5 py-3.5 border-b border-gray-200 dark:border-gray-700 font-semibold text-base">
                Индивидуальная настройка (Studio)
            </div>
            <div class="divide-y divide-gray-100 dark:divide-gray-800">
                <a href="{{ \Modules\Studio\Filament\Resources\CustomEntityResource::getUrl() }}" class="px-5 py-3 hover:bg-gray-50 dark:hover:bg-gray-800/60 flex items-start gap-3 transition">
                    <x-heroicon-o-wrench-screwdriver class="w-5 h-5 text-amber-500 shrink-0 mt-0.5" />
                    <div>
                        <div class="font-medium text-sm">Управление объектами и полями</div>
                        <div class="text-xs text-gray-500">Создавайте сущности и добавляйте поля в карточки без правки кода.</div>
                    </div>
                </a>
                <a href="{{ \Modules\Studio\Filament\Resources\CustomDictionaryResource::getUrl() }}" class="px-5 py-3 hover:bg-gray-50 dark:hover:bg-gray-800/60 flex items-start gap-3 transition">
                    <x-heroicon-o-list-bullet class="w-5 h-5 text-amber-500 shrink-0 mt-0.5" />
                    <div>
                        <div class="font-medium text-sm">Справочники списков</div>
                        <div class="text-xs text-gray-500">Управление выпадающими списками значений для пользовательских полей.</div>
                    </div>
                </a>
            </div>
        </div>

        {{-- Блок 4: Портал клиентов и ИИ --}}
        <div class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 overflow-hidden shadow-sm">
            <div class="px-5 py-3.5 border-b border-gray-200 dark:border-gray-700 font-semibold text-base">
                Портал клиентов и ИИ
            </div>
            <div class="divide-y divide-gray-100 dark:divide-gray-800">
                <a href="/portal" target="_blank" class="px-5 py-3 hover:bg-gray-50 dark:hover:bg-gray-800/60 flex items-start gap-3 transition">
                    <x-heroicon-o-globe-alt class="w-5 h-5 text-amber-500 shrink-0 mt-0.5" />
                    <div>
                        <div class="font-medium text-sm">Открыть клиентский портал (/portal)</div>
                        <div class="text-xs text-gray-500">Личный кабинет контрагентов: автопарк, заявки и счета 1С.</div>
                    </div>
                </a>
                <a href="{{ \Modules\Core\Filament\Resources\UserResource::getUrl('index', ['tableFilters[user_type][value]' => 'client']) }}" class="px-5 py-3 hover:bg-gray-50 dark:hover:bg-gray-800/60 flex items-start gap-3 transition">
                    <x-heroicon-o-user-group class="w-5 h-5 text-amber-500 shrink-0 mt-0.5" />
                    <div>
                        <div class="font-medium text-sm">Пользователи портала</div>
                        <div class="text-xs text-gray-500">Учётные записи представителей контрагентов с привязкой к организации.</div>
                    </div>
                </a>
                <a href="{{ \Modules\AiAgents\Filament\Resources\AiAgentResource::getUrl() }}" class="px-5 py-3 hover:bg-gray-50 dark:hover:bg-gray-800/60 flex items-start gap-3 transition">
                    <x-heroicon-o-cpu-chip class="w-5 h-5 text-amber-500 shrink-0 mt-0.5" />
                    <div>
                        <div class="font-medium text-sm">ИИ-агенты (GigaChat / YandexGPT)</div>
                        <div class="text-xs text-gray-500">Управление ИИ-агентами, базой знаний и журналом диалогов.</div>
                    </div>
                </a>
                <a href="{{ \Modules\AiAgents\Filament\Resources\McpEndpointResource::getUrl() }}" class="px-5 py-3 hover:bg-gray-50 dark:hover:bg-gray-800/60 flex items-start gap-3 transition">
                    <x-heroicon-o-server-stack class="w-5 h-5 text-amber-500 shrink-0 mt-0.5" />
                    <div>
                        <div class="font-medium text-sm">MCP-сервер (точки подключения)</div>
                        <div class="text-xs text-gray-500">Настройка адресов подключения для ИИ-агентов и прав инструментов CRM.</div>
                    </div>
                </a>
            </div>
        </div>
    </div>
</x-filament-panels::page>