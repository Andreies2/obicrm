<div class="rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-950 p-4"
    x-data="{
        draggedId: null,
        startDrag(id) { this.draggedId = id; },
        dropOnZone(zone) {
            if (this.draggedId) {
                $wire.moveField(this.draggedId, zone, 999);
                this.draggedId = null;
            }
        },
        dropBeforeField(zone, targetOrder) {
            if (this.draggedId) {
                $wire.moveField(this.draggedId, zone, targetOrder - 5);
                this.draggedId = null;
            }
        }
    }">
    <div style="display: grid; grid-template-columns: 220px minmax(0, 1fr) 260px; gap: 16px; align-items: start;">
        {{-- 1. Левая колонка: Выбор макета --}}
        <div class="rounded-xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-2.5">
            <div class="px-3 py-2 text-xs font-bold uppercase tracking-wider text-gray-400 border-b border-gray-100 dark:border-gray-800 mb-1">
                Макеты объекта
            </div>
            <nav class="space-y-0.5">
                @foreach ($this->layoutMenu as $key => $title)
                    <button type="button" wire:click="setLayout('{{ $key }}')"
                        class="w-full text-left px-3 py-2 rounded-lg text-sm transition {{ $activeLayout === $key ? 'bg-sky-50 dark:bg-sky-950/60 text-sky-600 dark:text-sky-400 font-semibold' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800' }}">
                        {{ $title }}
                    </button>
                @endforeach
            </nav>
        </div>

        {{-- 2. Центральная рабочая область: Карточка / Список выбранного макета --}}
        <div class="rounded-xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-4">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 mb-4 border-b border-gray-200 dark:border-gray-800">
                <h3 class="text-base font-bold text-gray-900 dark:text-white">
                    {{ $this->layoutMenu[$activeLayout] ?? 'Детализация' }}
                </h3>
                <div class="flex items-center gap-2">
                    <button type="button" wire:click="notifySaved"
                        class="px-3 py-1.5 rounded-lg bg-sky-600 hover:bg-sky-700 text-white text-xs font-semibold">
                        Сохранить
                    </button>
                    <button type="button" wire:click="resetDefaults"
                        class="px-3 py-1.5 rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 hover:bg-gray-50 text-xs font-medium text-gray-700 dark:text-gray-200">
                        Восстановить умолчания
                    </button>
                </div>
            </div>

            <div class="text-xs font-semibold text-gray-500 mb-2">
                Макет (перетягивайте поля из колонки справа сюда)
            </div>

            <div class="space-y-3">
                @foreach ($this->layoutState['sections'] as $zoneTitle => $zoneFields)
                    <div class="rounded-xl border border-gray-300 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-950/70 p-3"
                        @dragover.prevent
                        @drop.prevent="dropOnZone(@js($zoneTitle))">
                        @if (! $this->layoutState['is_flat'])
                            <div class="text-[11px] font-semibold text-gray-500 mb-2 flex items-center justify-between">
                                <span>Панель: {{ $zoneTitle }}</span>
                                <span class="text-gray-400 font-normal">Зона сброса</span>
                            </div>
                        @endif

                        <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; min-height: 56px;">
                            @forelse ($zoneFields as $f)
                                <div draggable="true"
                                    @dragstart="startDrag({{ $f->id }})"
                                    @dragover.prevent
                                    @drop.stop.prevent="dropBeforeField(@js($zoneTitle), {{ $f->sort_order }})"
                                    style="grid-column: span {{ (! $this->layoutState['is_flat'] && $f->column_span === 2) ? '2' : '1' }};"
                                    class="cursor-grab active:cursor-grabbing rounded-lg border border-gray-300 dark:border-gray-700 bg-gray-100 dark:bg-gray-800 px-3 py-2 text-xs flex items-center justify-between gap-2 hover:border-sky-500 hover:bg-white transition">
                                    <span class="font-medium text-gray-800 dark:text-gray-100 truncate">
                                        {{ $f->label }}
                                        @if ($f->is_required) <span class="text-red-500">*</span> @endif
                                    </span>
                                    <div class="flex items-center gap-1.5 shrink-0">
                                        @if (! $this->layoutState['is_flat'])
                                            <button type="button" wire:click="toggleSpan({{ $f->id }})"
                                                title="Ширина: 1 или 2 колонки"
                                                class="px-1.5 py-0.5 rounded bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 text-[10px] text-gray-500">
                                                {{ $f->column_span === 2 ? '100%' : '50%' }}
                                            </button>
                                        @endif
                                        <button type="button" wire:click="moveField({{ $f->id }}, '__available__', 999)"
                                            title="Убрать в Доступные поля"
                                            class="text-gray-400 hover:text-red-500 font-bold px-1">&times;</button>
                                    </div>
                                </div>
                            @empty
                                <div style="grid-column: span 2;" class="text-center text-xs text-gray-400 py-5 border border-dashed border-gray-300 dark:border-gray-700 rounded-lg">
                                    Перетащите сюда поля из колонки «Доступные поля» справа
                                </div>
                            @endforelse
                        </div>
                    </div>
                @endforeach
            </div>

            @if (! $this->layoutState['is_flat'])
                <form wire:submit.prevent="addSection" class="mt-3 flex items-center gap-2">
                    <input type="text" wire:model.defer="newSectionName" placeholder="Название новой панели..."
                        class="flex-1 rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs px-3 py-1.5" />
                    <button type="submit" title="Добавить панель"
                        class="px-3 py-1.5 rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 hover:bg-gray-50 text-sm font-bold text-sky-600">
                        +
                    </button>
                </form>
            @endif
        </div>

        {{-- 3. Правая колонка: Доступные поля --}}
        <div class="rounded-xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-3"
            @dragover.prevent
            @drop.prevent="dropOnZone('__available__')">
            <div class="text-xs font-bold text-gray-700 dark:text-gray-200 pb-2 mb-2.5 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between">
                <span>Доступные поля</span>
                <span class="text-[11px] text-gray-400">{{ count($this->layoutState['available']) }}</span>
            </div>

            <div class="space-y-1.5 max-h-[500px] overflow-y-auto pr-1">
                @forelse ($this->layoutState['available'] as $af)
                    <div draggable="true" @dragstart="startDrag({{ $af->id }})"
                        class="cursor-grab active:cursor-grabbing rounded-lg border border-gray-300 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 px-3 py-2 text-xs flex items-center justify-between gap-2 hover:border-sky-500 hover:bg-white transition">
                        <span class="font-medium text-gray-800 dark:text-gray-100 truncate">{{ $af->label }}</span>
                        <span class="text-gray-400 shrink-0">&#9776;</span>
                    </div>
                @empty
                    <div class="text-center text-xs text-gray-400 py-6">
                        Все поля размещены в макете
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>