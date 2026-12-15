<?php

use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Services\MdbbAiAssistantService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Layout('components.layouts.staff-dashboard')] #[Title('AI Agent – Pembantu Pintar Pengurusan Cuti Staf')] class extends Component {
    public string $inputMessage = '';
    public array $messages = [];
    public bool $isLoading = false;
    public ?int $currentConversationId = null;
    public string $currentConversationTitle = 'Perbualan Baharu';
    public array $conversations = [];
    public string $searchQuery = '';
    public bool $showHistory = false;
    public ?int $editingTitleId = null;
    public string $editTitleValue = '';
    public ?int $confirmDeleteId = null;

    public function mount(): void
    {
        $this->loadConversations();
        $this->resetConversation();
    }

    public function resetConversation(): void
    {
        $this->currentConversationId = null;
        $this->currentConversationTitle = 'Perbualan Baharu';
        $this->messages = [
            [
                'role' => 'assistant',
                'content' => 'Assalamualaikum dan selamat datang ke Pembantu Pintar MDBB. Saya sedia membantu anda berkaitan pengurusan cuti dan maklumat pejabat.',
                'timestamp' => now()->format('h:i A'),
            ],
        ];
        $this->inputMessage = '';
        $this->isLoading = false;
        $this->editingTitleId = null;
        $this->confirmDeleteId = null;
        $this->dispatch('messages-updated');
    }

    public function startNewConversation(): void
    {
        $this->resetConversation();
    }

    public function loadConversations(): void
    {
        $query = auth()->user()->aiConversations()->latest();

        if ($this->searchQuery !== '') {
            $q = $this->searchQuery;
            $query->where(function ($sq) use ($q) {
                $sq->where('title', 'like', '%' . $q . '%');
            });
        }

        $this->conversations = $query->get()->map(fn ($c) => [
            'id' => $c->id,
            'title' => $c->title,
            'created_at' => $c->created_at->toIso8601String(),
            'date_group' => $this->getDateGroup($c->created_at),
        ])->toArray();
    }

    protected function getDateGroup(Carbon $date): string
    {
        if ($date->isToday()) {
            return 'Hari Ini';
        }
        if ($date->isYesterday()) {
            return 'Semalam';
        }
        if ($date->gte(now()->subDays(7))) {
            return 'Minggu Lepas';
        }

        return 'Lebih Awal';
    }

    public function loadConversation(int $conversationId): void
    {
        $conversation = auth()->user()->aiConversations()->find($conversationId);

        if (! $conversation) {
            return;
        }

        $this->currentConversationId = $conversation->id;
        $this->currentConversationTitle = $conversation->title;
        $this->editingTitleId = null;
        $this->confirmDeleteId = null;

        $dbMessages = $conversation->messages()
            ->orderBy('created_at')
            ->get()
            ->map(fn ($m) => [
                'role' => $m->role,
                'content' => $m->content,
                'timestamp' => $m->created_at->format('h:i A'),
            ])
            ->toArray();

        // If conversation has no messages in DB, show the welcome message
        if (empty($dbMessages)) {
            $this->messages = [
                [
                    'role' => 'assistant',
                    'content' => 'Assalamualaikum dan selamat datang ke Pembantu Pintar MDBB. Saya sedia membantu anda berkaitan pengurusan cuti dan maklumat pejabat.',
                    'timestamp' => $conversation->created_at->format('h:i A'),
                ],
            ];
        } else {
            $this->messages = $dbMessages;
        }

        $this->dispatch('messages-updated');
    }

    public function sendMessage(): void
    {
        $message = trim($this->inputMessage);

        if ($message === '' || $this->isLoading) {
            return;
        }

        if (mb_strlen($message) > 2000) {
            $this->addMessage('assistant', 'Mesej terlalu panjang. Sila hadkan kepada 2000 aksara.');
            $this->dispatch('messages-updated');

            return;
        }

        $this->inputMessage = '';
        $this->addMessage('user', $message);
        $this->isLoading = true;
        $this->dispatch('messages-updated');

        try {
            // Create conversation in DB if not existing yet
            if (! $this->currentConversationId) {
                $cleaned = preg_replace('/\s+/', ' ', $message) ?? $message;
                $title = mb_substr($cleaned, 0, 50);
                if (mb_strlen($cleaned) > 50) {
                    $lastSpace = mb_strrpos($title, ' ');
                    $title = $lastSpace !== false && $lastSpace > 20 ? mb_substr($title, 0, $lastSpace) . '...' : $title . '...';
                }

                $conversation = auth()->user()->aiConversations()->create([
                    'title' => $title ?: 'Perbualan Baharu',
                ]);
                $this->currentConversationId = $conversation->id;
                $this->currentConversationTitle = $conversation->title;
            }

            // Save user message to DB
            AiMessage::create([
                'conversation_id' => $this->currentConversationId,
                'role' => 'user',
                'content' => $message,
            ]);

            // Build history from previous messages (excluding the one we just added)
            $history = collect($this->messages)
                ->filter(fn ($m) => in_array($m['role'], ['user', 'assistant']))
                ->slice(0, -1)
                ->take(-10)
                ->map(fn ($m) => ['role' => $m['role'], 'content' => $m['content']])
                ->values()
                ->toArray();

            // Call AI service
            /** @var MdbbAiAssistantService $service */
            $service = app(MdbbAiAssistantService::class);
            $response = $service->ask(auth()->user(), $message, $history);

            // Save AI response to DB
            AiMessage::create([
                'conversation_id' => $this->currentConversationId,
                'role' => 'assistant',
                'content' => $response,
            ]);

            $this->addMessage('assistant', $response);
            $this->loadConversations();

        } catch (\Throwable $e) {
            Log::error('AI Agent Volt error: ' . $e->getMessage());
            $this->addMessage('assistant', 'Maaf, ralat berlaku semasa memproses permintaan anda. Sila cuba sebentar lagi.');
        } finally {
            $this->isLoading = false;
            $this->dispatch('messages-updated');
        }
    }

    protected function addMessage(string $role, string $content): void
    {
        $this->messages[] = [
            'role' => $role,
            'content' => $content,
            'timestamp' => now()->format('h:i A'),
        ];
    }

    public function askSuggestion(string $question): void
    {
        $this->inputMessage = $question;
        $this->sendMessage();
    }

    public function deleteConversation(int $conversationId): void
    {
        auth()->user()->aiConversations()->find($conversationId)?->delete();

        if ($this->currentConversationId === $conversationId) {
            $this->resetConversation();
        }

        $this->confirmDeleteId = null;
        $this->loadConversations();
    }

    public function startEditTitle(int $conversationId, string $currentTitle): void
    {
        $this->editingTitleId = $conversationId;
        $this->editTitleValue = $currentTitle;
    }

    public function saveTitle(): void
    {
        if (! $this->editingTitleId || trim($this->editTitleValue) === '') {
            $this->editingTitleId = null;

            return;
        }

        $newTitle = mb_substr(trim($this->editTitleValue), 0, 100);

        auth()->user()->aiConversations()
            ->find($this->editingTitleId)
            ?->update(['title' => $newTitle]);

        if ($this->currentConversationId === $this->editingTitleId) {
            $this->currentConversationTitle = $newTitle;
        }

        $this->editingTitleId = null;
        $this->loadConversations();
    }

    public function cancelEditTitle(): void
    {
        $this->editingTitleId = null;
        $this->editTitleValue = '';
    }

    public function updatedSearchQuery(): void
    {
        $this->loadConversations();
    }

    public function getSuggestedQuestions(): array
    {
        if (auth()->check() && auth()->user()->isAdmin()) {
            return [
                'Berapa statistik keseluruhan cuti staf tahun ini?',
                'Berapa jumlah permohonan cuti pending kelulusan?',
                'Senarai permohonan cuti terkini?',
                'Cuti umum terdekat bila?',
            ];
        }

        return [
            'Cuti umum terdekat bila?',
            'Baki cuti saya berapa hari?',
            'Status permohonan cuti saya?',
            'Apakah jenis cuti yang disediakan?',
        ];
    }
}; ?>

