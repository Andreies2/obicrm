<div wire:poll.3s class="relative flex items-center mr-2" x-data @click.away="$wire.set('open', false)">
    <button type="button" wire:click="toggleDropdown"
        title="Непрочитанные сообщения"
        class="relative p-2 rounded-full text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 transition {{ $this->unreadCount > 0 ? 'animate-pulse text-sky-600 dark:text-sky-400' : '' }}">
        @if ($this->unreadCount > 0)
            <span class="absolute inset-0 rounded-full bg-red-500/25 animate-ping"></span>
        @endif
        <svg class="w-5 h-5 relative z-10" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
        </svg>

        @if ($this->unreadCount > 0)
            <span class="absolute -top-0.5 -right-0.5 z-20 min-w-[18px] h-[18px] px-1 rounded-full bg-red-600 text-white text-[10px] font-bold flex items-center justify-center shadow">
                {{ $this->unreadCount }}
            </span>
        @endif
    </button>

    @if ($open)
        <div style="position: fixed; top: 64px; right: 16px; z-index: 9999; width: 340px; max-width: calc(100vw - 2rem);"
            class="rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 shadow-2xl overflow-hidden">
            <div class="px-4 py-3 bg-gray-50 dark:bg-gray-950 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between">
                <span class="font-semibold text-xs uppercase tracking-wider text-gray-700 dark:text-gray-200">
                    Непрочитанные ({{ $this->unreadCount }})
                </span>
                @if ($this->unreadCount > 0)
                    <button type="button" wire:click="markAllRead" class="text-xs text-sky-600 hover:underline font-medium">
                        Прочитать все
                    </button>
                @endif
            </div>

            <div class="max-h-80 overflow-y-auto divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($this->unreadMessages as $msg)
                    <button type="button" wire:click="openChat({{ $msg->sender_id }})"
                        class="w-full px-4 py-3 text-left hover:bg-sky-50/70 dark:hover:bg-gray-800/70 transition flex items-start gap-3">
                        <div class="w-8 h-8 rounded-full bg-sky-500 text-white font-bold text-xs flex items-center justify-center shrink-0 mt-0.5">
                            {{ mb_substr($msg->sender?->name ?? 'С', 0, 1) }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-semibold text-xs text-gray-900 dark:text-white truncate">{{ $msg->sender?->name ?? 'Сотрудник' }}</span>
                                <span class="text-[10px] text-gray-400 shrink-0">{{ $msg->created_at?->format('H:i') }}</span>
                            </div>
                            <p class="text-xs text-gray-600 dark:text-gray-300 line-clamp-2 mt-0.5">{{ $msg->body }}</p>
                        </div>
                    </button>
                @empty
                    <div class="px-4 py-8 text-center text-xs text-gray-400">
                        Новых непрочитанных сообщений нет
                    </div>
                @endforelse
            </div>

            <div class="px-4 py-2.5 bg-gray-50 dark:bg-gray-950 border-t border-gray-200 dark:border-gray-800 text-center">
                <button type="button" wire:click="openChat(null)" class="text-xs font-semibold text-sky-600 hover:underline">
                    Открыть все чаты в мессенджере &rarr;
                </button>
            </div>
        </div>
    @endif
</div>