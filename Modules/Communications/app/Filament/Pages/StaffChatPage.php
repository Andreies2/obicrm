<?php

namespace Modules\Communications\Filament\Pages;

use App\Models\User;
use Filament\Pages\Page;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Livewire\WithFileUploads;
use Modules\Communications\Models\InternalMessage;
use Modules\Orders\Models\Order;

class StaffChatPage extends Page
{
    use WithFileUploads;

    protected static ?string $navigationIcon = 'heroicon-o-paper-airplane';
    protected static ?string $navigationGroup = 'Коммуникации';
    protected static ?string $navigationLabel = 'Чаты';
    protected static ?string $title = 'Мессенджер команды';
    protected static ?int $navigationSort = 5;

    protected static string $view = 'communications::filament.pages.staff-chat';

    public ?int $selectedUserId = null;
    public ?int $selectedOrderId = null;
    public string $search = '';
    public string $body = '';
    public $attachment = null;

    public function mount(): void
    {
        $this->pingPresence();
        if (request()->filled('user')) {
            $this->selectedUserId = (int) request()->query('user');
            $this->markAsRead();
        }
    }

    public function pingPresence(): void
    {
        $me = auth()->id();
        if ($me) {
            Cache::put("user_online_{$me}", true, now()->addSeconds(25));
            Cache::forever("user_last_seen_{$me}", now()->timestamp);
        }
    }

    public function updatedBody(): void
    {
        $me = auth()->id();
        if ($me) {
            $peerKey = $this->selectedUserId ?? 'all';
            Cache::put("chat_action_{$me}_{$peerKey}", 'typing', now()->addSeconds(4));
        }
    }

    public function updatedAttachment(): void
    {
        $me = auth()->id();
        if ($me && $this->attachment) {
            $peerKey = $this->selectedUserId ?? 'all';
            Cache::put("chat_action_{$me}_{$peerKey}", 'uploading', now()->addSeconds(6));
        }
    }

    public function removeAttachment(): void
    {
        $this->attachment = null;
    }

    public function selectChannel(?int $userId): void
    {
        $this->selectedUserId = $userId;
        $this->markAsRead();
    }

    public function sendMessage(): void
    {
        $this->pingPresence();
        $text = trim($this->body);
        if ($text === '' && ! $this->attachment) {
            return;
        }

        $attPath = null;
        $attName = null;
        $attMime = null;

        if ($this->attachment) {
            $this->validate(array(
                'attachment' => 'file|max:25600',
            ));
            $attName = $this->attachment->getClientOriginalName();
            $attMime = $this->attachment->getMimeType();
            $attPath = $this->attachment->store('chat_files', 'public');
        }

        InternalMessage::create(array(
            'sender_id' => auth()->id(),
            'recipient_id' => $this->selectedUserId,
            'order_id' => $this->selectedOrderId,
            'body' => $text !== '' ? $text : ($attName ?? 'Файл'),
            'attachment_path' => $attPath,
            'attachment_name' => $attName,
            'attachment_mime' => $attMime,
        ));

        $me = auth()->id();
        $peerKey = $this->selectedUserId ?? 'all';
        Cache::forget("chat_action_{$me}_{$peerKey}");

        $this->body = '';
        $this->attachment = null;
        $this->selectedOrderId = null;
    }

    public function markAsRead(): void
    {
        $this->pingPresence();
        $me = auth()->id();
        if (! $me || $this->selectedUserId === null) {
            return;
        }

        InternalMessage::where('sender_id', $this->selectedUserId)
            ->where('recipient_id', $me)
            ->whereNull('read_at')
            ->update(array('read_at' => now()));
    }

    public function getPeerStatusProperty(): array
    {
        $me = (int) auth()->id();
        if ($this->selectedUserId === null) {
            $onlineCount = 0;
            foreach (User::pluck('id') as $uid) {
                if (Cache::has("user_online_{$uid}")) {
                    $onlineCount++;
                }
            }
            // Проверяем, печатает ли кто-то в общий чат
            $typingUser = null;
            foreach (User::where('id', '!=', $me)->get() as $u) {
                $act = Cache::get("chat_action_{$u->id}_all");
                if ($act) {
                    $typingUser = $u->name . ($act === 'uploading' ? ' отправляет файл...' : ' печатает...');
                    break;
                }
            }
            if ($typingUser) {
                return array('online' => true, 'action' => true, 'text' => $typingUser);
            }
            return array('online' => true, 'action' => false, 'text' => "корпоративный канал • в сети: {$onlineCount}");
        }

        $peerId = $this->selectedUserId;
        $act = Cache::get("chat_action_{$peerId}_{$me}");
        if ($act === 'uploading') {
            return array('online' => true, 'action' => true, 'text' => 'отправляет файл...');
        }
        if ($act === 'typing') {
            return array('online' => true, 'action' => true, 'text' => 'печатает...');
        }

        if (Cache::has("user_online_{$peerId}")) {
            return array('online' => true, 'action' => false, 'text' => 'онлайн');
        }

        $lastSeenTs = Cache::get("user_last_seen_{$peerId}");
        if ($lastSeenTs) {
            $dt = Carbon::createFromTimestamp((int) $lastSeenTs)->timezone(config('app.timezone', 'Asia/Yekaterinburg'));
            return array('online' => false, 'action' => false, 'text' => 'был(а) в сети ' . $dt->format('d.m в H:i'));
        }

        return array('online' => false, 'action' => false, 'text' => 'не в сети');
    }

