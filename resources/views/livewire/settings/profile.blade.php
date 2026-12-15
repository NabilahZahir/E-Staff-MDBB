<?php

use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Layout('components.layouts.staff-dashboard')] #[Title('Profil Saya')] class extends Component {
    /**
     * Provide data to the template.
     *
     * @return array<string, mixed>
     */
    public function with(): array
    {
        return [
            'user' => Auth::user()->loadMissing('unit'),
        ];
    }
}; ?>

<div class="relative min-h-screen overflow-hidden text-white"
     style="background: radial-gradient(circle at 88% 12%, rgba(30, 64, 138, 0.36) 0%, rgba(13, 25, 48, 0.92) 45%, #071021 100%);">

    {{-- Subtle curved navy-blue ribbon swoosh in top-right matching reference --}}
    <svg class="pointer-events-none select-none absolute -top-10 -right-10 w-[440px] h-[260px] opacity-40" viewBox="0 0 440 260" fill="none" aria-hidden="true">
        <defs>
            <linearGradient id="darkRibbon" x1="0%" y1="100%" x2="100%" y2="0%">
                <stop offset="0%" stop-color="#1e3a8a" stop-opacity="0" />
                <stop offset="55%" stop-color="#2563eb" stop-opacity="0.38" />
                <stop offset="100%" stop-color="#60a5fa" stop-opacity="0.16" />
            </linearGradient>
        </defs>
        <path d="M40 250 C140 165, 250 185, 430 15" stroke="url(#darkRibbon)" stroke-width="58" stroke-linecap="round" />
    </svg>

    <div class="relative z-10 p-5 sm:p-8 lg:p-10 max-w-6xl mx-auto">

        {{-- ============================================================ --}}
        {{-- PAGE HEADER                                                  --}}
        {{-- ============================================================ --}}
        <div class="flex items-center gap-4 mb-7">
            <div class="w-11 h-11 rounded-xl bg-[#13223d] border border-[#2b3f66] flex items-center justify-center text-[#8fa7cf] shadow-sm shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                </svg>
            </div>
            <div>
                <h1 class="text-2xl sm:text-[26px] font-bold tracking-tight text-white leading-tight">
                    {{ __('Profil Saya') }}
                </h1>
                <p class="text-xs sm:text-sm text-slate-400 mt-0.5">
                    {{ __('Paparan maklumat peribadi dan perkhidmatan anda.') }}
                </p>
            </div>
        </div>

        {{-- ============================================================ --}}
        {{-- UPPER TWO-COLUMN SECTION                                     --}}
        {{-- ============================================================ --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">

            {{-- LEFT PROFILE SUMMARY CARD --}}
            <div class="lg:col-span-4 rounded-2xl bg-[#0e1b33]/90 backdrop-blur-md border border-[#2b3f66]/80 shadow-[0_14px_35px_-12px_rgba(0,0,0,0.55)] p-6 sm:p-7 flex flex-col justify-between">
                <div class="flex flex-col items-center text-center">
                    {{-- Circular Avatar (Read-Only) --}}
                    <div class="relative w-36 h-36 sm:w-40 sm:h-40">
                        <div class="w-full h-full rounded-full overflow-hidden bg-gradient-to-br from-[#1d3156] to-[#0e1b33] border-[3px] border-[#647aa0]/80 shadow-[0_0_24px_rgba(59,130,246,0.16)] flex items-center justify-center">
                            @if ($user->profile_photo_url)
                                <img src="{{ $user->profile_photo_url }}"
                                     alt="{{ $user->name }}"
                                     class="w-full h-full object-cover" />
                            @else
                                <span class="text-4xl font-extrabold tracking-tight text-white">
                                    {{ $user->initials() ?: 'ST' }}
                                </span>
                            @endif
                        </div>
                    </div>

                    {{-- Full Name --}}
                    <h2 class="mt-5 text-[18px] sm:text-[19px] font-bold text-white leading-snug">
                        {{ $user->name }}
                    </h2>

                    {{-- Green Designation Pill --}}
                    <div class="mt-2.5">
                        <span class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full text-xs font-semibold bg-[#10382e] text-[#4ade80] border border-[#1d5e49]">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                            </svg>
                            <span>{{ $user->designation ?: 'Staf MDBB' }}</span>
                        </span>
                    </div>
                </div>

                {{-- Divider --}}
                <div class="my-6 border-t border-[#223454]"></div>

                {{-- Organization, Staff ID, Email --}}
                <div class="space-y-3.5 text-[13px] text-slate-300">
                    <div class="flex items-center gap-3">
                        <svg class="w-[18px] h-[18px] text-[#7f97bf] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.65">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
                        </svg>
                        <span class="font-medium text-slate-200 leading-snug">
                            {{ $user->unit?->name ?? ($user->department ?: 'Tiada Unit') }}
                        </span>
                    </div>

                    <div class="flex items-center gap-3">
                        <svg class="w-[18px] h-[18px] text-[#7f97bf] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.65">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 9h3.75M15 12h3.75M15 15h3.75M4.5 19.5h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Zm6-10.125a1.875 1.875 0 1 1-3.75 0 1.875 1.875 0 0 1 3.75 0Zm1.294 6.336a6.721 6.721 0 0 1-3.17.789 6.721 6.721 0 0 1-3.168-.789 3.376 3.376 0 0 1 6.338 0Z" />
                        </svg>
                        <span class="font-medium text-slate-200">
                            No. Staf: {{ $user->staff_id ?: '-' }}
                        </span>
                    </div>

                    <div class="flex items-center gap-3">
                        <svg class="w-[18px] h-[18px] text-[#7f97bf] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.65">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
                        </svg>
                        <span class="font-medium text-slate-200 truncate" title="{{ $user->email }}">
                            {{ $user->email }}
                        </span>
                    </div>
                </div>
            </div>

            {{-- RIGHT PERSONAL DETAILS CARD (READ-ONLY) --}}
            <div class="lg:col-span-8 rounded-2xl bg-[#0e1b33]/90 backdrop-blur-md border border-[#2b3f66]/80 shadow-[0_14px_35px_-12px_rgba(0,0,0,0.55)] p-6 sm:p-7 flex flex-col justify-between">
                <div>
                    {{-- Card Header --}}
                    <div class="flex items-center gap-3 pb-5 border-b border-[#223454]">
                        <div class="w-9 h-9 rounded-lg bg-[#14233e] border border-[#2b3f66] flex items-center justify-center text-[#7f97bf] shrink-0">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 9h3.75M15 12h3.75M15 15h3.75M4.5 19.5h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Zm6-10.125a1.875 1.875 0 1 1-3.75 0 1.875 1.875 0 0 1 3.75 0Zm1.294 6.336a6.721 6.721 0 0 1-3.17.789 6.721 6.721 0 0 1-3.168-.789 3.376 3.376 0 0 1 6.338 0Z" />
                            </svg>
                        </div>
                        <h2 class="text-lg font-bold text-white tracking-tight">
                            {{ __('Maklumat Peribadi') }}
                        </h2>
                    </div>

                    {{-- Read-only 6-Field Display Grid --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-5 mt-6">
                        <div>
                            <p class="text-[12.5px] font-semibold text-slate-300 mb-2">{{ __('Nama Penuh') }}</p>
                            <div class="w-full rounded-xl bg-[#16243f]/90 border border-[#263a5f] px-4 py-3 flex items-center gap-3 text-sm text-slate-100">
                                <svg class="w-[18px] h-[18px] text-[#7f97bf] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.65">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                                </svg>
                                <span class="truncate">{{ $user->name }}</span>
                            </div>
                        </div>

                        <div>
                            <p class="text-[12.5px] font-semibold text-slate-300 mb-2">{{ __('Alamat E-mel Rasmi') }}</p>
                            <div class="w-full rounded-xl bg-[#16243f]/90 border border-[#263a5f] px-4 py-3 flex items-center gap-3 text-sm text-slate-100">
                                <svg class="w-[18px] h-[18px] text-[#7f97bf] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.65">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
                                </svg>
                                <span class="truncate">{{ $user->email }}</span>
                            </div>
                        </div>

                        <div>
                            <p class="text-[12.5px] font-semibold text-slate-300 mb-2">{{ __('No. Staf / ID Pekerja') }}</p>
                            <div class="w-full rounded-xl bg-[#16243f]/90 border border-[#263a5f] px-4 py-3 flex items-center gap-3 text-sm text-slate-100">
                                <svg class="w-[18px] h-[18px] text-[#7f97bf] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.65">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 9h3.75M15 12h3.75M15 15h3.75M4.5 19.5h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Zm6-10.125a1.875 1.875 0 1 1-3.75 0 1.875 1.875 0 0 1 3.75 0Zm1.294 6.336a6.721 6.721 0 0 1-3.17.789 6.721 6.721 0 0 1-3.168-.789 3.376 3.376 0 0 1 6.338 0Z" />
                                </svg>
                                <span>{{ $user->staff_id ?: '-' }}</span>
                            </div>
                        </div>

                        <div>
                            <p class="text-[12.5px] font-semibold text-slate-300 mb-2">{{ __('No. Telefon') }}</p>
                            <div class="w-full rounded-xl bg-[#16243f]/90 border border-[#263a5f] px-4 py-3 flex items-center gap-3 text-sm text-slate-100">
                                <svg class="w-[18px] h-[18px] text-[#7f97bf] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.65">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z" />
                                </svg>
                                <span>{{ $user->phone ?: '-' }}</span>
                            </div>
                        </div>

                        <div>
                            <p class="text-[12.5px] font-semibold text-slate-300 mb-2">{{ __('Unit / Jabatan') }}</p>
                            <div class="w-full rounded-xl bg-[#16243f]/90 border border-[#263a5f] px-4 py-3 flex items-center gap-3 text-sm text-slate-100">
                                <svg class="w-[18px] h-[18px] text-[#7f97bf] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.65">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
                                </svg>
                                <span class="truncate">{{ $user->unit?->name ?? ($user->department ?: __('Tiada Unit')) }}</span>
                            </div>
                        </div>

                        <div>
                            <p class="text-[12.5px] font-semibold text-slate-300 mb-2">{{ __('Jawatan & Gred') }}</p>
                            <div class="w-full rounded-xl bg-[#16243f]/90 border border-[#263a5f] px-4 py-3 flex items-center gap-3 text-sm text-slate-100">
                                <svg class="w-[18px] h-[18px] text-[#7f97bf] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.65">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 14.15v4.25c0 1.094-.787 2.036-1.872 2.18-2.087.277-4.216.42-6.378.42s-4.291-.143-6.378-.42c-1.085-.144-1.872-1.086-1.872-2.18v-4.25m16.5 0a2.18 2.18 0 0 0 .75-1.661V8.706c0-1.081-.768-2.015-1.837-2.175a48.114 48.114 0 0 0-3.413-.387m4.5 8.006c-.194.165-.42.295-.673.38A23.978 23.978 0 0 1 12 15.75c-2.648 0-5.195-.429-7.577-1.22a2.016 2.016 0 0 1-.673-.38m0 0A2.18 2.18 0 0 1 3 12.489V8.706c0-1.081.768-2.015 1.837-2.175a48.111 48.111 0 0 1 3.413-.387m7.5 0V5.25A2.25 2.25 0 0 0 13.5 3h-3a2.25 2.25 0 0 0-2.25 2.25v.894m7.5 0a48.667 48.667 0 0 0-7.5 0M12 12.75h.008v.008H12v-.008Z" />
                                </svg>
                                <span class="truncate">{{ $user->designation ?: '-' }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ============================================================ --}}
        {{-- BOTTOM CARD: MEDIA SOSIAL                                    --}}
        {{-- ============================================================ --}}
        <div class="mt-5 rounded-2xl bg-[#0e1b33]/90 backdrop-blur-md border border-[#2b3f66]/80 shadow-[0_14px_35px_-12px_rgba(0,0,0,0.55)] px-6 py-5 flex flex-col md:flex-row items-start md:items-center justify-between gap-5">
            <div class="flex items-center gap-4">
                <div class="w-11 h-11 rounded-xl bg-[#14233e] border border-[#2b3f66] flex items-center justify-center text-[#7f97bf] shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7.217 10.907a2.25 2.25 0 1 0 0 2.186m0-2.186c.18.324.283.696.283 1.093s-.103.77-.283 1.093m0-2.186 9.566-5.314m-9.566 7.5 9.566 5.314m0 0a2.25 2.25 0 1 0 3.935 2.186 2.25 2.25 0 0 0-3.935-2.186Zm0-12.814a2.25 2.25 0 1 0 3.933-2.185 2.25 2.25 0 0 0-3.933 2.185Z" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-[17px] font-bold text-white leading-tight">
                        {{ __('Media Sosial') }}
                    </h3>
                    <p class="text-xs sm:text-[13px] text-slate-400 mt-0.5">
                        {{ __('Pautan rasmi berkaitan MDBB.') }}
                    </p>
                </div>
            </div>

            <div class="hidden md:block w-px h-10 bg-[#223454]"></div>

            <div class="flex items-center gap-4 sm:gap-5">
                {{-- Website Rasmi MDBB --}}
                <a href="https://pbt.kedah.gov.my/index.php/majlis-daerah-bandar-baharu/"
                   target="_blank"
                   rel="noopener noreferrer"
                   title="Portal Rasmi MDBB"
                   aria-label="Portal Rasmi MDBB"
                   class="w-11 h-11 rounded-full border border-[#2f456e] bg-[#14233e]/80 hover:border-[#5b82c4] hover:bg-[#1b2f52] hover:scale-105 flex items-center justify-center text-white transition-all duration-150 cursor-pointer">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9.004 9.004 0 0 0 8.716-6.747M12 21a9.004 9.004 0 0 1-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 0 1 7.843 4.582M12 3a8.997 8.997 0 0 0-7.843 4.582m15.686 0A11.953 11.953 0 0 1 12 10.5c-2.998 0-5.74-1.1-7.843-2.918m15.686 0A8.959 8.959 0 0 1 21 12c0 .778-.099 1.533-.284 2.253m0 0A17.919 17.919 0 0 1 12 16.5c-3.162 0-6.133-.815-8.716-2.247m0 0A9.015 9.015 0 0 1 3 12c0-1.605.42-3.113 1.157-4.418" />
                    </svg>
                </a>

                {{-- Facebook Rasmi MDBB --}}
                <a href="https://www.facebook.com/MD.BandarBaharu/"
                   target="_blank"
                   rel="noopener noreferrer"
                   title="Facebook Rasmi MDBB"
                   aria-label="Facebook Rasmi MDBB"
                   class="w-11 h-11 rounded-full border border-[#2f456e] bg-[#14233e]/80 hover:border-[#5b82c4] hover:bg-[#1b2f52] hover:scale-105 flex items-center justify-center transition-all duration-150 cursor-pointer">
                    <span class="w-6 h-6 rounded-full bg-[#1877F2] flex items-center justify-center text-white">
                        <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 24 24">
                            <path d="M13.5 22v-8h2.7l.4-3h-3.1V9.1c0-.9.3-1.5 1.5-1.5h1.7V4.9c-.3 0-1.3-.1-2.4-.1-2.4 0-4 1.4-4 4.1V11H7.5v3h2.8v8h3.2z" />
                        </svg>
                    </span>
                </a>

                {{-- Instagram Rasmi MDBB --}}
                <a href="https://www.instagram.com/majlisdaerahbandarbaharu/?hl=en"
                   target="_blank"
                   rel="noopener noreferrer"
                   title="Instagram Rasmi MDBB"
                   aria-label="Instagram Rasmi MDBB"
                   class="w-11 h-11 rounded-full border border-[#2f456e] bg-[#14233e]/80 hover:border-[#5b82c4] hover:bg-[#1b2f52] hover:scale-105 flex items-center justify-center transition-all duration-150 cursor-pointer">
                    <span class="w-6 h-6 rounded-md flex items-center justify-center text-white"
                          style="background: linear-gradient(45deg, #f09433 0%, #e6683c 25%, #dc2743 50%, #cc2366 75%, #bc1888 100%);">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="3" width="18" height="18" rx="5" />
                            <circle cx="12" cy="12" r="4" />
                            <circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none" />
                        </svg>
                    </span>
                </a>

                {{-- X (Twitter) Rasmi MDBB --}}
                <a href="https://x.com/mdbandarbaharu"
                   target="_blank"
                   rel="noopener noreferrer"
                   title="X Rasmi MDBB"
                   aria-label="X Rasmi MDBB"
                   class="w-11 h-11 rounded-full border border-[#2f456e] bg-[#14233e]/80 hover:border-[#5b82c4] hover:bg-[#1b2f52] hover:scale-105 flex items-center justify-center text-white transition-all duration-150 cursor-pointer">
                    <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24">
                        <path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z" />
                    </svg>
                </a>
            </div>
        </div>

    </div>
</div>
