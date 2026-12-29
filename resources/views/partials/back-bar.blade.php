<style>
    html, body { overflow-x: hidden !important; max-width: 100vw !important; }
    .fi-topbar { position: sticky !important; top: 0 !important; z-index: 40 !important; }
    .fi-main { max-width: 100% !important; overflow-x: hidden !important; }
</style>
<script>
    document.addEventListener('livewire:navigated', renderObicrmBackLink);
    document.addEventListener('DOMContentLoaded', renderObicrmBackLink);

    function renderObicrmBackLink() {
        const header = document.querySelector('.fi-header');
        if (!header) return;

        const path = window.location.pathname;
        const adminUrl = @json(\Modules\Core\Filament\Pages\AdministrationPage::getUrl());

        if (path === '/admin' || path === '/admin/' || path === new URL(adminUrl).pathname) {
            const oldBar = document.getElementById('obicrm-back-bar');
            if (oldBar) oldBar.remove();
            return;
        }

        let bar = document.getElementById('obicrm-back-bar');
        if (!bar) {
            bar = document.createElement('div');
            bar.id = 'obicrm-back-bar';
            bar.style.cssText = 'width: 100%; display: flex; align-items: center; gap: 10px; margin-bottom: 4px; font-size: 13px;';
            header.prepend(bar);
        }

        const isAdminSection = /\/(roles|teams|users|telematics-accounts|database-backup|system-settings|custom-entities|notification-templates)/.test(path);
        const link = document.createElement('a');
        link.style.cssText = 'display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border-radius: 8px; border: 1px solid rgba(148,163,184,0.35); background: rgba(255,255,255,0.85); color: #0284c7; font-weight: 600; text-decoration: none; cursor: pointer;';

        if (isAdminSection) {
            link.href = adminUrl;
            link.innerHTML = '&larr; Назад в Администрирование';
        } else {
            const prevUrl = sessionStorage.getItem('obicrm_prev_url');
            const prevTitle = sessionStorage.getItem('obicrm_prev_title');
            if (prevUrl && prevUrl !== window.location.href) {
                link.href = prevUrl;
                link.innerHTML = '&larr; ' + (prevTitle ? 'Назад: ' + prevTitle : 'Назад');
            } else {
                link.href = '/admin';
                link.innerHTML = '&larr; На главную';
            }
        }

        bar.innerHTML = '';
        bar.appendChild(link);

        try {
            const h1 = header.querySelector('.fi-header-heading');
            if (h1 && h1.textContent.trim()) {
                sessionStorage.setItem('obicrm_prev_url', window.location.href);
                sessionStorage.setItem('obicrm_prev_title', h1.textContent.trim());
            }
        } catch (e) {}
    }
</script>
<script>
    (function () {
        if (window.__obicrmAlertsInitialized) return;
        window.__obicrmAlertsInitialized = true;

        if (localStorage.getItem('obicrm_sound_enabled') === null) {
            localStorage.setItem('obicrm_sound_enabled', '1');
        }

        function syncSoundBtn() {
            const enabled = localStorage.getItem('obicrm_sound_enabled') !== '0';
            const icon = document.getElementById('obicrm-sound-icon');
            const lbl = document.getElementById('obicrm-sound-label');
            if (icon) icon.textContent = enabled ? '🔔' : '🔕';
            if (lbl) lbl.textContent = enabled ? 'Звук вкл' : 'Без звука';
        }

        window.toggleObicrmSound = function () {
            const next = localStorage.getItem('obicrm_sound_enabled') === '0' ? '1' : '0';
            localStorage.setItem('obicrm_sound_enabled', next);
            syncSoundBtn();
            if (next === '1') {
                playTelegramChime('chat');
                if ('Notification' in window && Notification.permission === 'default') {
                    Notification.requestPermission();
                }
            }
        };

        function playTelegramChime(kind) {
            if (localStorage.getItem('obicrm_sound_enabled') === '0') return;
            try {
                const AudioCtx = window.AudioContext || window.webkitAudioContext;
                if (!AudioCtx) return;
                const ctx = new AudioCtx();
                const now = ctx.currentTime;
                const notes = kind === 'chat' ? [587.33, 880.00] : [523.25, 659.25, 783.99];
                notes.forEach((freq, idx) => {
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.type = 'sine';
                    osc.frequency.setValueAtTime(freq, now + idx * 0.11);
                    gain.gain.setValueAtTime(0.001, now + idx * 0.11);
                    gain.gain.exponentialRampToValueAtTime(0.16, now + idx * 0.11 + 0.02);
                    gain.gain.exponentialRampToValueAtTime(0.0001, now + idx * 0.11 + 0.28);
                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    osc.start(now + idx * 0.11);
                    osc.stop(now + idx * 0.11 + 0.30);
                });
            } catch (e) {}
        }

        function showToast(alertData) {
            const stack = document.getElementById('obicrm-toast-stack');
            if (!stack) return;
            playTelegramChime(alertData.kind || 'chat');

            if (document.hidden && 'Notification' in window && Notification.permission === 'granted') {
                try {
                    const n = new Notification(alertData.title || 'ObiCRM', {
                        body: alertData.body || '',
                        icon: alertData.avatar || undefined
                    });
                    n.onclick = () => { window.focus(); if (alertData.url) window.location.href = alertData.url; };
                } catch (e) {}
            }

            const card = document.createElement('div');
            card.style.cssText = 'pointer-events:auto;display:flex;align-items:flex-start;gap:12px;padding:12px 14px;border-radius:12px;background:#ffffff;border:1px solid #cbd5e1;box-shadow:0 12px 28px rgba(15,23,42,0.18);cursor:pointer;transition:opacity .25s, transform .25s;';
            const avatarHtml = alertData.avatar
                ? `<img src="${alertData.avatar}" style="width:40px;height:40px;border-radius:8px;object-fit:cover;flex-shrink:0;" />`
                : `<div style="width:40px;height:40px;border-radius:8px;background:#0284c7;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;flex-shrink:0;">🔔</div>`;

            card.innerHTML = `
                ${avatarHtml}
                <div style="min-width:0;flex:1;">
                    <div style="font-size:13px;font-weight:700;color:#0f172a;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${alertData.title || 'Уведомление'}</div>
                    <div style="font-size:12px;color:#475569;margin-top:2px;line-height:1.35;">${alertData.body || ''}</div>
                </div>
                <button type="button" style="background:none;border:none;color:#94a3b8;font-size:16px;line-height:1;cursor:pointer;">&times;</button>
            `;

            card.onclick = function (e) {
                if (e.target.tagName === 'BUTTON') { card.remove(); return; }
                if (alertData.url) window.location.href = alertData.url;
            };

            stack.appendChild(card);
            setTimeout(() => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(8px)';
                setTimeout(() => card.remove(), 260);
            }, 7000);
        }

        window.addEventListener('obicrm-toast-alert', function (event) {
            const payload = Array.isArray(event.detail) ? event.detail[0] : event.detail;
            if (payload) showToast(payload);
        });

        document.addEventListener('DOMContentLoaded', syncSoundBtn);
        document.addEventListener('livewire:navigated', syncSoundBtn);
    })();