<div class="flex h-[calc(100vh-0px)] overflow-hidden bg-gradient-to-br from-[#f2f0ff] via-[#ebe7ff] to-[#f4f0ff] dark:from-[#071021] dark:via-[#0b172c] dark:to-[#111936] text-slate-900 dark:text-slate-100 transition-colors duration-200">

    {{-- ═══ LEFT: CHAT HISTORY SIDEBAR (COLLAPSIBLE) ═══ --}}
    @if($showHistory)
    <div class="w-72 shrink-0 flex flex-col bg-white/70 dark:bg-[#0c182f]/90 backdrop-blur-md border-r border-purple-100/80 dark:border-[#24385c] overflow-hidden shadow-xs">

        {{-- Sidebar Header --}}
        <div class="px-4 py-4 border-b border-purple-100/60 dark:border-[#24385c]">
            <button wire:click="startNewConversation"
                    class="w-full flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-gradient-to-r from-violet-600 to-purple-600 text-white text-sm font-semibold shadow-sm hover:from-violet-700 hover:to-purple-700 transition-all cursor-pointer">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
                </svg>
                {{ __('Perbualan Baharu') }}
            </button>
        </div>

        {{-- Search --}}
        <div class="px-4 py-3 border-b border-purple-100/60 dark:border-[#24385c]">
            <div class="relative">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-purple-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/>
                </svg>
                <input wire:model.live.debounce.300ms="searchQuery"
                       type="text"
                       placeholder="{{ __('Cari perbualan...') }}"
                       class="w-full pl-9 pr-3 py-2 rounded-xl bg-purple-50/70 dark:bg-[#13233f] border border-purple-100/80 dark:border-[#2c426b] text-xs text-slate-700 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-purple-300"/>
            </div>
        </div>

        {{-- Conversation List --}}
        <div class="flex-1 overflow-y-auto py-2">
            @php
                $grouped = collect($conversations)->groupBy('date_group');
                $groupOrder = ['Hari Ini', 'Semalam', 'Minggu Lepas', 'Lebih Awal'];
            @endphp

            @forelse ($groupOrder as $group)
                @if($grouped->has($group))
                    <div class="px-4 pt-3 pb-1">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-purple-400">{{ $group }}</span>
                    </div>
                    @foreach($grouped[$group] as $conv)
                        <div class="px-3 mb-0.5 group relative"
                             wire:key="conv-{{ $conv['id'] }}">
                            @if($editingTitleId === $conv['id'])
                                {{-- Edit title inline --}}
                                <div class="flex items-center gap-1 px-2 py-1.5 bg-white rounded-xl border border-purple-200">
                                    <input wire:model="editTitleValue"
                                           wire:keydown.enter="saveTitle"
                                           wire:keydown.escape="cancelEditTitle"
                                           type="text"
                                           class="flex-1 text-xs bg-transparent border-0 px-1 py-0.5 focus:outline-none text-slate-800"
                                           autofocus/>
                                    <button wire:click="saveTitle" class="text-violet-600 hover:text-violet-800 p-1">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/>
                                        </svg>
                                    </button>
                                    <button wire:click="cancelEditTitle" class="text-slate-400 hover:text-slate-600 p-1">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/>
                                        </svg>
                                    </button>
                                </div>
                            @elseif($confirmDeleteId === $conv['id'])
                                {{-- Confirm delete --}}
                                <div class="px-3 py-2 rounded-xl bg-red-50 border border-red-200">
                                    <p class="text-xs text-red-700 font-medium mb-2">Padam perbualan ini?</p>
                                    <div class="flex gap-2">
                                        <button wire:click="deleteConversation({{ $conv['id'] }})"
                                                class="flex-1 text-xs bg-red-600 text-white rounded-lg px-2 py-1 font-semibold hover:bg-red-700 transition">
                                            Padam
                                        </button>
                                        <button wire:click="$set('confirmDeleteId', null)"
                                                class="flex-1 text-xs bg-slate-200 text-slate-700 rounded-lg px-2 py-1 font-semibold hover:bg-slate-300 transition">
                                            Batal
                                        </button>
                                    </div>
                                </div>
                            @else
                                <div class="flex items-center gap-1.5 w-full px-2.5 py-2 rounded-xl cursor-pointer transition-all
                                    {{ $currentConversationId === $conv['id']
                                        ? 'bg-purple-100/90 dark:bg-violet-900/50 text-purple-900 dark:text-white font-semibold shadow-xs'
                                        : 'text-slate-600 dark:text-slate-300 hover:bg-purple-50 dark:hover:bg-white/5 hover:text-slate-900 dark:hover:text-white' }}">
                                    <button wire:click="loadConversation({{ $conv['id'] }})"
                                            class="flex-1 text-left min-w-0">
                                        <span class="text-xs truncate block">{{ $conv['title'] }}</span>
                                    </button>
                                    {{-- Action icons — visible on hover --}}
                                    <div class="shrink-0 flex items-center gap-0.5 opacity-0 group-hover:opacity-100 transition-opacity">
                                        <button wire:click="startEditTitle({{ $conv['id'] }}, '{{ addslashes($conv['title']) }}')"
                                                title="Namakan semula"
                                                class="p-1 rounded-md hover:bg-purple-200 text-purple-500 hover:text-purple-700">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Z"/>
                                            </svg>
                                        </button>
                                        <button wire:click="$set('confirmDeleteId', {{ $conv['id'] }})"
                                                title="Padam"
                                                class="p-1 rounded-md hover:bg-red-100 text-slate-400 hover:text-red-600">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916"/>
                                            </svg>
                                        </button>
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endforeach
                @endif
            @empty
            @endforelse

            @if(empty($conversations))
                <div class="flex flex-col items-center justify-center py-12 px-4 text-center">
                    <svg class="w-9 h-9 text-purple-300 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z"/>
                    </svg>
                    <p class="text-xs text-purple-400 font-medium">
                        {{ $searchQuery ? __('Tiada perbualan dijumpai.') : __('Belum ada perbualan.') }}
                    </p>
                </div>
            @endif
        </div>
    </div>
    @endif

    {{-- ═══ CENTER: MAIN CHAT AREA ═══ --}}
    <div class="flex-1 flex flex-col min-w-0 overflow-hidden relative">

        {{-- Chat Header --}}
        <div class="shrink-0 px-6 py-4 border-b border-purple-100/60 dark:border-[#24385c] bg-white/50 dark:bg-[#0c182f]/80 backdrop-blur-md">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    {{-- Sparkle Icon as in Reference --}}
                    <div class="w-8 h-8 rounded-xl bg-purple-100 dark:bg-violet-950/70 flex items-center justify-center text-purple-600 dark:text-violet-300 shadow-xs">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M12 1L9.5 8.5H2l6 4.5-2.5 7.5L12 16l6.5 4.5-2.5-7.5 6-4.5h-7.5z"/>
                        </svg>
                    </div>
                    <div>
                        <h1 class="text-lg font-bold text-slate-800 dark:text-white leading-tight">{{ __('AI Agent') }}</h1>
                        <p class="text-xs text-purple-500 dark:text-violet-300 font-medium">{{ __('Pembantu Pintar Pengurusan Cuti Staf') }}</p>
                    </div>
                </div>

                {{-- Action / Title --}}
                <div class="flex items-center gap-2">
                    <button wire:click="$toggle('showHistory')"
                            title="{{ __('Sejarah Perbualan') }}"
                            class="flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white/80 dark:bg-[#13233f] hover:bg-purple-100 dark:hover:bg-[#1a2f55] border border-purple-100 dark:border-[#2c426b] text-purple-700 dark:text-violet-200 transition cursor-pointer text-xs font-semibold shadow-2xs">
                        <svg class="w-4 h-4 text-purple-600 dark:text-violet-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                        <span>{{ __('Sejarah Chat') }}</span>
                    </button>
                    <span class="text-xs font-medium text-slate-500 dark:text-slate-300 bg-white/70 dark:bg-[#13233f] px-3 py-1.5 rounded-xl border border-purple-100 dark:border-[#2c426b] hidden sm:inline-block">
                        {{ $currentConversationTitle }}
                    </span>
                    <button wire:click="startNewConversation"
                            title="{{ __('Mulakan Semula') }}"
                            class="p-2 rounded-xl bg-white/70 dark:bg-[#13233f] border border-purple-100 dark:border-[#2c426b] text-purple-600 dark:text-violet-300 hover:bg-purple-100 dark:hover:bg-[#1a2f55] transition cursor-pointer">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99"/>
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        {{-- Messages Area --}}
        <div id="chat-messages"
             class="flex-1 overflow-y-auto px-6 py-5 space-y-4 relative"
             wire:ignore.self>

            {{-- Message Bubbles --}}
            @foreach($messages as $i => $msg)
                @if($msg['role'] === 'user')
                    {{-- User message: right-aligned dark pill as in reference --}}
                    <div class="flex flex-col items-end gap-1" wire:key="msg-{{ $i }}">
                        <div class="max-w-[75%] bg-[#1a1a2e] text-white px-5 py-3 rounded-2xl rounded-tr-xs shadow-sm text-sm leading-relaxed whitespace-pre-wrap font-medium">
                            {{ $msg['content'] }}
                        </div>
                        <span class="text-[10px] text-slate-400 mr-2">{{ $msg['timestamp'] }}</span>
                    </div>
                @else
                    {{-- AI message: left-aligned white glass card with robot avatar as in reference --}}
                    <div class="flex items-start gap-3" wire:key="msg-{{ $i }}">
                        {{-- Robot Avatar --}}
                        <div class="w-9 h-9 rounded-2xl bg-gradient-to-br from-violet-500 via-purple-600 to-indigo-700 flex items-center justify-center shrink-0 shadow-sm border border-white/60">
                            <svg class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M12 2a2 2 0 0 1 2 2c0 .74-.4 1.39-1 1.73V7h1a7 7 0 0 1 7 7h1a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1h-1v1a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-1H2a1 1 0 0 1-1-1v-3a1 1 0 0 1 1-1h1a7 7 0 0 1 7-7h1V5.73c-.6-.34-1-.99-1-1.73a2 2 0 0 1 2-2M7.5 13A2.5 2.5 0 0 0 5 15.5 2.5 2.5 0 0 0 7.5 18 2.5 2.5 0 0 0 10 15.5 2.5 2.5 0 0 0 7.5 13m9 0a2.5 2.5 0 0 0-2.5 2.5 2.5 2.5 0 0 0 2.5 2.5 2.5 2.5 0 0 0 2.5-2.5 2.5 2.5 0 0 0-2.5-2.5z"/>
                            </svg>
                        </div>
                        <div class="max-w-[75%] flex flex-col gap-1">
                            <div class="bg-white/95 dark:bg-[#13233f] border border-white/80 dark:border-[#2c426b] backdrop-blur-md px-5 py-3.5 rounded-2xl rounded-tl-xs shadow-sm text-sm text-slate-800 dark:text-slate-100 leading-relaxed whitespace-pre-wrap font-normal">
                                {{ $msg['content'] }}
                            </div>
                            <span class="text-[10px] text-slate-400 ml-2">{{ $msg['timestamp'] }}</span>
                        </div>
                    </div>
                @endif
            @endforeach

            {{-- Typing / Loading indicator --}}
            @if($isLoading)
                <div class="flex items-start gap-3" wire:key="loading-indicator">
                    <div class="w-9 h-9 rounded-2xl bg-gradient-to-br from-violet-500 to-purple-600 flex items-center justify-center shrink-0 shadow-sm">
                        <svg class="w-5 h-5 text-white animate-pulse" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M12 2a2 2 0 0 1 2 2c0 .74-.4 1.39-1 1.73V7h1a7 7 0 0 1 7 7h1a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1h-1v1a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-1H2a1 1 0 0 1-1-1v-3a1 1 0 0 1 1-1h1a7 7 0 0 1 7-7h1V5.73c-.6-.34-1-.99-1-1.73a2 2 0 0 1 2-2M7.5 13A2.5 2.5 0 0 0 5 15.5 2.5 2.5 0 0 0 7.5 18 2.5 2.5 0 0 0 10 15.5 2.5 2.5 0 0 0 7.5 13m9 0a2.5 2.5 0 0 0-2.5 2.5 2.5 2.5 0 0 0 2.5 2.5 2.5 2.5 0 0 0 2.5-2.5 2.5 2.5 0 0 0-2.5-2.5z"/>
                        </svg>
                    </div>
                    <div class="bg-white/95 border border-white/80 backdrop-blur-md px-5 py-3 rounded-2xl rounded-tl-xs shadow-sm">
                        <div class="flex items-center gap-1.5 py-1">
                            <span class="w-2 h-2 rounded-full bg-purple-400 animate-bounce" style="animation-delay:0ms"></span>
                            <span class="w-2 h-2 rounded-full bg-purple-500 animate-bounce" style="animation-delay:150ms"></span>
                            <span class="w-2 h-2 rounded-full bg-purple-600 animate-bounce" style="animation-delay:300ms"></span>
                        </div>
                    </div>
                </div>
            @endif

            {{-- 3D Robot Illustration with Calendar & Checklist at bottom of chat (matching reference) --}}
            @if(count($messages) <= 3)
                <div class="flex justify-center pt-4 pb-2 opacity-90 pointer-events-none select-none">
                    <svg width="240" height="110" viewBox="0 0 240 110" fill="none" xmlns="http://www.w3.org/2000/svg">
                        {{-- Shadow ellipse --}}
                        <ellipse cx="120" cy="100" rx="90" ry="8" fill="#c4b5fd" opacity="0.3"/>

                        {{-- Calendar Card on Left --}}
                        <g transform="translate(30, 20)">
                            <rect width="65" height="70" rx="12" fill="#ffffff" filter="drop-shadow(0 4px 6px rgba(124,58,237,0.08))"/>
                            <rect width="65" height="18" rx="12" fill="#7c3aed"/>
                            <rect y="10" width="65" height="8" fill="#7c3aed"/>
                            {{-- Spiral rings --}}
                            <rect x="12" y="-4" width="4" height="10" rx="2" fill="#4c1d95"/>
                            <rect x="26" y="-4" width="4" height="10" rx="2" fill="#4c1d95"/>
                            <rect x="40" y="-4" width="4" height="10" rx="2" fill="#4c1d95"/>
                            <rect x="54" y="-4" width="4" height="10" rx="2" fill="#4c1d95"/>
                            {{-- Calendar grid checks --}}
                            <rect x="10" y="26" width="10" height="8" rx="2" fill="#ede9fe"/>
                            <rect x="25" y="26" width="10" height="8" rx="2" fill="#ede9fe"/>
                            <rect x="40" y="26" width="10" height="8" rx="2" fill="#8b5cf6"/>
                            <rect x="10" y="38" width="10" height="8" rx="2" fill="#8b5cf6"/>
                            <rect x="25" y="38" width="10" height="8" rx="2" fill="#ede9fe"/>
                            <rect x="40" y="38" width="10" height="8" rx="2" fill="#ede9fe"/>
                            <rect x="10" y="50" width="10" height="8" rx="2" fill="#ede9fe"/>
                            <rect x="25" y="50" width="10" height="8" rx="2" fill="#8b5cf6"/>
                            <rect x="40" y="50" width="10" height="8" rx="2" fill="#ede9fe"/>
                        </g>

                        {{-- Checklist Document on Right --}}
                        <g transform="translate(150, 25)">
                            <rect width="55" height="68" rx="10" fill="#ffffff" filter="drop-shadow(0 4px 6px rgba(124,58,237,0.08))"/>
                            <rect x="10" y="12" width="35" height="4" rx="2" fill="#c4b5fd"/>
                            {{-- Check 1 --}}
                            <circle cx="15" cy="28" r="5" fill="#10b981"/>
                            <path d="M13 28 L14.5 29.5 L17.5 26.5" stroke="#ffffff" stroke-width="1.5" stroke-linecap="round"/>
                            <rect x="24" y="26" width="22" height="4" rx="2" fill="#e2e8f0"/>
                            {{-- Check 2 --}}
                            <circle cx="15" cy="42" r="5" fill="#10b981"/>
                            <path d="M13 42 L14.5 43.5 L17.5 40.5" stroke="#ffffff" stroke-width="1.5" stroke-linecap="round"/>
                            <rect x="24" y="40" width="22" height="4" rx="2" fill="#e2e8f0"/>
                            {{-- Line 3 --}}
                            <circle cx="15" cy="56" r="5" fill="#cbd5e1"/>
                            <rect x="24" y="54" width="18" height="4" rx="2" fill="#e2e8f0"/>
                        </g>

                        {{-- Friendly 3D Robot in Center --}}
                        <g transform="translate(95, 10)">
                            {{-- Body --}}
                            <rect x="10" y="48" width="36" height="34" rx="14" fill="#ffffff" filter="drop-shadow(0 4px 8px rgba(124,58,237,0.15))"/>
                            <rect x="14" y="52" width="28" height="24" rx="10" fill="#f5f3ff"/>
                            <circle cx="28" cy="64" r="5" fill="#8b5cf6"/>
                            {{-- Arms --}}
                            <rect x="2" y="50" width="8" height="18" rx="4" fill="#ffffff"/>
                            <rect x="46" y="44" width="8" height="20" rx="4" fill="#ffffff" transform="rotate(25 46 44)"/>
                            {{-- Head --}}
                            <rect x="6" y="14" width="44" height="32" rx="14" fill="#ffffff" filter="drop-shadow(0 4px 6px rgba(124,58,237,0.12))"/>
                            {{-- Face Screen --}}
                            <rect x="10" y="17" width="36" height="25" rx="10" fill="#1e1b4b"/>
                            {{-- Cute Eyes --}}
                            <ellipse cx="20" cy="28" rx="4.5" ry="5.5" fill="#a78bfa"/>
                            <ellipse cx="36" cy="28" rx="4.5" ry="5.5" fill="#a78bfa"/>
                            <circle cx="21" cy="27" r="2" fill="#ffffff"/>
                            <circle cx="37" cy="27" r="2" fill="#ffffff"/>
                            {{-- Smile --}}
                            <path d="M24 35 Q28 39 32 35" stroke="#a78bfa" stroke-width="1.8" stroke-linecap="round" fill="none"/>
                            {{-- Antenna --}}
                            <rect x="26" y="6" width="4" height="8" rx="2" fill="#8b5cf6"/>
                            <circle cx="28" cy="5" r="3.5" fill="#c4b5fd"/>
                        </g>
                    </svg>
                </div>
            @endif
        </div>

        {{-- ─── INPUT BAR (Fixed at bottom matching reference) ─── --}}
        <div class="shrink-0 px-6 py-4 border-t border-purple-100/60 dark:border-[#24385c] bg-white/50 dark:bg-[#0c182f]/80 backdrop-blur-md"
             x-data="{
                 autoResize(el) {
                     el.style.height = 'auto';
                     el.style.height = Math.min(el.scrollHeight, 140) + 'px';
                 }
             }">
            <div class="flex items-center gap-3 bg-white/95 dark:bg-[#13233f] backdrop-blur-md border border-purple-100 dark:border-[#2c426b] rounded-2xl px-4 py-2.5 shadow-sm focus-within:border-purple-300 focus-within:ring-2 focus-within:ring-purple-100 dark:focus-within:ring-violet-900/50 transition-all">
                {{-- Plus (+) icon on left as in reference --}}
                <button type="button"
                        wire:click="startNewConversation"
                        title="{{ __('Perbualan Baharu') }}"
                        class="shrink-0 w-8 h-8 rounded-full bg-slate-100 dark:bg-[#1c3054] hover:bg-purple-100 dark:hover:bg-violet-900/50 text-slate-500 dark:text-slate-300 hover:text-purple-700 dark:hover:text-white flex items-center justify-center transition cursor-pointer">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
                    </svg>
                </button>

                {{-- Textarea with enter to send --}}
                <textarea
                    wire:model="inputMessage"
                    @keydown.enter="if (!$event.shiftKey) { $event.preventDefault(); $wire.sendMessage(); $nextTick(() => { $el.style.height = 'auto'; }); }"
                    @input="autoResize($el)"
                    rows="1"
                    placeholder="{{ __('Tanya apa-apa soalan berkaitan cuti...') }}"
                    @if($isLoading) disabled @endif
                    class="flex-1 resize-none bg-transparent text-sm text-slate-800 dark:text-white placeholder-slate-400 focus:outline-none max-h-36 leading-relaxed disabled:opacity-50 py-1"
                    style="height: auto; overflow-y: hidden;"
                ></textarea>

                {{-- Microphone icon as in reference --}}
                <button type="button"
                        title="{{ __('Input Suara (Fungsi akan datang)') }}"
                        class="shrink-0 text-slate-400 hover:text-purple-600 transition p-1 cursor-pointer">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 18.75a6 6 0 0 0 6-6v-1.5m-6 7.5a6 6 0 0 1-6-6v-1.5m6 7.5v3.75m-3.75 0h7.5M12 15a3 3 0 0 0 3-3V6a3 3 0 0 0-6 0v6a3 3 0 0 0 3 3Z"/>
                    </svg>
                </button>

                {{-- Send button (dark rounded circle with paper plane as in reference) --}}
                <button wire:click="sendMessage"
                        wire:loading.attr="disabled"
                        @if($isLoading) disabled @endif
                        title="{{ __('Hantar') }}"
                        class="shrink-0 w-9 h-9 rounded-full bg-[#1a1a2e] dark:bg-violet-600 hover:bg-purple-900 dark:hover:bg-violet-700 flex items-center justify-center text-white shadow-sm transition disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer">
                    <svg class="w-4 h-4 translate-x-0.5 -translate-y-0.5" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/>
                    </svg>
                </button>
            </div>
            <p class="text-[10px] text-slate-400 mt-1.5 ml-1">{{ __('Tekan Enter untuk hantar • Shift + Enter untuk baris baharu') }}</p>
        </div>
    </div>

    {{-- ═══ RIGHT: QUICK HELP PANEL ═══ --}}
    <div class="w-76 shrink-0 flex flex-col bg-white/70 dark:bg-[#0c182f]/90 backdrop-blur-md border-l border-purple-100/80 dark:border-[#24385c] overflow-y-auto p-4 gap-4 hidden lg:flex shadow-xs">

        {{-- Section 1: Bantuan Pantas --}}
        <div class="bg-white/80 dark:bg-[#13233f] backdrop-blur-sm rounded-2xl border border-purple-100/90 dark:border-[#2c426b] shadow-xs p-4">
            <div class="flex items-center gap-2 mb-3.5">
                <div class="w-7 h-7 rounded-lg bg-purple-100 dark:bg-violet-950/70 flex items-center justify-center text-purple-600 dark:text-violet-300">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M12 1L9.5 8.5H2l6 4.5-2.5 7.5L12 16l6.5 4.5-2.5-7.5 6-4.5h-7.5z"/>
                    </svg>
                </div>
                <h3 class="font-bold text-slate-800 dark:text-white text-sm">{{ __('Bantuan Pantas') }}</h3>
            </div>
            <div class="space-y-1.5">
                <button wire:click="askSuggestion('Paparkan kalendar cuti umum bagi tahun ini.')"
                        class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl bg-purple-50/70 dark:bg-[#182c4f] hover:bg-purple-100/80 dark:hover:bg-[#213a66] border border-purple-100/80 dark:border-[#2c426b] text-left transition-all group cursor-pointer">
                    <div class="flex items-center gap-2.5">
                        <svg class="w-4 h-4 text-purple-500 dark:text-violet-300 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5"/>
                        </svg>
                        <span class="text-xs font-semibold text-slate-700 dark:text-slate-200">{{ __('Kalendar Cuti Umum') }}</span>
                    </div>
                    <svg class="w-4 h-4 text-purple-400 group-hover:text-purple-600 transition" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/>
                    </svg>
                </button>
                <button wire:click="askSuggestion('Apakah jenis-jenis cuti yang disediakan oleh sistem ini?')"
                        class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl bg-purple-50/70 dark:bg-[#182c4f] hover:bg-purple-100/80 dark:hover:bg-[#213a66] border border-purple-100/80 dark:border-[#2c426b] text-left transition-all group cursor-pointer">
                    <div class="flex items-center gap-2.5">
                        <svg class="w-4 h-4 text-purple-500 dark:text-violet-300 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.242 5.992h12m-12 6.003H20.24m-12 5.999h12M4.117 7.495v-3.75H2.99m1.125 3.75H2.99m1.125 0H5.24m-1.92 2.577a1.125 1.125 0 1 1 1.591 1.59l-1.83 1.83h2.16M2.99 15.745h1.125a1.125 1.125 0 0 1 0 2.25H3.74m0-.002h.375a1.125 1.125 0 0 1 0 2.25H2.99"/>
                        </svg>
                        <span class="text-xs font-semibold text-slate-700 dark:text-slate-200">{{ __('Jenis-Jenis Cuti') }}</span>
                    </div>
                    <svg class="w-4 h-4 text-purple-400 group-hover:text-purple-600 transition" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/>
                    </svg>
                </button>
                <button wire:click="askSuggestion('Bagaimana cara untuk memohon cuti? Apakah langkah-langkahnya?')"
                        class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl bg-purple-50/70 dark:bg-[#182c4f] hover:bg-purple-100/80 dark:hover:bg-[#213a66] border border-purple-100/80 dark:border-[#2c426b] text-left transition-all group cursor-pointer">
                    <div class="flex items-center gap-2.5">
                        <svg class="w-4 h-4 text-purple-500 dark:text-violet-300 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25"/>
                        </svg>
                        <span class="text-xs font-semibold text-slate-700 dark:text-slate-200">{{ __('Panduan Mohon Cuti') }}</span>
                    </div>
                    <svg class="w-4 h-4 text-purple-400 group-hover:text-purple-600 transition" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/>
                    </svg>
                </button>
                <button wire:click="askSuggestion('Apakah soalan-soalan lazim (FAQ) berkaitan cuti yang sering ditanya?')"
                        class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl bg-purple-50/70 dark:bg-[#182c4f] hover:bg-purple-100/80 dark:hover:bg-[#213a66] border border-purple-100/80 dark:border-[#2c426b] text-left transition-all group cursor-pointer">
                    <div class="flex items-center gap-2.5">
                        <svg class="w-4 h-4 text-purple-500 dark:text-violet-300 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 5.25h.008v.008H12v-.008Z"/>
                        </svg>
                        <span class="text-xs font-semibold text-slate-700 dark:text-slate-200">{{ __('Soalan Lazim (FAQ)') }}</span>
                    </div>
                    <svg class="w-4 h-4 text-purple-400 group-hover:text-purple-600 transition" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/>
                    </svg>
                </button>
            </div>
        </div>

        {{-- Section 2: Contoh Soalan --}}
        <div class="bg-white/80 dark:bg-[#13233f] backdrop-blur-sm rounded-2xl border border-purple-100/90 dark:border-[#2c426b] shadow-xs p-4">
            <div class="flex items-center gap-2 mb-3.5">
                <div class="w-7 h-7 rounded-lg bg-purple-100 dark:bg-violet-950/70 flex items-center justify-center text-purple-600 dark:text-violet-300">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z"/>
                    </svg>
                </div>
                <h3 class="font-bold text-slate-800 dark:text-white text-sm">{{ __('Contoh Soalan') }}</h3>
            </div>
            <div class="space-y-1.5">
                @foreach($this->getSuggestedQuestions() as $q)
                    <button wire:click="askSuggestion('{{ addslashes($q) }}')"
                            class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl bg-purple-50/70 dark:bg-[#182c4f] hover:bg-purple-100/80 dark:hover:bg-[#213a66] border border-purple-100/80 dark:border-[#2c426b] text-left transition-all group cursor-pointer">
                        <span class="text-xs text-slate-700 dark:text-slate-200 group-hover:text-purple-900 dark:group-hover:text-white transition font-medium leading-snug">{{ $q }}</span>
                        <svg class="w-4 h-4 text-purple-400 group-hover:text-purple-600 shrink-0 ml-2 transition" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/>
                        </svg>
                    </button>
                @endforeach
            </div>
        </div>

        {{-- Cute Waving 3D Robot Illustration at bottom right (matching reference) --}}
        <div class="flex justify-center pt-2 select-none">
            <svg width="110" height="110" viewBox="0 0 110 110" fill="none" xmlns="http://www.w3.org/2000/svg">
                {{-- Glow / shadow --}}
                <ellipse cx="55" cy="100" rx="35" ry="5" fill="#c4b5fd" opacity="0.4"/>

                {{-- Body --}}
                <rect x="30" y="58" width="50" height="36" rx="16" fill="#ffffff" filter="drop-shadow(0 4px 6px rgba(124,58,237,0.12))"/>
                <rect x="35" y="62" width="40" height="26" rx="12" fill="#f5f3ff"/>
                <circle cx="55" cy="75" r="5" fill="#8b5cf6"/>

                {{-- Left Arm (resting) --}}
                <rect x="20" y="62" width="10" height="20" rx="5" fill="#ffffff"/>

                {{-- Right Arm (waving upward as in reference) --}}
                <rect x="76" y="52" width="10" height="24" rx="5" fill="#ffffff" transform="rotate(35 76 52)"/>
                <circle cx="95" cy="48" r="6" fill="#ffffff"/>

                {{-- Motion / Sound Waves around waving hand --}}
                <path d="M85 30 Q92 26 95 32" stroke="#8b5cf6" stroke-width="2" stroke-linecap="round" fill="none"/>
                <path d="M92 22 Q102 18 105 26" stroke="#8b5cf6" stroke-width="2" stroke-linecap="round" fill="none"/>

                {{-- Head --}}
                <rect x="24" y="16" width="62" height="42" rx="18" fill="#ffffff" filter="drop-shadow(0 4px 8px rgba(124,58,237,0.15))"/>
                {{-- Dark Screen Face --}}
                <rect x="28" y="20" width="54" height="34" rx="14" fill="#1e1b4b"/>

                {{-- Happy Glowing Eyes --}}
                <ellipse cx="43" cy="36" rx="6" ry="7" fill="#a78bfa"/>
                <ellipse cx="67" cy="36" rx="6" ry="7" fill="#a78bfa"/>
                <circle cx="44.5" cy="34" r="2.5" fill="#ffffff"/>
                <circle cx="68.5" cy="34" r="2.5" fill="#ffffff"/>

                {{-- Smile --}}
                <path d="M50 44 Q55 48 60 44" stroke="#a78bfa" stroke-width="2" stroke-linecap="round" fill="none"/>

                {{-- Head antenna --}}
                <rect x="53" y="6" width="4" height="10" rx="2" fill="#8b5cf6"/>
                <circle cx="55" cy="5" r="4" fill="#c4b5fd"/>
            </svg>
        </div>
    </div>
</div>

@script
<script>
    Livewire.on('messages-updated', () => {
        setTimeout(() => {
            const container = document.getElementById('chat-messages');
            if (container) {
                container.scrollTo({ top: container.scrollHeight, behavior: 'smooth' });
            }
        }, 50);
    });

    document.addEventListener('livewire:initialized', () => {
        setTimeout(() => {
            const container = document.getElementById('chat-messages');
            if (container) {
                container.scrollTop = container.scrollHeight;
            }
        }, 100);
    });
</script>
@endscript
