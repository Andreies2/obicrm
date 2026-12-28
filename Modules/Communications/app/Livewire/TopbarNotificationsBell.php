<?php

namespace Modules\Communications\Livewire;

use Livewire\Component;
use Modules\Communications\Filament\Pages\StaffChatPage;
use Modules\Communications\Models\InternalMessage;

class TopbarNotificationsBell extends Component
{
    public bool $open = false;

    public function toggleDropdown(): void
    {
        $this->open = ! $this->open;
    }

    public function markAllRead(): void
    {
        $me = auth()->id();
        if (! $me) {
            return;
        }
        InternalMessage::where('recipient_id', $me)
            ->whereNull('read_at')
            ->update(array('read_at' => now()));
    }

    public function openChat(?int $senderId)
    {
        $this->open = false;
        $url = StaffChatPage::getUrl();
        if ($senderId) {
            $url .= '?user=' . $senderId;
        }
        return redirect($url);
    }

    public function getUnreadCountProperty(): int
    {
        $me = auth()->id();
        if (! $me) {
            return 0;
        }
        return InternalMessage::where('recipient_id', $me)
            ->whereNull('read_at')
            ->count();
    }

    public function getUnreadMessagesProperty()
    {
        $me = auth()->id();
        if (! $me) {
            return collect();
        }
        return InternalMessage::with('sender:id,name')
            ->where('recipient_id', $me)
            ->whereNull('read_at')
            ->latest('id')
            ->limit(10)
            ->get();
    }

    public function render()
    {
        return view('communications::livewire.topbar-notifications-bell');
    }
}