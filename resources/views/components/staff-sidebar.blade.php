@php
    $isDashboardRoute = request()->routeIs('staff.dashboard') || (request()->routeIs('dashboard') && ! request()->routeIs('admin.*'));
    $isMohonCuti = request()->routeIs('staff.leaves') && request('activeTab') === 'apply';
    $isSejarahCuti = request()->routeIs('staff.leaves') && (request('activeTab') === 'history' || ! request('activeTab'));
    $isBakiCuti = request()->routeIs('staff.leaves') && request('activeTab') === 'balance';
    $isAiAssistant = request()->routeIs('ai.assistant');
    $isProfile = request()->routeIs('settings.profile');
    $isInfoRasmi = request()->routeIs('notifications.index') || request()->routeIs('staff.announcements');
    $isPengurusanAkaun = request()->routeIs('settings.password')
        || request()->routeIs('settings.appearance')
        || request()->routeIs('settings.account.*');
    $unreadCount = auth()->user()?->unreadNotifications()->count() ?? 0;

    $activeClass = 'relative overflow-hidden rounded-full border border-blue-400/55 bg-gradient-to-r from-[#132952] via-[#18386d] to-[#1d4ed8]/60 text-white font-semibold shadow-[0_6px_20px_-6px_rgba(37,99,235,0.65)]';
    $inactiveClass = 'rounded-full border border-transparent text-slate-200/85 hover:text-white hover:bg-white/[0.06] font-medium';
@endphp

<aside
    :class="mobileSidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
    class="fixed top-0 bottom-0 left-0 z-50 w-64 text-white flex flex-col border-r border-white/10 transition-transform duration-200 ease-in-out shrink-0 overflow-hidden shadow-2xl"
    style="background: linear-gradient(180deg, #0b1933 0%, #081429 72%, #061022 100%);"
