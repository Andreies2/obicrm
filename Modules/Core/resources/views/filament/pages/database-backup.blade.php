<x-filament-panels::page>
    {{-- Сводка текущей базы данных --}}
    <div class="grid grid-cols-2 sm:grid-cols-5 gap-4">
        <div class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 p-4">
            <div class="text-xs text-gray-500">Контрагенты</div>
            <div class="text-2xl font-bold mt-1">{{ $this->stats['companies'] }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 p-4">
            <div class="text-xs text-gray-500">Автопарк (ТС)</div>
            <div class="text-2xl font-bold mt-1">{{ $this->stats['vehicles'] }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 p-4">
            <div class="text-xs text-gray-500">Заявки и наряды</div>
            <div class="text-2xl font-bold mt-1">{{ $this->stats['orders'] }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 p-4">
            <div class="text-xs text-gray-500">Номенклатура</div>
            <div class="text-2xl font-bold mt-1">{{ $this->stats['products'] }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 p-4">
            <div class="text-xs text-gray-500">Счета на оплату</div>
            <div class="text-2xl font-bold mt-1">{{ $this->stats['invoices'] }}</div>
        </div>
    </div>

    {{-- Таблица сохранённых резервных копий --}}
    <x-filament::section>
        <x-slot name="heading">Сохранённые резервные копии и страховочные снимки БД</x-slot>
        <x-slot name="description">Любую копию можно скачать на компьютер для переноса или восстановить в один клик.</x-slot>

        @if (empty($this->snapshots))
            <div class="text-sm text-gray-500 py-6 text-center">
                Резервных копий пока нет. Нажмите «Создать резервную копию сейчас» в правом верхнем углу.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="border-b border-gray-200 dark:border-gray-700 text-xs uppercase text-gray-500">
                        <tr>
                            <th class="py-2.5 px-3">Имя файла</th>
                            <th class="py-2.5 px-3">Дата создания</th>
                            <th class="py-2.5 px-3">Размер</th>
                            <th class="py-2.5 px-3 text-right">Действия</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                        @foreach ($this->snapshots as $snap)
                            <tr>
                                <td class="py-2.5 px-3 font-medium">{{ $snap['name'] }}</td>
                                <td class="py-2.5 px-3 text-gray-500">{{ $snap['date'] }}</td>
                                <td class="py-2.5 px-3 text-gray-500">{{ $snap['size_mb'] }} МБ</td>
                                <td class="py-2.5 px-3 text-right space-x-3">
                                    <button type="button" wire:click="downloadSnapshot('{{ $snap['name'] }}')" class="text-primary-600 hover:underline font-medium">
                                        Скачать
                                    </button>
                                    <button type="button" wire:click="restoreSnapshot('{{ $snap['name'] }}')" wire:confirm="Восстановить базу данных из {{ $snap['name'] }}? Текущая БД будет сохранена в страховочную копию." class="text-amber-600 hover:underline font-medium">
                                        Восстановить
                                    </button>
                                    <button type="button" wire:click="deleteSnapshot('{{ $snap['name'] }}')" wire:confirm="Удалить резервную копию {{ $snap['name'] }}?" class="text-danger-600 hover:underline">
                                        Удалить
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>
</x-filament-panels::page>