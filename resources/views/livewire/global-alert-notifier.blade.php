<div wire:poll.15s="pollAlerts" data-unread-badge="{{ $totalUnreadBadge ?? 0 }}" class="inline-flex items-center mr-2">
    <button type="button"
            id="obicrm-sound-toggle"
            onclick="window.toggleObicrmSound && window.toggleObicrmSound()"
            title="Звук уведомлений и сообщений"
            style="display:inline-flex;align-items:center;gap:4px;padding:5px 9px;border-radius:8px;border:1px solid rgba(148,163,184,0.35);background:transparent;font-size:12px;font-weight:600;cursor:pointer;">
        <span id="obicrm-sound-icon">🔔</span>
        <span id="obicrm-sound-label" class="hidden sm:inline">Звук вкл</span>
    </button>

    <div id="obicrm-toast-stack"
         style="position:fixed;right:18px;bottom:18px;z-index:9999;display:flex;flex-direction:column;gap:10px;max-width:360px;width:calc(100vw - 36px);pointer-events:none;">
    </div>
</div>