>
    {{-- Bottom Glowing Blue Wave Decoration --}}
    <svg class="pointer-events-none select-none absolute bottom-0 inset-x-0 w-full h-28 z-0 opacity-85" viewBox="0 0 256 112" preserveAspectRatio="none" aria-hidden="true">
        <defs>
            <linearGradient id="sidebarBottomWave1" x1="0%" y1="100%" x2="100%" y2="0%">
                <stop offset="0%" stop-color="#0f2854" stop-opacity="0.35" />
                <stop offset="55%" stop-color="#1d4ed8" stop-opacity="0.65" />
                <stop offset="100%" stop-color="#2563eb" stop-opacity="0.45" />
            </linearGradient>
            <linearGradient id="sidebarBottomWave2" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stop-color="#1d4ed8" stop-opacity="0.3" />
                <stop offset="100%" stop-color="#0ea5e9" stop-opacity="0.22" />
            </linearGradient>
        </defs>
        <path d="M0,96 C64,104 128,44 205,40 C230,38 246,45 256,52 L256,112 L0,112 Z" fill="url(#sidebarBottomWave1)" />
        <path d="M0,74 C52,60 95,102 162,88 C208,78 232,58 256,64 L256,112 L0,112 Z" fill="url(#sidebarBottomWave2)" />
    </svg>

    {{-- Brand Identity Header --}}
    <div class="relative z-10 px-4 py-4 border-b border-white/10 flex items-center justify-between gap-2">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3 group min-w-0" wire:navigate>
            <x-mdbb-logo :iconOnly="true" />
            <div class="border-l border-white/15 pl-3 flex flex-col leading-tight min-w-0">
                <span class="font-bold text-[13.5px] tracking-tight text-white leading-snug">
                    {{ __('Sistem Pengurusan') }}<br>{{ __('Cuti Staf') }}
                </span>
                <span class="text-[10.5px] font-medium text-slate-400 truncate mt-0.5">
                    Majlis Daerah Bandar Baharu
                </span>
            </div>
        </a>

        <button
            @click="mobileSidebarOpen = false"
            type="button"
            class="lg:hidden p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-white/10 transition cursor-pointer shrink-0"
            aria-label="Tutup Menu"
        >
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    {{-- Scrollable Navigation --}}
    <nav class="relative z-10 flex-1 px-3 py-4 overflow-y-auto" aria-label="Navigasi Utama">
        {{-- BAHAGIAN PERTAMA: MENU UTAMA --}}
        <div class="space-y-1.5">
            {{-- 1. Dashboard --}}
            <a
                href="{{ route('staff.dashboard') }}"
                wire:navigate
                @click="mobileSidebarOpen = false"
                class="group w-full flex items-center gap-3 px-3.5 py-2.5 text-[13.5px] transition-all duration-150 {{ $isDashboardRoute ? $activeClass : $inactiveClass }}"
            >
                @if ($isDashboardRoute)
                    <span class="pointer-events-none absolute -right-2 -bottom-2 w-16 h-10 rounded-full bg-blue-500/35 blur-md"></span>
                @endif
                <svg class="relative z-10 w-[18px] h-[18px] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />
                </svg>
                <span class="relative z-10">{{ __('Dashboard') }}</span>
            </a>

            {{-- 2. Mohon Cuti --}}
            <a
                href="{{ route('staff.leaves', ['activeTab' => 'apply']) }}"
                wire:navigate
                @click="mobileSidebarOpen = false"
                class="group w-full flex items-center gap-3 px-3.5 py-2.5 text-[13.5px] transition-all duration-150 {{ $isMohonCuti ? $activeClass : $inactiveClass }}"
            >
                @if ($isMohonCuti)
                    <span class="pointer-events-none absolute -right-2 -bottom-2 w-16 h-10 rounded-full bg-blue-500/35 blur-md"></span>
                @endif
                <svg class="relative z-10 w-[18px] h-[18px] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5m-9-6h.008v.008H12v-.008ZM12 15h.008v.008H12V15Zm-3-2.25h.008v.008H9v-.008ZM9 15h.008v.008H9V15Zm6-2.25h.008v.008H15v-.008Zm0 2.25h.008v.008H15V15Z" />
                </svg>
                <span class="relative z-10">{{ __('Mohon Cuti') }}</span>
            </a>

            {{-- 3. Sejarah Cuti --}}
            <a
                href="{{ route('staff.leaves', ['activeTab' => 'history']) }}"
                wire:navigate
                @click="mobileSidebarOpen = false"
                class="group w-full flex items-center gap-3 px-3.5 py-2.5 text-[13.5px] transition-all duration-150 {{ $isSejarahCuti ? $activeClass : $inactiveClass }}"
            >
                @if ($isSejarahCuti)
                    <span class="pointer-events-none absolute -right-2 -bottom-2 w-16 h-10 rounded-full bg-blue-500/35 blur-md"></span>
                @endif
                <svg class="relative z-10 w-[18px] h-[18px] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
                <span class="relative z-10">{{ __('Sejarah Cuti') }}</span>
            </a>

            {{-- 4. Baki Cuti --}}
            <a
                href="{{ route('staff.leaves', ['activeTab' => 'balance']) }}"
                wire:navigate
                @click="mobileSidebarOpen = false"
                class="group w-full flex items-center gap-3 px-3.5 py-2.5 text-[13.5px] transition-all duration-150 {{ $isBakiCuti ? $activeClass : $inactiveClass }}"
            >
                @if ($isBakiCuti)
                    <span class="pointer-events-none absolute -right-2 -bottom-2 w-16 h-10 rounded-full bg-blue-500/35 blur-md"></span>
                @endif
                <svg class="relative z-10 w-[18px] h-[18px] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.429 9.75 2.25 12l4.179 2.25m0-4.5 5.571 3 5.571-3m-11.142 0L2.25 7.5 12 2.25l9.75 5.25-4.179 2.25m0 0L21.75 12l-4.179 2.25m0 0 4.179 2.25L12 21.75 2.25 16.5l4.179-2.25m11.142 0-5.571 3-5.571-3" />
                </svg>
                <span class="relative z-10">{{ __('Baki Cuti') }}</span>
            </a>

            {{-- 5. AI Assistant --}}
            <a
                href="{{ route('ai.assistant') }}"
                wire:navigate
                @click="mobileSidebarOpen = false"
                class="group w-full flex items-center gap-3 px-3.5 py-2.5 text-[13.5px] transition-all duration-150 {{ $isAiAssistant ? $activeClass : $inactiveClass }}"
            >
                @if ($isAiAssistant)
                    <span class="pointer-events-none absolute -right-2 -bottom-2 w-16 h-10 rounded-full bg-blue-500/35 blur-md"></span>
                @endif
                <svg class="relative z-10 w-[18px] h-[18px] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 9.75a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375m-13.5 3.01c0 1.6 1.123 2.994 2.707 3.227 1.087.16 2.185.283 3.293.369V21l4.184-4.183a1.14 1.14 0 0 1 .778-.332 48.294 48.294 0 0 0 5.83-.498c1.585-.233 2.708-1.626 2.708-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0 0 12 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018Z" />
                </svg>
                <span class="relative z-10">{{ __('AI Assistant') }}</span>
            </a>
        </div>

        {{-- Divider --}}
        <div class="my-4 border-t border-white/10"></div>

        {{-- BAHAGIAN KEDUA: TETAPAN --}}
        <div>
            <div class="px-3.5 pb-2 text-[11px] font-semibold tracking-wider text-slate-400 uppercase">
                {{ __('Tetapan') }}
            </div>
            <div class="space-y-1.5">
                {{-- 6. Profil Saya --}}
                <a
                    href="{{ route('settings.profile') }}"
                    wire:navigate
                    @click="mobileSidebarOpen = false"
                    class="group w-full flex items-center gap-3 px-3.5 py-2.5 text-[13.5px] transition-all duration-150 {{ $isProfile ? $activeClass : $inactiveClass }}"
                >
                    @if ($isProfile)
                        <span class="pointer-events-none absolute -right-2 -bottom-2 w-16 h-10 rounded-full bg-blue-500/35 blur-md"></span>
                    @endif
                    <svg class="relative z-10 w-[18px] h-[18px] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.982 18.725A7.488 7.488 0 0 0 12 15.75a7.488 7.488 0 0 0-5.982 2.975m11.963 0a9 9 0 1 0-11.963 0m11.963 0A8.966 8.966 0 0 1 12 21a8.966 8.966 0 0 1-5.982-2.275M15 9.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                    </svg>
                    <span class="relative z-10">{{ __('Profil Saya') }}</span>
                </a>

                {{-- 7. Info & Pengumuman Rasmi --}}
                <a
                    href="{{ route('notifications.index') }}"
                    wire:navigate
                    @click="mobileSidebarOpen = false"
                    class="group w-full flex items-center justify-between gap-2 px-3.5 py-2.5 text-[13.5px] transition-all duration-150 {{ $isInfoRasmi ? $activeClass : $inactiveClass }}"
                >
                    @if ($isInfoRasmi)
                        <span class="pointer-events-none absolute -right-2 -bottom-2 w-16 h-10 rounded-full bg-blue-500/35 blur-md"></span>
                    @endif
                    <span class="relative z-10 flex items-center gap-3 min-w-0">
                        <svg class="w-[18px] h-[18px] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                        </svg>
                        <span class="truncate">{{ __('Info & Pengumuman Rasmi') }}</span>
                    </span>
                    @if ($unreadCount > 0)
                        <span class="relative z-10 px-1.5 py-0.5 rounded-full bg-rose-500/90 text-white text-[10px] font-bold leading-none shrink-0">
                            {{ $unreadCount }}
                        </span>
                    @endif
                </a>

                {{-- 8. Pengurusan Akaun --}}
                <a
                    href="{{ route('settings.password') }}"
                    wire:navigate
                    @click="mobileSidebarOpen = false"
                    class="group w-full flex items-center gap-3 px-3.5 py-2.5 text-[13.5px] transition-all duration-150 {{ $isPengurusanAkaun ? $activeClass : $inactiveClass }}"
                >
                    @if ($isPengurusanAkaun)
                        <span class="pointer-events-none absolute -right-2 -bottom-2 w-16 h-10 rounded-full bg-blue-500/35 blur-md"></span>
                    @endif
                    <svg class="relative z-10 w-[18px] h-[18px] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 0 1 0 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 0 1 0-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28Z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                    </svg>
                    <span class="relative z-10">{{ __('Pengurusan Akaun') }}</span>
                </a>
            </div>
        </div>
    </nav>

    {{-- BOTTOM MENU: Log Keluar --}}
    <div class="relative z-10 px-3 py-3.5 border-t border-white/10">
        <form method="POST" action="{{ route('logout') }}" class="w-full">
            @csrf
            <button
                type="submit"
                class="w-full flex items-center gap-3 px-3.5 py-2.5 rounded-full text-[13.5px] font-bold text-white hover:bg-white/[0.08] transition-colors duration-150 cursor-pointer"
            >
                <svg class="w-[18px] h-[18px] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                </svg>
                <span>{{ __('Log Keluar') }}</span>
            </button>
        </form>
    </div>
</aside>
