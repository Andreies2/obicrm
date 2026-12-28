<x-filament-panels::page>
    <div wire:poll.15s class="space-y-4">
        <link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}" />

        <div style="display: grid; grid-template-columns: minmax(0, 1fr) 300px; gap: 16px;">
            <div wire:ignore class="rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 overflow-hidden shadow-xs">
                <div id="obicrm-fleet-map" style="height: 600px; width: 100%; z-index: 1;"></div>
            </div>

            <div class="rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 p-4 overflow-y-auto" style="max-height: 600px;">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="font-bold text-sm">ТС на карте ({{ count($this->vehicles) }})</h3>
                    <button type="button" wire:click="$refresh" class="text-xs text-primary-600 hover:underline font-medium">
                        Обновить
                    </button>
                </div>

                <div class="space-y-2">
                    @forelse ($this->vehicles as $v)
                        <button type="button"
                            onclick="window.focusObicrmVehicle && window.focusObicrmVehicle({{ (float) $v->last_lat }}, {{ (float) $v->last_lng }}, {{ (int) $v->id }})"
                            class="w-full text-left p-2.5 rounded-xl border border-gray-200 dark:border-gray-800 hover:border-primary-500 transition text-xs">
                            <div class="font-bold text-gray-900 dark:text-white">{{ $v->plate_number }}</div>
                            <div class="text-gray-500">{{ trim(($v->brand ?? '') . ' ' . ($v->model ?? '')) }}</div>
                            <div class="text-[11px] text-emerald-600 mt-1">
                                Скорость: {{ $v->last_speed ?? 0 }} км/ч
                            </div>
                        </button>
                    @empty
                        <div class="text-xs text-gray-400 text-center py-8">
                            Нет ТС с координатами GPS/ГЛОНАСС. Подключите сервер телематики (Wialon / Fort / АвтоГРАФ) или укажите координаты в карточке ТС.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <script src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>
        <script>
            (function () {
                const vehiclesData = @json($this->vehicles);

                function bootFleetMap() {
                    const el = document.getElementById('obicrm-fleet-map');
                    if (!el) return;
                    if (typeof L === 'undefined') {
                        setTimeout(bootFleetMap, 150);
                        return;
                    }
                    if (el._leaflet_id) {
                        return;
                    }

                    const map = L.map(el).setView([61.0998, 72.6035], 12);
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        maxZoom: 19,
                        attribution: '&copy; OpenStreetMap'
                    }).addTo(map);

                    const markersById = {};
                    const bounds = [];

                    vehiclesData.forEach(function (v) {
                        if (v.last_lat && v.last_lng) {
                            const pos = [parseFloat(v.last_lat), parseFloat(v.last_lng)];
                            bounds.push(pos);
                            const m = L.circleMarker(pos, {
                                radius: 8,
                                fillColor: '#0284c7',
                                color: '#ffffff',
                                weight: 2,
                                opacity: 1,
                                fillOpacity: 0.95
                            }).addTo(map).bindPopup('<b>' + (v.plate_number || 'ТС') + '</b><br>' + (v.brand || '') + ' ' + (v.model || '') + '<br>Скорость: ' + (v.last_speed || 0) + ' км/ч');
                            markersById[v.id] = m;
                        }
                    });

                    if (bounds.length > 0) {
                        map.fitBounds(bounds, { padding: [40, 40] });
                    }

                    window.focusObicrmVehicle = function (lat, lng, id) {
                        map.setView([lat, lng], 15);
                        if (markersById[id]) {
                            markersById[id].openPopup();
                        }
                    };

                    setTimeout(function () { map.invalidateSize(); }, 250);
                }

                bootFleetMap();
                document.addEventListener('livewire:navigated', bootFleetMap);
            })();
        </script>
    </div>
</x-filament-panels::page>