    public function getDialogsProperty(): array
    {
        $me = (int) auth()->id();
        $q = trim(mb_strtolower($this->search));

        $staffUsers = User::where('id', '!=', $me)
            ->whereDoesntHave('roles', fn ($r) => $r->where('name', 'client'))
            ->orderBy('name')
            ->get();

        $list = array();
        foreach ($staffUsers as $u) {
            if ($q !== '' && ! str_contains(mb_strtolower($u->name), $q)) {
                continue;
            }
            $last = InternalMessage::where(function ($query) use ($me, $u) {
                $query->where(fn ($q1) => $q1->where('sender_id', $me)->where('recipient_id', $u->id))
                      ->orWhere(fn ($q2) => $q2->where('sender_id', $u->id)->where('recipient_id', $me));
            })->latest('id')->first();

            $unread = InternalMessage::where('sender_id', $u->id)
                ->where('recipient_id', $me)
                ->whereNull('read_at')
                ->count();

            $parts = preg_split('/\s+/u', trim($u->name));
            $initials = mb_strtoupper(mb_substr($parts[0] ?? 'С', 0, 1) . mb_substr($parts[1] ?? '', 0, 1));

            $act = Cache::get("chat_action_{$u->id}_{$me}");
            $isOnline = Cache::has("user_online_{$u->id}");

            $preview = $last?->attachment_path
                ? ('📎 ' . ($last->attachment_name ?: 'Файл'))
                : ($last?->body ?? 'Начните личный диалог...');

            if ($act === 'uploading') {
                $preview = 'отправляет файл...';
            } elseif ($act === 'typing') {
                $preview = 'печатает...';
            }

            $list[] = array(
                'id' => $u->id,
                'name' => $u->name,
                'initials' => $initials,
                'is_online' => $isOnline,
                'is_action' => (bool) $act,
                'last_text' => $preview,
                'last_time' => $last?->created_at?->format('H:i') ?? '',
                'unread' => $unread,
            );
        }

        return $list;
    }

    public function getMessagesProperty()
    {
        $this->markAsRead();
        $me = auth()->id();
        $query = InternalMessage::with(array('sender:id,name', 'order:id,number'));

        if ($this->selectedUserId === null) {
            $query->whereNull('recipient_id');
        } else {
            $peer = $this->selectedUserId;
            $query->where(function ($q) use ($me, $peer) {
                $q->where(fn ($q1) => $q1->where('sender_id', $me)->where('recipient_id', $peer))
                  ->orWhere(fn ($q2) => $q2->where('sender_id', $peer)->where('recipient_id', $me));
            });
        }

        return $query->latest('id')->limit(80)->get()->reverse()->values();
    }

    public function toggleReaction(int $messageId, string $emoji): void
    {
        $me = (int) auth()->id();
        $msg = InternalMessage::find($messageId);
        if (! $msg || ! $me) {
            return;
        }

        $reactions = is_array($msg->reactions) ? $msg->reactions : array();
        $users = $reactions[$emoji] ?? array();

        if (in_array($me, $users, true)) {
            $users = array_values(array_filter($users, fn ($id) => (int) $id !== $me));
        } else {
            $users[] = $me;
        }

        if (empty($users)) {
            unset($reactions[$emoji]);
        } else {
            $reactions[$emoji] = $users;
        }

        $msg->update(array('reactions' => $reactions));
    }

    public function getMentionUsersProperty(): array
    {
        return User::whereDoesntHave('roles', fn ($r) => $r->where('name', 'client'))
            ->orderBy('name')
            ->pluck('name')
            ->toArray();
    }

    public function getOrdersProperty(): array
    {
        return Order::latest('id')->limit(30)->pluck('number', 'id')->toArray();
    }
}