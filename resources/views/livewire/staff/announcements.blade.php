<?php

use App\Models\Announcement;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Layout('components.layouts.staff-dashboard')] #[Title('Info & Pengumuman Rasmi')] class extends Component {
    public function with(): array
    {
        return [
            'pinnedAnnouncements' => Announcement::with(['user', 'unit'])->where('is_pinned', true)->latest()->get(),
            'otherAnnouncements' => Announcement::with(['user', 'unit'])->where('is_pinned', false)->latest()->paginate(10),
        ];
    }
}; ?>

<div class="relative min-h-screen overflow-hidden text-white"
     style="background: radial-gradient(circle at 88% 12%, rgba(30, 64, 138, 0.36) 0%, rgba(13, 25, 48, 0.92) 45%, #071021 100%);">

    {{-- Subtle curved navy-blue ribbon swoosh in top-right matching reference --}}
    <svg class="pointer-events-none select-none absolute -top-10 -right-10 w-[440px] h-[260px] opacity-40" viewBox="0 0 440 260" fill="none" aria-hidden="true">
        <defs>
            <linearGradient id="annRibbon" x1="0%" y1="100%" x2="100%" y2="0%">
                <stop offset="0%" stop-color="#1e3a8a" stop-opacity="0" />
                <stop offset="55%" stop-color="#2563eb" stop-opacity="0.38" />
                <stop offset="100%" stop-color="#60a5fa" stop-opacity="0.16" />
            </linearGradient>
        </defs>
        <path d="M40 250 C140 165, 250 185, 430 15" stroke="url(#annRibbon)" stroke-width="58" stroke-linecap="round" />
    </svg>

    <div class="relative z-10 p-5 sm:p-8 lg:p-10 max-w-6xl mx-auto">

        {{-- Page Header --}}
        <div class="flex items-center gap-3.5 mb-7">
            <div class="w-10 h-10 rounded-xl bg-[#13223d] border border-[#2b3f66] flex items-center justify-center text-[#93afd9] shadow-sm shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                </svg>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-white">
                {{ __('Info & Pengumuman Rasmi') }}
            </h1>
        </div>

        @if ($pinnedAnnouncements->isEmpty() && $otherAnnouncements->isEmpty())
            <x-empty-announcement-state />
        @else
            <div class="space-y-6">
                @if ($pinnedAnnouncements->isNotEmpty())
                    <div class="space-y-3">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-sky-300">
                            {{ __('Pengumuman Penting (Disematkan)') }}
                        </h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            @foreach ($pinnedAnnouncements as $ann)
                                <div class="p-5 rounded-2xl bg-[#122444]/95 border border-[#3d64a8] shadow-sm space-y-3">
                                    <div class="flex justify-between items-center gap-2">
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-sky-500/20 text-sky-300 border border-sky-400/30">
                                            {{ strtoupper($ann->type) }}
                                        </span>
                                        <span class="text-[11px] text-slate-400">{{ __('Disematkan') }}</span>
                                    </div>
                                    <h4 class="font-bold text-base text-white">{{ $ann->title }}</h4>
                                    <p class="text-xs text-slate-300 whitespace-pre-line leading-relaxed">{{ $ann->content }}</p>
                                    <div class="pt-2.5 border-t border-[#223454] flex justify-between text-[11px] text-slate-400">
                                        <span>Diterbitkan oleh: {{ $ann->user->name ?? 'Pentadbir' }}</span>
                                        <span>{{ $ann->created_at->diffForHumans() }}</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if ($otherAnnouncements->isNotEmpty())
                    <div class="space-y-3">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">
                            {{ __('Semua Pengumuman') }}
                        </h3>
                        <div class="space-y-4">
                            @foreach ($otherAnnouncements as $ann)
                                <div class="p-6 rounded-2xl bg-[#0e1b33]/90 border border-[#2b3f66]/80 shadow-sm space-y-3">
                                    <div class="flex justify-between items-center gap-2">
                                        <div class="flex items-center gap-2">
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $ann->type === 'urgent' ? 'bg-rose-500/20 text-rose-300 border border-rose-400/30' : ($ann->type === 'warning' ? 'bg-amber-500/20 text-amber-300 border border-amber-400/30' : 'bg-emerald-500/20 text-emerald-300 border border-emerald-400/30') }}">
                                                {{ $ann->type }}
                                            </span>
                                            @if ($ann->unit)
                                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-[#14233e] text-slate-300 border border-[#2b3f66]">
                                                    {{ $ann->unit->name }}
                                                </span>
                                            @endif
                                        </div>
                                        <span class="text-xs text-slate-400">{{ $ann->created_at->format('d/m/Y H:i') }}</span>
                                    </div>

                                    <h4 class="font-bold text-lg text-white">{{ $ann->title }}</h4>
                                    <p class="text-sm text-slate-300 whitespace-pre-line leading-relaxed">{{ $ann->content }}</p>

                                    <div class="pt-3 border-t border-[#223454] text-xs text-slate-400 flex justify-between">
                                        <span>Oleh: <strong class="text-slate-200">{{ $ann->user->name ?? 'Pentadbir' }}</strong></span>
                                        <span>{{ $ann->created_at->diffForHumans() }}</span>
                                    </div>
                                </div>
                            @endforeach

                            <div class="pt-2">
                                {{ $otherAnnouncements->links() }}
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        @endif

    </div>
</div>
