<div style="position: fixed; right: 24px; bottom: 24px; z-index: 50;">
    @if ($isOpen)
        <div class="mb-3 w-96 max-w-[calc(100vw-3rem)] rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 shadow-2xl overflow-hidden flex flex-col" style="height: 480px;">
            <div class="px-4 py-3 bg-slate-800 text-white flex items-center justify-between">
                <div class="font-semibold text-sm truncate">
                    {{ $agent?->name ?? 'AI Ассистент' }} (GigaChat / YandexGPT)
                </div>
                <button type="button" wire:click="toggle" class="text-slate-300 hover:text-white text-lg leading-none px-1">&times;</button>
            </div>

            <div class="px-3 py-2 border-b border-gray-200 dark:border-gray-800 flex items-center gap-1.5 bg-gray-50 dark:bg-gray-950">
                <button type="button" wire:click="switchTab('chat')"
                    class="px-2.5 py-1 rounded-lg text-xs font-medium transition {{ $activeTab === 'chat' ? 'bg-blue-600 text-white' : 'text-gray-600 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-800' }}">
                    Чат
                </button>
                <button type="button" wire:click="switchTab('train')"
                    class="px-2.5 py-1 rounded-lg text-xs font-medium transition {{ $activeTab === 'train' ? 'bg-blue-600 text-white' : 'text-gray-600 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-800' }}">
                    Обучение
                </button>
                <button type="button" wire:click="switchTab('spell')"
                    class="px-2.5 py-1 rounded-lg text-xs font-medium transition {{ $activeTab === 'spell' ? 'bg-blue-600 text-white' : 'text-gray-600 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-800' }}">
                    Корректор
                </button>
            </div>

            @if ($activeTab === 'chat')
                <div class="flex-1 p-4 overflow-y-auto space-y-3 text-sm">
                    @foreach ($history as $msg)
                        <div class="flex {{ $msg['role'] === 'user' ? 'justify-end' : 'justify-start' }}">
                            <div class="max-w-[85%] rounded-xl px-3.5 py-2.5 whitespace-pre-line {{ $msg['role'] === 'user' ? 'bg-blue-600 text-white' : 'bg-gray-100 dark:bg-gray-800 text-gray-800 dark:text-gray-100 border border-gray-200 dark:border-gray-700' }}">
                                {{ $msg['text'] }}
                            </div>
                        </div>
                    @endforeach
                    <div wire:loading wire:target="sendMessage" class="text-xs text-gray-400">ИИ формирует ответ...</div>
                </div>
                <form wire:submit.prevent="sendMessage" class="p-3 border-t border-gray-200 dark:border-gray-800 flex items-center gap-2 bg-white dark:bg-gray-900">
                    <input type="text" spellcheck="true" lang="ru" wire:model.defer="message"
                        placeholder="Спросите про заявки, склад, СКЗИ, ТС..."
                        class="flex-1 rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm focus:border-blue-500 focus:ring-blue-500" />
                    <button type="submit" wire:loading.attr="disabled"
                        class="w-10 h-10 rounded-xl bg-blue-600 hover:bg-blue-700 text-white flex items-center justify-center shrink-0 transition">&rarr;</button>
                </form>
            @elseif ($activeTab === 'train')
                <form wire:submit.prevent="saveTraining" class="flex-1 p-4 overflow-y-auto space-y-3 text-xs">
                    @if ($trainNotice)
                        <div class="p-2.5 rounded-lg bg-emerald-50 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">{{ $trainNotice }}</div>
                    @endif
                    <div>
                        <label class="block font-medium mb-1">Тема / Категория</label>
                        <input type="text" spellcheck="true" lang="ru" wire:model.defer="trainTopic" placeholder="Например: Замена СКЗИ" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs" />
                    </div>
                    <div>
                        <label class="block font-medium mb-1">Типовой вопрос или ситуация *</label>
                        <textarea spellcheck="true" lang="ru" wire:model.defer="trainQuestion" rows="2" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs"></textarea>
                    </div>
                    <div>
                        <label class="block font-medium mb-1">Эталонный ответ / решение *</label>
                        <textarea spellcheck="true" lang="ru" wire:model.defer="trainAnswer" rows="3" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs"></textarea>
                    </div>
                    <button type="submit" class="w-full py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-medium text-xs">Сохранить в базу знаний ИИ</button>
                </form>
            @else
                <form wire:submit.prevent="runSpellcheck" class="flex-1 p-4 overflow-y-auto space-y-3 text-xs">
                    @if ($spellNotice)
                        <div class="p-2 rounded-lg bg-blue-50 dark:bg-blue-950 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800">{{ $spellNotice }}</div>
                    @endif
                    <div>
                        <label class="block font-medium mb-1">Исходный текст для проверки орфографии</label>
                        <textarea spellcheck="true" lang="ru" wire:model.defer="spellSource" rows="4" placeholder="Вставьте текст письма, акта или описания заявки..." class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs"></textarea>
                    </div>
                    <button type="submit" class="w-full py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-medium text-xs">Проверить орфографию и стиль</button>
                    @if ($spellResult !== '')
                        <div>
                            <label class="block font-medium mb-1">Исправленный текст:</label>
                            <textarea readonly rows="4" class="w-full rounded-lg border-emerald-300 dark:border-emerald-700 bg-emerald-50/40 dark:bg-emerald-950/40 text-xs">{{ $spellResult }}</textarea>
                        </div>
                    @endif
                </form>
            @endif
        </div>
    @endif

    <div class="flex justify-end">
        <button type="button" wire:click="toggle"
            class="w-12 h-12 rounded-full bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm shadow-lg flex items-center justify-center transition">
            AI
        </button>
    </div>
</div>