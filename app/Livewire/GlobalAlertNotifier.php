<?php

namespace App\Livewire;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;
use Modules\Communications\Models\StaffChatGroup;
use Modules\Communications\Models\StaffChatMessage;

class GlobalAlertNotifier extends Component
{
    public int $lastChatMsgId = 0;
    public int $lastNotifCount = 0;
    public int $totalUnreadBadge = 0;

    public function mount(): void
    {
        $this->lastChatMsgId = Schema::hasTable('staff_chat_messages')
            ? (int) StaffChatMessage::max('id')
            : 0;

        $this->lastNotifCount = $this->countSystemUnread();
        $this->totalUnreadBadge = $this->countTotalUnread();
    }

    private function countSystemUnread(): int
    {
        if (! Schema::hasTable('notifications') || ! auth()->id()) {
            return 0;
        }
        return (int) DB::table('notifications')
            ->where('notifiable_id', auth()->id())
            ->whereNull('read_at')
            ->count();
    }

    private function countChatUnread(): int
    {
        if (! Schema::hasTable('staff_chat_messages') || ! auth()->id()) {
            return 0;
        }
        return (int) StaffChatMessage::where('recipient_id', auth()->id())
            ->whereNull('read_at')
            ->count();
    }

    private function countTotalUnread(): int
    {
        $uid = (int) auth()->id();
        if (! $uid) {
            return 0;
        }
        return (int) Cache::remember("obicrm_unread_total_{$uid}", 10, function () {
            return $this->countSystemUnread() + $this->countChatUnread();
        });
    }

    public function pollAlerts(): void
    {
        $meId = (int) auth()->id();
        if (! $meId) {
            return;
        }

        if (Schema::hasTable('staff_chat_messages')) {
            $myGroupIds = StaffChatGroup::where('is_general', true)
                ->orWhereHas('members', fn ($q) => $q->where('users.id', $meId))
                ->pluck('id')
                ->all();

            $newMessages = StaffChatMessage::with(['sender', 'group'])
                ->where('id', '>', $this->lastChatMsgId)
                ->where('sender_id', '!=', $meId)
                ->where(function ($q) use ($meId, $myGroupIds) {
                    $q->where('recipient_id', $meId)
                      ->orWhereIn('group_id', $myGroupIds);
                })
                ->orderBy('id')
                ->get();

            foreach ($newMessages as $msg) {
                $this->lastChatMsgId = max($this->lastChatMsgId, (int) $msg->id);
                $senderName = $msg->sender?->name ?? 'Сотрудник';
                $title = $msg->group ? "{$senderName} ({$msg->group->name})" : $senderName;
                $preview = filled($msg->body)
                    ? mb_strimwidth((string) $msg->body, 0, 90, '...')
                    : ($msg->attachment_type === 'image' ? '📷 Фотография' : '📎 Файл: ' . ($msg->attachment_name ?? 'вложение'));

                $avatar = $msg->sender?->getFilamentAvatarUrl()
                    ?: ('https://ui-avatars.com' . urlencode($senderName) . '&background=0284c7&color=fff');

                $this->dispatch('obicrm-toast-alert', array(
                    'kind' => 'chat',
                    'title' => $title,
                    'body' => $preview,
                    'avatar' => $avatar,
                    'url' => '/admin/staff-chat-page',
                ));
            }
        }

        $unreadSys = $this->countSystemUnread();
        if ($unreadSys > $this->lastNotifCount) {
            $latest = DB::table('notifications')
                ->where('notifiable_id', $meId)
                ->whereNull('read_at')
                ->orderByDesc('created_at')
                ->first();

            $payload = $latest ? json_decode((string) $latest->data, true) : array();
            $this->dispatch('obicrm-toast-alert', array(
                'kind' => 'system',
                'title' => $payload['title'] ?? 'Новое системное уведомление',
                'body' => $payload['body'] ?? 'Проверьте центр уведомлений в шапке CRM.',
                'avatar' => null,
                'url' => $payload['actions'][0]['url'] ?? '/admin',
            ));
        }
        $this->lastNotifCount = $unreadSys;

        $this->totalUnreadBadge = $this->countTotalUnread();
        $this->dispatch('obicrm-tab-badge', array('count' => $this->totalUnreadBadge));
    }

    public function render()
    {
        return view('livewire.global-alert-notifier');
    }
}