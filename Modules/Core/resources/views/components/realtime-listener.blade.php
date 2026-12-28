<script>
(function () {
    if (window.__obicrmWsStarted) return;
    window.__obicrmWsStarted = true;

    const appKey = @json(config('reverb.apps.apps.0.key', env('REVERB_APP_KEY', 'obicrm_ws_key_2026')));
    const host = window.location.hostname || '127.0.0.1';
    const port = @json(env('REVERB_PORT', 8080));
    const protocol = window.location.protocol === 'https:' ? 'wss' : 'ws';
    const wsUrl = `${protocol}://${host}:${port}/app/${appKey}?protocol=7&client=js&version=8.4.0&flash=false`;

    let lastAppliedTick = null;
    let wsConnected = false;

    const entityNames = {
        Order: 'Заявка / Наряд',
        Invoice: 'Счёт на оплату',
        Vehicle: 'Транспортное средство',
        Product: 'Номенклатура',
        ProductType: 'Тип позиции',
        ProductSerial: 'Серийный номер (СКЗИ / ТО)',
        StockDocument: 'Складской документ',
        Company: 'Контрагент',
        AiAgent: 'AI-агент',
        McpEndpoint: 'Точка подключения MCP'
    };

    function applyRealtimeUpdate(data) {
        if (window.Livewire) {
            try {
                window.Livewire.dispatch('$refresh');
            } catch (e) {}
            window.Livewire.all().forEach(function (component) {
                try {
                    if (typeof component.$refresh === 'function') {
                        component.$refresh();
                    }
                } catch (e) {}
            });
        }

        if (window.FilamentNotification && data && data.entity) {
            const title = (entityNames[data.entity] || data.entity) + (data.label ? ': ' + data.label : '');
            new window.FilamentNotification()
                .title(title)
                .body('Обновлено в реальном времени')
                .info()
                .duration(3000)
                .send();
        }
    }

    function connectWebSocket() {
        let socket;
        try {
            socket = new WebSocket(wsUrl);
        } catch (e) {
            return;
        }

        socket.onopen = function () {
            wsConnected = true;
            socket.send(JSON.stringify({
                event: 'pusher:subscribe',
                data: { auth: '', channel: 'obicrm.realtime' }
            }));
        };

        socket.onmessage = function (event) {
            try {
                const payload = JSON.parse(event.data);
                if (payload.event === 'pusher:ping') {
                    socket.send(JSON.stringify({ event: 'pusher:pong', data: {} }));
                    return;
                }
                if (payload.event === 'record.updated') {
                    const data = typeof payload.data === 'string' ? JSON.parse(payload.data) : payload.data;
                    applyRealtimeUpdate(data);
                }
            } catch (e) {}
        };

        socket.onclose = function () {
            wsConnected = false;
            setTimeout(connectWebSocket, 4000);
        };
    }

    setInterval(function () {
        if (wsConnected || document.hidden) return;
        fetch('/realtime/pulse', { headers: { 'Accept': 'application/json' }, cache: 'no-store' })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (data) {
                if (!data || typeof data.tick === 'undefined') return;
                if (lastAppliedTick === null) {
                    lastAppliedTick = data.tick;
                    return;
                }
                if (data.tick > lastAppliedTick) {
                    lastAppliedTick = data.tick;
                    applyRealtimeUpdate(data);
                }
            })
            .catch(function () {});
    }, 1500);

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', connectWebSocket);
    } else {
        connectWebSocket();
    }
})();
</script>