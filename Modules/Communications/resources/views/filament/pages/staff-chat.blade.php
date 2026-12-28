<x-filament-panels::page>
    <div wire:poll.2s="pingPresence" class="rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 shadow-sm overflow-hidden"
        style="display: grid; grid-template-columns: 300px minmax(0, 1fr); height: 640px;">
        {{-- Левая панель диалогов --}}
        <div class="border-r border-gray-200 dark:border-gray-800 flex flex-col bg-white dark:bg-gray-900">
            <div class="p-3 border-b border-gray-200 dark:border-gray-800">
                <input type="text" wire:model.live.debounce.250ms="search"
                    placeholder="Поиск сотрудника..."
                    class="w-full rounded-full border-gray-200 dark:border-gray-700 bg-gray-100 dark:bg-gray-800 px-4 py-1.5 text-sm focus:bg-white dark:focus:bg-gray-900 focus:border-sky-500 focus:ring-sky-500" />
            </div>

            <div class="flex-1 overflow-y-auto divide-y divide-gray-100 dark:divide-gray-800/60">
                <button type="button" wire:click="selectChannel(null)"
                    class="w-full px-3.5 py-3 text-left flex items-center gap-3 transition {{ $selectedUserId === null ? 'bg-sky-500 text-white' : 'hover:bg-gray-50 dark:hover:bg-gray-800/70' }}">
                    <div class="w-11 h-11 rounded-full flex items-center justify-center font-bold text-sm shrink-0 {{ $selectedUserId === null ? 'bg-white/20 text-white' : 'bg-sky-100 text-sky-600 dark:bg-sky-900 dark:text-sky-300' }}">
                        #
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="font-semibold text-sm truncate">Общий чат команды</div>
                        <div class="text-xs truncate {{ $selectedUserId === null ? 'text-sky-100' : 'text-gray-500' }}">Рабочий канал всех сотрудников</div>
                    </div>
                </button>

                @foreach ($this->dialogs as $dlg)
                    @php $active = (int) $selectedUserId === (int) $dlg['id']; @endphp
                    <button type="button" wire:click="selectChannel({{ $dlg['id'] }})"
                        class="w-full px-3.5 py-3 text-left flex items-center gap-3 transition {{ $active ? 'bg-sky-500 text-white' : 'hover:bg-gray-50 dark:hover:bg-gray-800/70' }}">
                        <div class="relative w-11 h-11 rounded-full flex items-center justify-center font-bold text-sm shrink-0 {{ $active ? 'bg-white/20 text-white' : 'bg-blue-600 text-white' }}">
                            {{ $dlg['initials'] }}
                            <span class="absolute bottom-0 right-0 w-3 h-3 rounded-full border-2 {{ $dlg['is_online'] ? 'bg-emerald-400' : 'bg-gray-400' }} {{ $active ? 'border-sky-500' : 'border-white dark:border-gray-900' }}"></span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-semibold text-sm truncate">{{ $dlg['name'] }}</span>
                                <span class="text-[11px] shrink-0 {{ $active ? 'text-sky-100' : 'text-gray-400' }}">{{ $dlg['last_time'] }}</span>
                            </div>
                            <div class="flex items-center justify-between gap-2 mt-0.5">
                                <span class="text-xs truncate {{ $dlg['is_action'] ? ($active ? 'text-white font-semibold animate-pulse' : 'text-sky-600 dark:text-sky-400 font-semibold animate-pulse') : ($active ? 'text-sky-100' : 'text-gray-500') }}">
                                    {{ $dlg['last_text'] }}
                                </span>
                                @if ($dlg['unread'] > 0)
                                    <span class="px-2 py-0.5 text-[11px] rounded-full font-bold shrink-0 {{ $active ? 'bg-white text-sky-600' : 'bg-sky-500 text-white' }}">
                                        {{ $dlg['unread'] }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    </button>
                @endforeach
            </div>
        </div>

        {{-- Правая панель: шапка со статусом и кнопкой звонка 📞 --}}
        <div class="flex flex-col justify-between bg-[#e7ebf0] dark:bg-gray-950" style="background-image: radial-gradient(rgba(100,116,139,0.12) 1px, transparent 0); background-size: 18px 18px;">
            @php $peerUser = $selectedUserId ? \App\Models\User::find($selectedUserId) : null; @endphp
            <div class="px-4 py-2.5 bg-white dark:bg-gray-900 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="relative w-9 h-9 rounded-full bg-sky-500 text-white flex items-center justify-center font-bold text-xs">
                        {{ $selectedUserId === null ? '#' : mb_substr($peerUser?->name ?? 'С', 0, 1) }}
                        <span class="absolute bottom-0 right-0 w-2.5 h-2.5 rounded-full border-2 border-white dark:border-gray-900 {{ $this->peerStatus['online'] ? 'bg-emerald-500' : 'bg-gray-400' }}"></span>
                    </div>
                    <div>
                        <div class="font-semibold text-sm leading-tight">
                            {{ $selectedUserId === null ? 'Общий чат команды' : ($peerUser?->name ?? 'Сотрудник') }}
                        </div>
                        <div class="text-xs {{ $this->peerStatus['action'] ? 'text-sky-600 dark:text-sky-400 font-semibold animate-pulse' : ($this->peerStatus['online'] ? 'text-emerald-600' : 'text-gray-400') }}">
                            {{ $this->peerStatus['text'] }}
                        </div>
                    </div>
                </div>

                {{-- Кнопка вызова / звонка в шапке --}}
                <div class="flex items-center gap-2">
                    @if ($peerUser && ! empty($peerUser->phone))
                        <a href="tel:{{ $peerUser->phone }}"
                            title="Позвонить: {{ $peerUser->phone }}"
                            class="px-3 py-1.5 rounded-full bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-semibold flex items-center gap-1.5 shadow-2xs transition">
                            <span>&#128222;</span>
                            <span>Позвонить</span>
                        </a>
                    @elseif ($peerUser)
                        <button type="button"
                            wire:click="$set('body', '📞 {{ '@' . $peerUser->name }}, срочный вызов! Свяжитесь по работе.')"
                            title="Отправить быстрый вызов сотруднику"
                            class="px-3 py-1.5 rounded-full bg-sky-500 hover:bg-sky-600 text-white text-xs font-semibold flex items-center gap-1.5 shadow-2xs transition">
                            <span>&#128222;</span>
                            <span>Вызвать</span>
                        </button>
                    @endif
                </div>
            </div>
            <div class="flex-1 p-4 overflow-y-auto space-y-3">
                @forelse ($this->messages as $msg)
                    @php
                        $isMine = (int) $msg->sender_id === (int) auth()->id();
                        $fileUrl = $msg->attachment_path ? \Illuminate\Support\Facades\Storage::url($msg->attachment_path) : null;
                        $shareText = trim(($msg->order ? "Заявка {$msg->order->number}: " : '') . $msg->body . ($fileUrl ? ' ' . url($fileUrl) : ''));
                        $reactions = is_array($msg->reactions) ? $msg->reactions : array();
                        $hasCall = str_contains($msg->body, '📞') || str_contains($msg->body, '@');
                        $formattedBody = preg_replace('/(@[\p{L}\p{N}_\-]+(?:\s+[\p{L}\p{N}_\-]+)?)/u', '<span class="px-1.5 py-0.5 rounded bg-sky-500/20 text-sky-700 dark:text-sky-300 font-semibold">$1</span>', e($msg->body));
                    @endphp
                    <div class="flex {{ $isMine ? 'justify-end' : 'justify-start' }}">
                        <div class="max-w-[78%] rounded-2xl px-3.5 py-2 text-sm shadow-xs {{ $hasCall ? 'ring-2 ring-amber-400' : '' }} {{ $isMine ? 'bg-[#effdde] dark:bg-sky-900 text-gray-900 dark:text-white rounded-br-xs' : 'bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 rounded-bl-xs' }}">
                            @if (! $isMine && $selectedUserId === null)
                                <div class="text-xs font-semibold text-sky-600 dark:text-sky-400 mb-0.5">{{ $msg->sender?->name ?? 'Сотрудник' }}</div>
                            @endif

                            @if ($msg->order)
                                <div class="mb-1">
                                    <span class="px-2 py-0.5 rounded-md text-xs font-medium bg-amber-100 text-amber-800">
                                        Заявка {{ $msg->order->number }}
                                    </span>
                                </div>
                            @endif

                            @if ($fileUrl)
                                @if ($msg->isImage())
                                    <a href="{{ $fileUrl }}" target="_blank" class="block mb-1.5 overflow-hidden rounded-xl border border-black/10">
                                        <img src="{{ $fileUrl }}" alt="{{ $msg->attachment_name }}" class="max-h-60 w-auto object-cover" />
                                    </a>
                                @else
                                    <a href="{{ $fileUrl }}" download="{{ $msg->attachment_name }}"
                                        class="flex items-center gap-2.5 p-2 mb-1.5 rounded-xl bg-black/5 dark:bg-white/10 hover:bg-black/10 transition">
                                        <span class="w-8 h-8 rounded-lg bg-sky-500 text-white flex items-center justify-center text-xs font-bold shrink-0">FILE</span>
                                        <span class="text-xs font-medium truncate underline">{{ $msg->attachment_name }}</span>
                                    </a>
                                @endif
                            @endif

                            @if ($msg->body !== '' && $msg->body !== $msg->attachment_name)
                                <div class="whitespace-pre-line break-words">{!! $formattedBody !!}</div>
                            @endif

                            @if (! empty($reactions))
                                <div class="flex flex-wrap items-center gap-1 mt-1.5">
                                    @foreach ($reactions as $rEmoji => $uIds)
                                        @php $iReacted = in_array((int) auth()->id(), array_map('intval', $uIds), true); @endphp
                                        <button type="button" wire:click="toggleReaction({{ $msg->id }}, '{{ $rEmoji }}')"
                                            class="px-2 py-0.5 rounded-full text-xs flex items-center gap-1 border transition {{ $iReacted ? 'bg-sky-500/20 border-sky-500 text-sky-700 dark:text-sky-200 font-bold' : 'bg-black/5 dark:bg-white/10 border-transparent text-gray-700 dark:text-gray-200' }}">
                                            <span>{{ $rEmoji }}</span>
                                            <span class="text-[11px]">{{ count($uIds) }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            @endif

                            <div class="text-[10px] mt-1.5 pt-1 border-t border-black/5 dark:border-white/10 flex items-center justify-between gap-2 {{ $isMine ? 'text-emerald-700 dark:text-sky-300' : 'text-gray-400' }}">
                                <div class="flex items-center gap-1">
                                    @foreach (array('👍', '❤️', '🔥', '😂', '👏', '✅') as $quickEmoji)
                                        <button type="button" wire:click="toggleReaction({{ $msg->id }}, '{{ $quickEmoji }}')"
                                            class="hover:scale-125 transition text-xs px-0.5" title="Реакция {{ $quickEmoji }}">
                                            {{ $quickEmoji }}
                                        </button>
                                    @endforeach
                                </div>

                                <div class="flex items-center gap-2 ml-auto">
                                    <div class="relative" x-data="{ shareOpen: false }">
                                        <button type="button"
                                            @click="if (navigator.share) { navigator.share({ title: 'ObiCRM', text: @js($shareText) }); } else { shareOpen = !shareOpen; }"
                                            class="opacity-75 hover:opacity-100 underline">
                                            Поделиться
                                        </button>
                                        <div x-show="shareOpen" @click.away="shareOpen = false" style="display:none;"
                                            class="absolute right-0 bottom-5 z-30 w-44 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-800 dark:text-gray-100 shadow-lg py-1 text-xs">
                                            <a href="https://t.me{{ urlencode(url('/admin/staff-chat-page')) }}&text={{ urlencode($shareText) }}" target="_blank"
                                                class="block px-3 py-1.5 hover:bg-gray-100 dark:hover:bg-gray-800">В Telegram</a>
                                            <a href="https://whatsapp.com{{ urlencode($shareText) }}" target="_blank"
                                                class="block px-3 py-1.5 hover:bg-gray-100 dark:hover:bg-gray-800">В WhatsApp</a>
                                            <a href="mailto:?subject={{ urlencode('Сообщение из ObiCRM') }}&body={{ urlencode($shareText) }}"
                                                class="block px-3 py-1.5 hover:bg-gray-100 dark:hover:bg-gray-800">По Email</a>
                                            <button type="button" @click="navigator.clipboard.writeText(@js($shareText)); shareOpen = false;"
                                                class="w-full text-left px-3 py-1.5 hover:bg-gray-100 dark:hover:bg-gray-800">Скопировать текст</button>
                                        </div>
                                    </div>

                                    <span>{{ $msg->created_at?->format('H:i') }}</span>
                                    @if ($isMine)
                                        <span class="font-bold {{ $msg->read_at ? 'text-sky-600 dark:text-sky-300' : 'text-gray-400' }}">
                                            {{ $msg->read_at ? '✓✓' : '✓' }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="text-center text-xs text-gray-500 bg-white/80 dark:bg-gray-900/80 rounded-full px-4 py-1.5 mx-auto w-fit my-12">
                        Сообщений пока нет. Напишите первым, отправьте смайлик или прикрепите файл!
                    </div>
                @endforelse
            </div>
            @if ($attachment)
                <div class="px-4 py-2 bg-sky-50 dark:bg-sky-950/60 border-t border-sky-200 dark:border-sky-800 flex items-center justify-between text-xs">
                    <span class="font-medium text-sky-700 dark:text-sky-300 truncate">
                        Файл: {{ $attachment->getClientOriginalName() }}
                    </span>
                    <button type="button" wire:click="removeAttachment" class="text-red-600 hover:underline font-semibold ml-3">Убрать</button>
                </div>
            @endif

            <form wire:submit.prevent="sendMessage" class="p-3 bg-white dark:bg-gray-900 border-t border-gray-200 dark:border-gray-800 flex items-center gap-2"
                x-data="{ emojiOpen: false, mentionOpen: false }">
                <label class="w-9 h-9 rounded-full bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 text-gray-600 dark:text-gray-300 flex items-center justify-center cursor-pointer shrink-0 transition"
                    title="Прикрепить фото или документ">
                    <input type="file" wire:model="attachment" class="hidden" accept="image/*,.pdf,.doc,.docx,.xls,.xlsx,.csv,.zip,.txt" />
                    &#128206;
                </label>

                <div class="relative">
                    <button type="button" @click="mentionOpen = !mentionOpen; emojiOpen = false"
                        class="w-9 h-9 rounded-full bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 text-sky-600 font-bold text-sm flex items-center justify-center shrink-0 transition"
                        title="Вызвать коллегу (@)">
                        @
                    </button>
                    <div x-show="mentionOpen" @click.away="mentionOpen = false" style="display:none;"
                        class="absolute left-0 bottom-11 z-40 w-56 max-h-56 overflow-y-auto rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 shadow-xl py-1 text-xs">
                        <div class="px-3 py-1.5 text-[10px] font-bold uppercase text-gray-400">Вызвать сотрудника</div>
                        @foreach ($this->mentionUsers as $mName)
                            <button type="button"
                                @click="$wire.set('body', ($wire.get('body') || '') + ' {{ '@' . $mName }} '); mentionOpen = false;"
                                class="w-full text-left px-3 py-2 hover:bg-sky-50 dark:hover:bg-gray-800 font-medium">
                                {{ '@' . $mName }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="relative">
                    <button type="button" @click="emojiOpen = !emojiOpen; mentionOpen = false"
                        class="w-9 h-9 rounded-full bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 text-base flex items-center justify-center shrink-0 transition"
                        title="Вставить смайлик">
                        &#128522;
                    </button>
                    <div x-show="emojiOpen" @click.away="emojiOpen = false" style="display:none;"
                        class="absolute left-0 bottom-11 z-40 w-64 rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 shadow-xl p-2.5">
                        <div style="display: grid; grid-template-columns: repeat(6, 1fr); gap: 4px; font-size: 18px;">
                            @foreach (array('😊','😂','👍','❤️','🔥','👏','✅','🚀','🤝','📞','⚠️','🚛','🔧','📄','💰','🎉','🙏','👌','👀','💡','⏳','❌','😎','🥳') as $em)
                                <button type="button"
                                    @click="$wire.set('body', ($wire.get('body') || '') + '{{ $em }}'); emojiOpen = false;"
                                    class="p-1 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800 transition">
                                    {{ $em }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <select wire:model="selectedOrderId" class="rounded-full border-gray-200 dark:border-gray-700 bg-gray-100 dark:bg-gray-800 text-xs px-3 py-2 sm:w-32">
                    <option value="">+ Заявка</option>
                    @foreach ($this->orders as $oId => $oNum)
                        <option value="{{ $oId }}">{{ $oNum }}</option>
                    @endforeach
                </select>

                <input type="text" spellcheck="true" lang="ru" wire:model.live.debounce.400ms="body"
                    placeholder="Написать сообщение..."
                    class="flex-1 rounded-full border-gray-200 dark:border-gray-700 bg-gray-100 dark:bg-gray-800 px-4 py-2 text-sm focus:bg-white dark:focus:bg-gray-900 focus:border-sky-500 focus:ring-sky-500" />

                <button type="submit" wire:loading.attr="disabled"
                    class="w-10 h-10 rounded-full bg-sky-500 hover:bg-sky-600 text-white flex items-center justify-center shrink-0 transition shadow-xs"
                    title="Отправить">
                    &#10148;
                </button>
            </form>
        </div>
    </div>
</x-filament-panels::page>