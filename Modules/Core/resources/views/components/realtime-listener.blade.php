<script>
(function () {
    if (window.__obicrmWsStarted) return;
    window.__obicrmWsStarted = true;

    const appKey = @json(config('reverb.apps.apps.0.key', env('REVERB_APP_KEY', 'obicrm_ws_key_2026')));
    const host = window.location.hostname || '127.0.0.1';
    const port = @json(env('REVERB_PORT', 8080));
    const protocol = window.location.protocol === 'https:' ? 'wss' : 'ws';
    const wsUrl = `${protocol}://${host}:${port}/app/${appKey}?protocol=7&client=js&version=8.4.0&flash=false`;

    const entityNames = {
        Order: 'Заявка / Наряд',
        Invoice: 'Счёт на оплату',
        Vehicle: 'Транспортное средство',
        ProductSerial: 'Серийный номер (СКЗИ / ТО)',
        Company: 'Контрагент',
        AiAgent: 'AI-агент',
        McpEndpoint: 'Точка подключения MCP'
    };

    function refreshAllLivewire() {
        if (!window.Livewire) return;
        window.Livewire.all().forEach(function (component) {
            try {
                component.$refresh();
            } catch (e) {}
        });
    }

    function connect() {
        let socket;
        try {
            socket = new WebSocket(wsUrl);
        } catch (e) {
            setTimeout(connect, 5000);
            return;
        }

        socket.onopen = function () {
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
                    refreshAllLivewire();

                    if (window.FilamentNotification) {
                        const title = (entityNames[data.entity] || data.entity) + ': ' + (data.label || '');
                        new window.FilamentNotification()
                            .title(title)
                            .body('Данные обновлены в реальном времени')
                            .info()
                            .duration(3000)
                            .send();
                    }
                }
            } catch (e) {}
        };

        socket.onclose = function () {
            setTimeout(connect, 3000);
        };
    }

    document.addEventListener('DOMContentLoaded', connect);
    if (document.readyState === 'complete' || document.readyState === 'interactive') {
        connect();
    }
})();
</script>