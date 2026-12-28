<x-filament-panels::page>
    <link rel="stylesheet" href="https://unpkg.com" />
    <script src="https://unpkg.com"></script>

    <div class="rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden bg-white dark:bg-gray-900">
        <div id="obicrm-fleet-map" style="height: 620px; width: 100%; z-index: 1;"></div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const vehicles = @json($this->getVehiclesForMap());
            // Центр по умолчанию: Нефтеюганск / ХМАО
            const defaultCenter = [61.0998, 72.6035];
            const map = L.map('obicrm-fleet-map').setView(defaultCenter, 10);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);

            if (vehicles.length > 0) {
                const bounds = [];
                vehicles.forEach(v => {
                    const fuelText = v.fuel !== null ? `<br>Топливо: <b>${v.fuel} л</b>` : '';
                    const popup = `
                        <div style="min-width:180px">
                            <b>${v.plate}</b> (${v.model})<br>
                            Клиент: ${v.company}<br>
                            Скорость: <b>${v.speed} км/ч</b> | Зажигание: ${v.ignition ? 'Вкл' : 'Выкл'}
                            ${fuelText}<br>
                            <small>Связь: ${v.seen}</small>
                        </div>
                    `;
                    L.marker([v.lat, v.lng]).addTo(map).bindPopup(popup);
                    bounds.push([v.lat, v.lng]);
                });
                map.fitBounds(bounds, { padding:, maxZoom: 14 });
            }
        });
    </script>
</x-filament-panels::page>