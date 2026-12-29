<x-filament-panels::page>
    <style>
        .fi-header { display: none !important; }
        .fi-page, .fi-main, .fi-main-ctn { overflow: hidden !important; padding-top: 8px !important; padding-bottom: 8px !important; }
        #tg-wrap { display: flex; flex-direction: column; height: calc(100vh - 88px); max-width: 1180px; margin: 0 auto; border: 1px solid #cbd5e1; border-radius: 12px; background: #fff; overflow: hidden; box-shadow: 0 4px 20px rgba(15,23,42,.08); }
        #tg-topbar { height: 42px; background: #5682a3; color: #fff; display: flex; align-items: center; justify-content: space-between; padding: 0 16px; font-weight: 700; font-size: 14px; flex-shrink: 0; }
        #tg-body { display: flex; flex: 1; min-height: 0; overflow: hidden; }
        #tg-sidebar { width: 310px; border-right: 1px solid #e2e8f0; display: flex; flex-direction: column; background: #fff; flex-shrink: 0; }
        #tg-search { padding: 10px; border-bottom: 1px solid #e2e8f0; display: flex; gap: 6px; flex-shrink: 0; }
        #tg-search input { flex: 1; background: #f1f5f9; border: 1px solid #e2e8f0; border-radius: 8px; padding: 6px 10px; font-size: 13px; outline: none; }
        #tg-dialogs { flex: 1; overflow-y: auto; }
        .tg-sec-title { padding: 6px 12px; font-size: 11px; font-weight: 700; text-transform: uppercase; color: #64748b; background: #f8fafc; border-bottom: 1px solid #f1f5f9; }
        .tg-item { width: 100%; display: flex; align-items: center; gap: 10px; padding: 9px 12px; border: none; border-bottom: 1px solid #f1f5f9; background: transparent; text-align: left; cursor: pointer; }
        .tg-item:hover { background: #f8fafc; }
        .tg-item.active { background: #6490b1; color: #fff; }
        .tg-avatar { width: 40px; height: 40px; border-radius: 6px; object-fit: cover; flex-shrink: 0; }
        #tg-chat { flex: 1; display: flex; flex-direction: column; min-width: 0; background: #fff; }
        #tg-chat-head { height: 46px; padding: 0 20px; border-bottom: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between; flex-shrink: 0; }
        #tg-messages { flex: 1; overflow-y: auto; padding: 16px 24px; display: flex; flex-direction: column; gap: 14px; }
        #tg-composer { padding: 10px 24px; border-top: 1px solid #e2e8f0; background: #f8fafc; flex-shrink: 0; }
        #tg-composer form { max-width: 720px; margin: 0 auto; display: flex; align-items: flex-start; gap: 12px; }
        #tg-composer textarea { width: 100%; box-sizing: border-box; border: 1px solid #cbd5e1; border-radius: 8px; padding: 8px 10px; font-size: 13px; resize: none; background: #fff; outline: none; }
        #tg-send-btn { padding: 6px 18px; border: none; border-radius: 6px; background: #689f38; color: #fff; font-weight: 700; font-size: 12px; cursor: pointer; }
    </style>

    @php
        $me = auth()->user();
        $myAvatar = $me?->getFilamentAvatarUrl() ?: ('https://ui-avatars.com' . urlencode($me?->name ?? 'Я') . '&background=0284c7&color=fff');
        $activeGroup = $chatMode === 'group' ? $this->groups->firstWhere('id', $selectedGroupId) : null;
        $activeUser = $chatMode === 'direct' ? $this->users->firstWhere('id', $selectedUserId) : null;
        $peerName = $activeGroup?->name ?? ($activeUser?->name ?? 'Общий чат компании');
        $peerSub = $activeGroup
            ? ('участников: ' . $activeGroup->members()->count())
            : (($activeUser && \Illuminate\Support\Facades\Cache::has("user_online_{$activeUser->id}")) ? 'в сети' : 'личные сообщения');
        $peerAvatar = $activeUser?->getFilamentAvatarUrl() ?: ('https://ui-avatars.com' . urlencode($peerName) . '&background=4f46e5&color=fff');
    @endphp

    <div id="tg-wrap" wire:poll.4s>
        <div id="tg-topbar">
            <span>ObiCRM Мессенджер</span>
            <button type="button" wire:click="openCreateGroup" style="background:rgba(255,255,255,.2);border:none;color:#fff;padding:4px 10px;border-radius:6px;cursor:pointer;font-size:12px;font-weight:600;">
                + Создать группу
            </button>
        </div>

        <div id="tg-body">
            <div id="tg-sidebar">
                <div id="tg-search">
                    <input type="text" wire:model.live.debounce.250ms="search" placeholder="Поиск чатов и сотрудников..." />
                </div>

                <div id="tg-dialogs">
                    <div class="tg-sec-title">Общий чат и группы</div>
                    @foreach ($this->groups as $grp)
                        @php
                            $isSel = $chatMode === 'group' && (int) $selectedGroupId === (int) $grp->id;
                            $gAvatar = 'https://ui-avatars.com' . urlencode($grp->name) . '&background=' . ($grp->is_general ? '0284c7' : '7c3aed') . '&color=fff';
                        @endphp
                        <button type="button" wire:click="selectGroup({{ $grp->id }})" class="tg-item {{ $isSel ? 'active' : '' }}">
                            <img src="{{ $gAvatar }}" alt="{{ $grp->name }}" class="tg-avatar" />
                            <div style="min-width:0;flex:1;">
                                <div style="font-size:13px;font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $grp->name }}</div>
                                <div style="font-size:11px;opacity:.8;">{{ $grp->is_general ? 'Общий канал сотрудников' : 'Групповой чат' }}</div>
                            </div>
                        </button>
                    @endforeach

                    <div class="tg-sec-title">Личные переписки</div>
                    @foreach ($this->users as $u)
                        @php
                            $isSel = $chatMode === 'direct' && (int) $selectedUserId === (int) $u->id;
                            $uAvatar = $u->getFilamentAvatarUrl() ?: ('https://ui-avatars.com' . urlencode($u->name) . '&background=0284c7&color=fff');
                            $isOnline = \Illuminate\Support\Facades\Cache::has("user_online_{$u->id}");
                            $unread = \Modules\Communications\Models\StaffChatMessage::where('sender_id', $u->id)->where('recipient_id', auth()->id())->whereNull('read_at')->count();
                        @endphp
                        <button type="button" wire:click="selectUser({{ $u->id }})" class="tg-item {{ $isSel ? 'active' : '' }}">
                            <img src="{{ $uAvatar }}" alt="{{ $u->name }}" class="tg-avatar" />
                            <div style="min-width:0;flex:1;">
                                <div style="font-size:13px;font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $u->name }}</div>
                                <div style="font-size:11px;opacity:.8;">{{ $u->position ?: ($isOnline ? 'в сети' : 'сотрудник') }}</div>
                            </div>
                            @if ($unread > 0)
                                <span style="background:#ef4444;color:#fff;font-size:11px;font-weight:700;padding:2px 7px;border-radius:999px;">{{ $unread }}</span>
                            @endif
                        </button>
                    @endforeach
                </div>
            </div>
            <div id="tg-chat">
                <div id="tg-chat-head">
                    <div>
                        <strong style="font-size:14px;color:#0f172a;">{{ $peerName }}</strong>
                        <span style="font-size:12px;color:#94a3b8;margin-left:8px;">{{ $peerSub }}</span>
                    </div>
                    <span style="font-size:12px;color:#5682a3;font-weight:600;">Инфо</span>
                </div>

                <div id="tg-messages">
                    @forelse ($this->messages as $msg)
                        @php
                            $sender = $msg->sender;
                            $senderName = $sender?->name ?? 'Сотрудник';
                            $senderAvatar = $sender?->getFilamentAvatarUrl() ?: ('https://ui-avatars.com' . urlencode($senderName) . '&background=0284c7&color=fff');
                            $fileUrl = $msg->attachment_path ? \Illuminate\Support\Facades\Storage::url($msg->attachment_path) : null;
                        @endphp
                        <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px;">
                            <div style="display:flex;align-items:flex-start;gap:12px;min-width:0;">
                                <img src="{{ $senderAvatar }}" alt="{{ $senderName }}" class="tg-avatar" style="width:38px;height:38px;" />
                                <div style="min-width:0;">
                                    <div style="font-size:12px;font-weight:700;color:#3a6d99;">{{ $senderName }}</div>
                                    @if (filled($msg->body))
                                        <div style="font-size:13px;color:#1e293b;white-space:pre-wrap;margin-top:2px;">{{ $msg->body }}</div>
                                    @endif

                                    @if ($fileUrl && $msg->attachment_type === 'image')
                                        <a href="{{ $fileUrl }}" target="_blank" style="display:inline-block;margin-top:6px;">
                                            <img src="{{ $fileUrl }}" alt="{{ $msg->attachment_name }}" style="max-width:280px;max-height:200px;border-radius:8px;border:1px solid #e2e8f0;" />
                                        </a>
                                    @elseif ($fileUrl)
                                        <a href="{{ $fileUrl }}" target="_blank" download="{{ $msg->attachment_name }}"
                                           style="display:inline-flex;align-items:center;gap:6px;margin-top:6px;padding:6px 10px;border-radius:8px;background:#f1f5f9;border:1px solid #cbd5e1;font-size:12px;color:#0284c7;text-decoration:none;font-weight:600;">
                                            <span>📎</span>
                                            <span>{{ $msg->attachment_name ?: 'Скачать файл' }}</span>
                                        </a>
                                    @endif
                                </div>
                            </div>
                            <span style="font-size:11px;color:#94a3b8;flex-shrink:0;">{{ $msg->created_at?->format('H:i') }}</span>
                        </div>
                    @empty
                        <div style="margin:auto;font-size:13px;color:#94a3b8;">Сообщений пока нет. Напишите первым или прикрепите файл ниже!</div>
                    @endforelse
                </div>

                <div id="tg-composer">
                    <form wire:submit.prevent="sendMessage">
                        <img src="{{ $myAvatar }}" alt="Я" class="tg-avatar" />

                        <div style="flex:1;">
                            @if ($attachment)
                                <div style="margin-bottom:6px;padding:4px 10px;border-radius:6px;background:#e0f2fe;color:#0369a1;font-size:12px;display:flex;align-items:center;justify-content:space-between;">
                                    <span>📎 {{ $attachment->getClientOriginalName() }}</span>
                                    <button type="button" wire:click="removeAttachment" style="background:none;border:none;color:#dc2626;font-weight:700;cursor:pointer;">&times;</button>
                                </div>
                            @endif

                            <textarea wire:model.defer="body" rows="2" placeholder="Напишите сообщение..." @keydown.enter.prevent="if(!$event.shiftKey){ $wire.sendMessage(); }"></textarea>

                            <div style="display:flex;align-items:center;justify-content:space-between;margin-top:6px;">
                                <div style="display:flex;align-items:center;gap:10px;">
                                    <button type="submit" id="tg-send-btn">Отправить</button>

                                    <label style="display:inline-flex;align-items:center;gap:4px;padding:5px 10px;border-radius:6px;background:#e2e8f0;color:#334155;font-size:12px;font-weight:600;cursor:pointer;">
                                        <span>📎 Фото / Файл</span>
                                        <input type="file" wire:model="attachment" style="display:none;" />
                                    </label>
                                    <span wire:loading wire:target="attachment" style="font-size:11px;color:#0284c7;">Загрузка...</span>
                                </div>
                                <span style="font-size:11px;color:#94a3b8;">Enter — отправить</span>
                            </div>
                        </div>

                        <img src="{{ $peerAvatar }}" alt="{{ $peerName }}" class="tg-avatar" />
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Модальное окно создания новой группы --}}
    @if ($showCreateGroupModal)
        <div style="position:fixed;inset:0;background:rgba(15,23,42,.55);z-index:60;display:flex;align-items:center;justify-content:center;">
            <div style="width:420px;max-width:92vw;background:#fff;border-radius:12px;padding:20px;box-shadow:0 20px 40px rgba(0,0,0,.2);">
                <h3 style="font-size:16px;font-weight:700;margin-bottom:12px;color:#0f172a;">Создать групповой чат</h3>

                <div style="margin-bottom:12px;">
                    <label style="display:block;font-size:12px;font-weight:600;margin-bottom:4px;color:#475569;">Название группы</label>
                    <input type="text" wire:model.defer="newGroupName" placeholder="Например: Мастерская СКЗИ / Диспетчеры"
                           style="width:100%;box-sizing:border-box;border:1px solid #cbd5e1;border-radius:8px;padding:8px 10px;font-size:13px;" />
                </div>

                <div style="margin-bottom:16px;">
                    <label style="display:block;font-size:12px;font-weight:600;margin-bottom:4px;color:#475569;">Участники группы</label>
                    <div style="max-height:180px;overflow-y:auto;border:1px solid #e2e8f0;border-radius:8px;padding:8px;">
                        @foreach ($this->users as $u)
                            <label style="display:flex;align-items:center;gap:8px;padding:4px 0;font-size:13px;cursor:pointer;">
                                <input type="checkbox" value="{{ $u->id }}" wire:model.defer="newGroupMembers" />
                                <span>{{ $u->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div style="display:flex;justify-content:flex-end;gap:8px;">
                    <button type="button" wire:click="$set('showCreateGroupModal', false)"
                            style="padding:7px 14px;border-radius:8px;border:1px solid #cbd5e1;background:#fff;font-size:12px;cursor:pointer;">
                        Отмена
                    </button>
                    <button type="button" wire:click="createGroup"
                            style="padding:7px 16px;border-radius:8px;border:none;background:#0284c7;color:#fff;font-weight:700;font-size:12px;cursor:pointer;">
                        Создать группу
                    </button>
                </div>
            </div>
        </div>
    @endif
</x-filament-panels::page>