</script>
<script>
    (function () {
        let baseTitle = document.title.replace(/^\(\d+\)\s*/, '');

        window.updateObicrmTabBadge = function (count) {
            const num = Math.max(0, parseInt(count || 0, 10));

            // 1. Обновляем заголовок вкладки: (N) Название страницы
            const currentClean = document.title.replace(/^\(\d+\)\s*/, '');
            if (currentClean) baseTitle = currentClean;
            document.title = num > 0 ? `(${num}) ${baseTitle}` : baseTitle;

            // 2. Рисуем фирменный логотип ObiCRM + красный счётчик на иконке вкладки (favicon)
            try {
                const canvas = document.createElement('canvas');
                canvas.width = 64;
                canvas.height = 64;
                const ctx = canvas.getContext('2d');
                if (!ctx) return;

                // Синий скруглённый квадрат логотипа ObiCRM
                ctx.fillStyle = '#0284c7';
                ctx.beginPath();
                ctx.roundRect(2, 2, 60, 60, 14);
                ctx.fill();

                // Белая буква O / эмблема навигации в центре
                ctx.strokeStyle = '#ffffff';
                ctx.lineWidth = 7;
                ctx.beginPath();
                ctx.arc(32, 32, 16, 0, Math.PI * 2);
                ctx.stroke();

                ctx.fillStyle = '#38bdf8';
                ctx.beginPath();
                ctx.arc(32, 32, 6, 0, Math.PI * 2);
                ctx.fill();

                // Если есть непрочитанные — рисуем красный кружок с цифрой в правом верхнем углу
                if (num > 0) {
                    const label = num > 99 ? '99+' : String(num);
                    ctx.fillStyle = '#ef4444';
                    ctx.beginPath();
                    ctx.arc(46, 18, 17, 0, Math.PI * 2);
                    ctx.fill();

                    ctx.strokeStyle = '#ffffff';
                    ctx.lineWidth = 3;
                    ctx.stroke();

                    ctx.fillStyle = '#ffffff';
                    ctx.font = 'bold 20px sans-serif';
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'middle';
                    ctx.fillText(label, 46, 19);
                }

                const dataUrl = canvas.toDataURL('image/png');
                let link = document.querySelector("link[rel*='icon']");
                if (!link) {
                    link = document.createElement('link');
                    link.rel = 'icon';
                    document.head.appendChild(link);
                }
                link.type = 'image/png';
                link.href = dataUrl;
            } catch (e) {}
        };

        window.addEventListener('obicrm-tab-badge', function (event) {
            const payload = Array.isArray(event.detail) ? event.detail[0] : event.detail;
            window.updateObicrmTabBadge(payload ? payload.count : 0);
        });

        function initTabBadgeFromDom() {
            const el = document.querySelector('[data-unread-badge]');
            const initial = el ? el.getAttribute('data-unread-badge') : 0;
            window.updateObicrmTabBadge(initial);
        }

        document.addEventListener('DOMContentLoaded', initTabBadgeFromDom);
        document.addEventListener('livewire:navigated', initTabBadgeFromDom);
    })();
</script>