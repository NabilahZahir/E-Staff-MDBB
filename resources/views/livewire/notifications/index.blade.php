<?php

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Layout('components.layouts.staff-dashboard')] #[Title('Info & Pengumuman Rasmi')] class extends Component {
    public function markAsRead(string $notificationId): void
    {
        $notification = auth()->user()->notifications()->where('id', $notificationId)->first();
        if ($notification) {
            $notification->markAsRead();
        }
    }

    public function markAllAsRead(): void
    {
        auth()->user()->unreadNotifications->markAsRead();
    }

    public function with(): array
    {
        return [
            'notifications' => auth()->user()->notifications()->paginate(15),
            'unreadCount' => auth()->user()->unreadNotifications->count(),
        ];
    }
}; ?>

<div class="relative min-h-screen overflow-hidden text-white"
     style="background: radial-gradient(circle at 88% 12%, rgba(30, 64, 138, 0.36) 0%, rgba(13, 25, 48, 0.92) 45%, #071021 100%);">

    {{-- Subtle curved navy-blue ribbon swoosh in top-right matching reference --}}
    <svg class="pointer-events-none select-none absolute -top-10 -right-10 w-[440px] h-[260px] opacity-40" viewBox="0 0 440 260" fill="none" aria-hidden="true">
        <defs>
            <linearGradient id="notifRibbon" x1="0%" y1="100%" x2="100%" y2="0%">
                <stop offset="0%" stop-color="#1e3a8a" stop-opacity="0" />
                <stop offset="55%" stop-color="#2563eb" stop-opacity="0.38" />
                <stop offset="100%" stop-color="#60a5fa" stop-opacity="0.16" />
            </linearGradient>
        </defs>
        <path d="M40 250 C140 165, 250 185, 430 15" stroke="url(#notifRibbon)" stroke-width="58" stroke-linecap="round" />
    </svg>

    <div class="relative z-10 p-5 sm:p-8 lg:p-10 max-w-6xl mx-auto">

        {{-- Page Header --}}
        <div class="flex flex-wrap items-center justify-between gap-4 mb-7">
            <div class="flex items-center gap-3.5">
                <div class="w-10 h-10 rounded-xl bg-[#13223d] border border-[#2b3f66] flex items-center justify-center text-[#93afd9] shadow-sm shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                    </svg>
                </div>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-white">
                    {{ __('Info & Pengumuman Rasmi') }}
                </h1>
            </div>

            @if ($unreadCount > 0)
                <button type="button"
                        wire:click="markAllAsRead"
                        class="px-4 py-2 rounded-full border border-[#3a527a] bg-[#14233e] hover:bg-[#1c3054] text-xs font-semibold text-slate-200 transition cursor-pointer">
                    {{ __('Tanda Semua Sudah Dibaca') }} ({{ $unreadCount }})
                </button>
            @endif
        </div>

        {{-- Main Glassmorphic Card --}}
        @if ($notifications->isEmpty())
            <x-empty-announcement-state />
        @else
            <div class="space-y-3">
                @foreach ($notifications as $notification)
                    @php
                        $data = $notification->data;
                        $isUnread = is_null($notification->read_at);
                    @endphp
                    <div class="p-5 rounded-2xl border backdrop-blur-md transition flex flex-col md:flex-row justify-between items-start md:items-center gap-4 {{ $isUnread ? 'bg-[#122444]/95 border-[#3d64a8] shadow-[0_8px_24px_-8px_rgba(14,165,233,0.2)]' : 'bg-[#0e1b33]/90 border-[#2b3f66]/80' }}">
                        <div class="flex items-start gap-3.5">
                            <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 border {{ $isUnread ? 'bg-[#1d3a6e] border-[#3d64a8] text-sky-300' : 'bg-[#13223d] border-[#2b3f66] text-[#7f97bf]' }}">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                                </svg>
                            </div>
                            <div class="space-y-1">
                                <div class="flex items-center gap-2">
                                    <h4 class="font-bold text-sm text-white">{{ $data['title'] ?? __('Makluman Sistem') }}</h4>
                                    @if ($isUnread)
                                        <span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-sky-500/20 text-sky-300 border border-sky-400/30">{{ __('Baharu') }}</span>
                                    @endif
                                </div>
                                <p class="text-xs text-slate-300 leading-relaxed">{{ $data['message'] ?? '' }}</p>
                                <span class="text-[11px] text-slate-400 block pt-1">{{ $notification->created_at->diffForHumans() }}</span>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 self-end md:self-center">
                            @if (! empty($data['url']))
                                <a href="{{ $data['url'] }}" wire:navigate class="px-3.5 py-1.5 rounded-full text-xs font-semibold bg-[#14233e] border border-[#3a527a] text-slate-200 hover:bg-[#1c3054] transition">
                                    Lihat Detail
                                </a>
                            @endif

                            @if ($isUnread)
                                <button type="button" wire:click="markAsRead('{{ $notification->id }}')" class="px-3.5 py-1.5 rounded-full text-xs font-semibold bg-[#3664ab] hover:bg-[#4476c4] text-white transition cursor-pointer">
                                    Tanda Dibaca
                                </button>
                            @endif
                        </div>
                    </div>
                @endforeach

                <div class="pt-3">
                    {{ $notifications->links() }}
                </div>
            </div>
        @endif

    </div>
</div>
