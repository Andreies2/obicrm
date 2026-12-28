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