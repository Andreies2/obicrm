<?php

namespace Modules\Communications\Filament\Pages;

use App\Models\User;
use Filament\Pages\Page;
use Livewire\WithFileUploads;
use Modules\Communications\Models\StaffChatGroup;
use Modules\Communications\Models\StaffChatMessage;

class StaffChatPage extends Page
{
    use WithFileUploads;

    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-left-right';
    protected static ?string $navigationLabel = 'Чаты';
    protected static ?string $title = 'Мессенджер';
    protected static string $view = 'filament.pages.staff-chat-page';

    public string $search = '';
    public string $chatMode = 'group'; // group | direct
    public ?int $selectedGroupId = null;
    public ?int $selectedUserId = null;

    public string $body = '';
    public $attachment = null;

    public bool $showCreateGroupModal = false;
    public string $newGroupName = '';
    public array $newGroupMembers = array();

    public function mount(): void
    {
        $meId = (int) auth()->id();
        $general = StaffChatGroup::firstOrCreate(
            array('is_general' => true),
            array('name' => 'Общий чат компании', 'created_by' => $meId ?: 1)
        );
        $general->members()->syncWithoutDetaching(User::pluck('id')->all());

        $this->chatMode = 'group';
        $this->selectedGroupId = $general->id;
    }

    public function selectGroup(int $groupId): void
    {
        $this->chatMode = 'group';
        $this->selectedGroupId = $groupId;
        $this->selectedUserId = null;
    }

    public function selectUser(int $userId): void
    {
        $this->chatMode = 'direct';
        $this->selectedUserId = $userId;
        $this->selectedGroupId = null;

        StaffChatMessage::where('sender_id', $userId)
            ->where('recipient_id', auth()->id())
            ->whereNull('read_at')
            ->update(array('read_at' => now()));
    }

    public function openCreateGroup(): void
    {
        $this->newGroupName = '';
        $this->newGroupMembers = array();
        $this->showCreateGroupModal = true;
    }

    public function createGroup(): void
    {
        $name = trim($this->newGroupName);
        if ($name === '') {
            return;
        }

        $meId = (int) auth()->id();
        $group = StaffChatGroup::create(array(
            'name' => $name,
            'created_by' => $meId,
            'is_general' => false,
        ));

        $memberIds = array_unique(array_merge(array($meId), array_map('intval', $this->newGroupMembers)));
        $group->members()->sync($memberIds);

        $this->showCreateGroupModal = false;
        $this->selectGroup($group->id);
    }

    public function removeAttachment(): void
    {
        $this->attachment = null;
    }

    public function sendMessage(): void
    {
        $text = trim($this->body);
        if ($text === '' && ! $this->attachment) {
            return;
        }

        $attPath = null;
        $attName = null;
        $attType = null;

        if ($this->attachment) {
            $attName = $this->attachment->getClientOriginalName();
            $mime = (string) $this->attachment->getMimeType();
            $attType = str_starts_with($mime, 'image/') ? 'image' : 'file';
            $attPath = $this->attachment->store('chat-attachments', 'public');
        }

        StaffChatMessage::create(array(
            'sender_id' => auth()->id(),
            'recipient_id' => $this->chatMode === 'direct' ? $this->selectedUserId : null,
            'group_id' => $this->chatMode === 'group' ? $this->selectedGroupId : null,
            'body' => $text !== '' ? $text : null,
            'attachment_path' => $attPath,
            'attachment_name' => $attName,
            'attachment_type' => $attType,
        ));

        $this->body = '';
        $this->attachment = null;
    }

    public function getGroupsProperty()
    {
        $meId = (int) auth()->id();
        return StaffChatGroup::query()
            ->where(function ($q) use ($meId) {
                $q->where('is_general', true)
                  ->orWhereHas('members', fn ($m) => $m->where('users.id', $meId));
            })
            ->when($this->search !== '', fn ($q) => $q->where('name', 'LIKE', '%' . $this->search . '%'))
            ->orderByDesc('is_general')
            ->orderBy('name')
            ->get();
    }

    public function getUsersProperty()
    {
        $meId = (int) auth()->id();
        return User::query()
            ->where('id', '!=', $meId)
            ->when($this->search !== '', fn ($q) => $q->where('name', 'LIKE', '%' . $this->search . '%'))
            ->orderBy('name')
            ->get();
    }

    public function getMessagesProperty()
    {
        $meId = (int) auth()->id();

        if ($this->chatMode === 'group' && $this->selectedGroupId) {
            return StaffChatMessage::with('sender')
                ->where('group_id', $this->selectedGroupId)
                ->orderBy('id')
                ->limit(150)
                ->get();
        }

        if ($this->chatMode === 'direct' && $this->selectedUserId) {
            $peerId = (int) $this->selectedUserId;
            return StaffChatMessage::with('sender')
                ->whereNull('group_id')
                ->where(function ($q) use ($meId, $peerId) {
                    $q->where(fn ($a) => $a->where('sender_id', $meId)->where('recipient_id', $peerId))
                      ->orWhere(fn ($b) => $b->where('sender_id', $peerId)->where('recipient_id', $meId));
                })
                ->orderBy('id')
                ->limit(150)
                ->get();
        }

        return collect();
    }
}