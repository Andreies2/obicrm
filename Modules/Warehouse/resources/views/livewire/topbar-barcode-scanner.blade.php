<div class="relative flex items-center mr-1"
    x-data="{
        manualOpen: false,
        manualCode: '',
        buffer: '',
        lastTime: 0,
        playBeep(ok = true) {
            try {
                const ctx = new (window.AudioContext || window.webkitAudioContext)();
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.value = ok ? 1040 : 420;
                gain.gain.value = 0.08;
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start();
                setTimeout(() => { osc.stop(); ctx.close(); }, ok ? 110 : 240);
            } catch (e) {}
        },
        initScanner() {
            if (window._obicrmScannerBound) return;
            window._obicrmScannerBound = true;

            window.addEventListener('keydown', (e) => {
                const tag = (e.target && e.target.tagName) ? e.target.tagName.toLowerCase() : '';
                if (tag === 'input' || tag === 'textarea' || tag === 'select' || e.target?.isContentEditable) {
                    return;
                }

                const now = Date.now();
                if (now - this.lastTime > 80) {
                    this.buffer = '';
                }
                this.lastTime = now;

                if (e.key === 'Enter' && this.buffer.length >= 4) {
                    e.preventDefault();
                    const code = this.buffer;
                    this.buffer = '';
                    this.playBeep(true);
                    $wire.handleScan(code);
                    return;
                }

                if (e.key.length === 1 && !e.ctrlKey && !e.altKey && !e.metaKey) {
                    this.buffer += e.key;
                }
            });
        }
    }"
    x-init="initScanner()">

    <button type="button" @click="manualOpen = !manualOpen; $nextTick(() => $refs.scanInput?.focus())"
        title="Сканер штрихкодов и QR-кодов (поддерживается USB / Bluetooth считыватель)"
        class="p-2 rounded-full text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 transition flex items-center gap-1">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0 1 3.75 9.375v-4.5ZM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 0 1-1.125-1.125v-4.5ZM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0 1 13.5 9.375v-4.5Z" />
            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 6.75h.75v.75h-.75v-.75ZM6.75 16.5h.75v.75h-.75v-.75ZM16.5 6.75h.75v.75h-.75v-.75ZM13.5 13.5h.75v.75h-.75v-.75ZM13.5 19.5h.75v.75h-.75v-.75ZM19.5 13.5h.75v.75h-.75v-.75ZM19.5 19.5h.75v.75h-.75v-.75ZM16.5 16.5h.75v.75h-.75v-.75Z" />
        </svg>
    </button>

    <div x-show="manualOpen" @click.away="manualOpen = false" style="display:none; position: fixed; top: 64px; right: 64px; z-index: 9998; width: 320px;"
        class="rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 shadow-2xl p-3.5">
        <div class="text-xs font-bold text-gray-700 dark:text-gray-200 mb-1">
            Сканер штрихкодов и QR (WMS)
        </div>
        <p class="text-[11px] text-gray-400 mb-2.5">
            Считайте код сканером на любой странице CRM или введите вручную ниже:
        </p>
        <form @submit.prevent="if (manualCode.trim()) { $wire.handleScan(manualCode); manualCode = ''; manualOpen = false; }" class="flex gap-1.5">
            <input x-ref="scanInput" type="text" x-model="manualCode" placeholder="Штрихкод / QR / СКЗИ / VIN..."
                class="flex-1 rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs px-3 py-1.5" />
            <button type="submit" class="px-3 py-1.5 rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold">
                Найти
            </button>
        </form>
    </div>
    @if ($modalOpen)
        <div style="position: fixed; inset: 0; z-index: 9999; background: rgba(15,23,42,0.55); display: flex; align-items: center; justify-content: center; padding: 16px;">
            <div class="w-full max-w-lg rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 shadow-2xl overflow-hidden">
                <div class="px-5 py-3.5 bg-gray-50 dark:bg-gray-950 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 rounded-md text-[11px] font-bold {{ ($result['found'] ?? false) ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">
                            {{ ($result['found'] ?? false) ? ($result['badge'] ?? 'Найдено в системе') : 'Не найдено в базе' }}
                        </span>
                        <span class="text-xs font-mono text-gray-500">{{ $scannedCode }}</span>
                    </div>
                    <button type="button" wire:click="closeModal" class="text-gray-400 hover:text-gray-700 font-bold text-lg">&times;</button>
                </div>

                <div class="p-5">
                    @if ($result['found'] ?? false)
                        <h3 class="text-base font-bold text-gray-900 dark:text-white mb-3">{{ $result['title'] }}</h3>

                        @if (! empty($result['details']))
                            <div class="rounded-xl bg-gray-50 dark:bg-gray-800/70 p-3 space-y-1.5 text-xs mb-4">
                                @foreach ($result['details'] as $k => $v)
                                    <div class="flex justify-between gap-4">
                                        <span class="text-gray-500">{{ $k }}:</span>
                                        <span class="font-semibold text-gray-900 dark:text-white text-right">{{ $v }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <div class="flex items-center justify-end gap-2">
                            <button type="button" wire:click="closeModal" class="px-4 py-2 rounded-xl border border-gray-300 dark:border-gray-700 text-xs font-medium">
                                Закрыть
                            </button>
                            <a href="{{ $result['url'] }}" class="px-4 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold">
                                Открыть карточку &rarr;
                            </a>
                        </div>
                    @else
                        <div class="mb-4">
                            <h3 class="text-base font-bold text-gray-900 dark:text-white">Код «{{ $scannedCode }}» отсутствует на складе</h3>
                            <p class="text-xs text-gray-500 mt-1">
                                Хотите сразу оприходовать и добавить эту позицию в номенклатуру склада?
                            </p>
                        </div>

                        <form wire:submit.prevent="saveNewProduct" class="space-y-3 text-xs">
                            <div>
                                <label class="block font-semibold mb-1">Наименование товара / оборудования *</label>
                                <input type="text" wire:model.defer="newName" placeholder="Например: Блок СКЗИ НКМ-2.11 или Тахограф АТОЛ Drive 5"
                                    class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm px-3 py-2" required />
                            </div>

                            <div class="grid grid-cols-3 gap-2">
                                <div>
                                    <label class="block font-semibold mb-1">Ед. изм.</label>
                                    <input type="text" wire:model.defer="newUnit" class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs px-3 py-2" />
                                </div>
                                <div>
                                    <label class="block font-semibold mb-1">Закупка (₽)</label>
                                    <input type="number" step="0.01" wire:model.defer="newPurchasePrice" class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs px-3 py-2" />
                                </div>
                                <div>
                                    <label class="block font-semibold mb-1">Продажа (₽)</label>
                                    <input type="number" step="0.01" wire:model.defer="newPrice" class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs px-3 py-2" />
                                </div>
                            </div>

                            <label class="flex items-center gap-2 pt-1">
                                <input type="checkbox" wire:model="createSerial" class="rounded border-gray-300 text-primary-600" />
                                <span>Также поставить этот серийный номер на приход на основной склад</span>
                            </label>

                            <div class="flex items-center justify-end gap-2 pt-2">
                                <button type="button" wire:click="closeModal" class="px-4 py-2 rounded-xl border border-gray-300 dark:border-gray-700 font-medium">
                                    Отмена
                                </button>
                                <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold">
                                    + Добавить в позиции на склад
                                </button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>