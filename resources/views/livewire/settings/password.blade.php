<?php

use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Layout('components.layouts.staff-dashboard')] #[Title('Pengurusan Akaun')] class extends Component {
    public bool $notifications_enabled = true;

    public bool $dark_mode = false;

    public string $locale = 'ms';

    public string $statusMessage = '';

    /**
     * Load the authenticated user's persisted preferences.
     */
    public function mount(): void
    {
        $user = Auth::user();
        $this->notifications_enabled = (bool) ($user->notifications_enabled ?? true);
        $this->dark_mode = (bool) ($user->dark_mode ?? false);
        $this->locale = in_array($user->locale, ['ms', 'en'], true) ? $user->locale : 'ms';
    }

    /**
     * Toggle and persist the user's system notification preference.
     */
    public function toggleNotifications(): void
    {
        $user = Auth::user();
        $this->notifications_enabled = ! $this->notifications_enabled;

        $user->forceFill([
            'notifications_enabled' => $this->notifications_enabled,
        ])->save();

        $this->statusMessage = $this->notifications_enabled
            ? __('Notifikasi sistem telah diaktifkan.')
            : __('Notifikasi sistem telah dimatikan.');
    }

    /**
     * Toggle and persist the user's dark mode preference immediately.
     */
    public function toggleDarkMode(): void
    {
        $user = Auth::user();
        $this->dark_mode = ! $this->dark_mode;

        $user->forceFill([
            'dark_mode' => $this->dark_mode,
        ])->save();

        $this->dispatch('theme-changed', dark: $this->dark_mode);
        $this->statusMessage = $this->dark_mode
            ? __('Mod gelap telah diaktifkan.')
            : __('Mod cerah telah diaktifkan.');
    }

    /**
     * Persist language preference changes immediately across the system.
     */
    public function updatedLocale(string $value): void
    {
        if (! in_array($value, ['ms', 'en'], true)) {
            $value = 'ms';
        }

        $user = Auth::user();
        $this->locale = $value;

        $user->forceFill([
            'locale' => $value,
        ])->save();

        session(['locale' => $value]);
        App::setLocale($value);

        $this->redirect(route('settings.password'), navigate: false);
    }
}; ?>

<div class="relative min-h-screen w-full overflow-x-hidden bg-gradient-to-br from-[#f4f8ff] via-[#f8fafc] to-[#eef5ff] dark:from-[#071021] dark:via-[#0b172c] dark:to-[#0d1f3c] text-slate-900 dark:text-slate-100 transition-colors duration-200">
    {{-- Top-right soft decorative gradient accent --}}
    <svg class="pointer-events-none select-none absolute -top-10 right-0 w-[520px] h-[240px] opacity-80 dark:opacity-35" viewBox="0 0 520 240" fill="none" aria-hidden="true">
        <defs>
            <linearGradient id="acctBgWave" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stop-color="#dbeafe" stop-opacity="0.7" />
                <stop offset="60%" stop-color="#93c5fd" stop-opacity="0.45" />
                <stop offset="100%" stop-color="#3b82f6" stop-opacity="0.32" />
            </linearGradient>
        </defs>
        <path d="M80 -20 C190 70, 320 40, 535 160 L535 -20 Z" fill="url(#acctBgWave)" />
    </svg>

    <div class="relative z-10 w-full px-5 sm:px-8 lg:px-10 py-6 sm:py-8 space-y-6">
        {{-- Page Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-[#1e40af] to-[#2563eb] text-white shadow-md shadow-blue-600/20 flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 0 1 0 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 0 1 0-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28Z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                    </svg>
                </div>
                <div>
                    <h1 class="text-2xl sm:text-[26px] font-bold tracking-tight text-slate-900 dark:text-white leading-tight">
                        {{ __('Pengurusan Akaun') }}
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-400 mt-0.5">
                        {{ __('Urus maklumat profil, kata laluan dan tetapan sistem anda.') }}
                    </p>
                </div>
            </div>
        </div>

        @if ($statusMessage)
            <div class="rounded-xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-700/70 px-4 py-3 flex items-center justify-between gap-3 text-sm font-medium text-emerald-800 dark:text-emerald-200">
                <span>{{ $statusMessage }}</span>
                <button type="button" wire:click="$set('statusMessage', '')" class="text-xs font-semibold hover:underline cursor-pointer">
                    {{ __('Tutup') }}
                </button>
            </div>
        @endif

        {{-- Full-Width Main Settings Container --}}
        <div class="w-full rounded-3xl bg-white/95 dark:bg-[#0e1b33]/95 backdrop-blur-md border border-slate-200/80 dark:border-[#2b3f66] shadow-[0_14px_40px_-16px_rgba(15,23,42,0.14)] dark:shadow-[0_18px_45px_-16px_rgba(0,0,0,0.65)] p-4 sm:p-6 space-y-4">
            {{-- 1. Kemaskini Maklumat Profil --}}
            <a
                href="{{ route('settings.account.profile') }}"
                wire:navigate
                class="group w-full flex items-center justify-between gap-4 rounded-2xl bg-gradient-to-r from-[#f8fbff] to-white dark:from-[#13233f] dark:to-[#101e36] border border-slate-200/90 dark:border-[#2a3f66] hover:border-blue-300 dark:hover:border-blue-500/70 hover:shadow-sm px-5 py-4.5 transition-all"
            >
                <div class="flex items-center gap-4 min-w-0">
                    <div class="w-12 h-12 rounded-2xl bg-[#e8f0fe] dark:bg-[#19325c] border border-blue-100 dark:border-blue-500/30 flex items-center justify-center text-[#2563eb] dark:text-blue-300 shrink-0">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487 18.549 2.8a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <h2 class="text-base font-bold text-slate-900 dark:text-white group-hover:text-blue-700 dark:group-hover:text-blue-300 transition-colors">
                            {{ __('Kemaskini Maklumat Profil') }}
                        </h2>
                        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                            {{ __('Urus dan kemaskini maklumat peribadi serta maklumat perkhidmatan anda.') }}
                        </p>
                    </div>
                </div>
                <div class="w-9 h-9 rounded-full bg-slate-100 dark:bg-[#192b4c] group-hover:bg-blue-50 dark:group-hover:bg-blue-900/40 flex items-center justify-center text-slate-500 dark:text-slate-300 group-hover:text-blue-600 dark:group-hover:text-blue-300 transition shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                    </svg>
                </div>
            </a>

            {{-- 2. Tukar Kata Laluan --}}
            <a
                href="{{ route('settings.account.password') }}"
                wire:navigate
                class="group w-full flex items-center justify-between gap-4 rounded-2xl bg-gradient-to-r from-[#f8fbff] to-white dark:from-[#13233f] dark:to-[#101e36] border border-slate-200/90 dark:border-[#2a3f66] hover:border-blue-300 dark:hover:border-blue-500/70 hover:shadow-sm px-5 py-4.5 transition-all"
            >
                <div class="flex items-center gap-4 min-w-0">
                    <div class="w-12 h-12 rounded-2xl bg-[#e8f0fe] dark:bg-[#19325c] border border-blue-100 dark:border-blue-500/30 flex items-center justify-center text-[#2563eb] dark:text-blue-300 shrink-0">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <h2 class="text-base font-bold text-slate-900 dark:text-white group-hover:text-blue-700 dark:group-hover:text-blue-300 transition-colors">
                            {{ __('Tukar Kata Laluan') }}
                        </h2>
                        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                            {{ __('Kemaskini kata laluan akaun anda untuk keselamatan yang lebih baik.') }}
                        </p>
                    </div>
                </div>
                <div class="w-9 h-9 rounded-full bg-slate-100 dark:bg-[#192b4c] group-hover:bg-blue-50 dark:group-hover:bg-blue-900/40 flex items-center justify-center text-slate-500 dark:text-slate-300 group-hover:text-blue-600 dark:group-hover:text-blue-300 transition shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                    </svg>
                </div>
            </a>

            {{-- 3. Notifikasi --}}
            <div class="w-full flex items-center justify-between gap-4 rounded-2xl bg-gradient-to-r from-[#f8fbff] to-white dark:from-[#13233f] dark:to-[#101e36] border border-slate-200/90 dark:border-[#2a3f66] px-5 py-4.5 transition-all">
                <div class="flex items-center gap-4 min-w-0">
                    <div class="w-12 h-12 rounded-2xl bg-[#e8f0fe] dark:bg-[#19325c] border border-blue-100 dark:border-blue-500/30 flex items-center justify-center text-[#2563eb] dark:text-blue-300 shrink-0">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <h2 class="text-base font-bold text-slate-900 dark:text-white">
                            {{ __('Notifikasi') }}
                        </h2>
                        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                            {{ __('Terima pemberitahuan berkaitan permohonan, kelulusan dan makluman sistem.') }}
                        </p>
                    </div>
                </div>
                <div class="flex items-center gap-3 shrink-0">
                    <span class="hidden sm:inline-block text-xs font-semibold {{ $notifications_enabled ? 'text-blue-700 dark:text-blue-300' : 'text-slate-400' }}">
                        {{ $notifications_enabled ? __('Aktif') : __('Dimatikan') }}
                    </span>
                    <button
                        type="button"
                        wire:click="toggleNotifications"
                        role="switch"
                        aria-checked="{{ $notifications_enabled ? 'true' : 'false' }}"
                        aria-label="{{ __('Notifikasi') }}"
                        class="relative inline-flex h-8 w-14 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none {{ $notifications_enabled ? 'bg-[#1d4ed8]' : 'bg-slate-300 dark:bg-slate-600' }}"
                    >
                        <span class="pointer-events-none inline-block h-7 w-7 transform rounded-full bg-white shadow-sm ring-0 transition duration-200 ease-in-out {{ $notifications_enabled ? 'translate-x-6' : 'translate-x-0' }}"></span>
                    </button>
                </div>
            </div>

            {{-- 4. Mod Gelap --}}
            <div class="w-full flex items-center justify-between gap-4 rounded-2xl bg-gradient-to-r from-[#f8fbff] to-white dark:from-[#13233f] dark:to-[#101e36] border border-slate-200/90 dark:border-[#2a3f66] px-5 py-4.5 transition-all">
                <div class="flex items-center gap-4 min-w-0">
                    <div class="w-12 h-12 rounded-2xl bg-[#e8f0fe] dark:bg-[#19325c] border border-blue-100 dark:border-blue-500/30 flex items-center justify-center text-[#2563eb] dark:text-blue-300 shrink-0">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.72 9.72 0 0 1 18 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 0 0 3 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 0 0 9.002-5.998Z" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <h2 class="text-base font-bold text-slate-900 dark:text-white">
                            {{ __('Mod Gelap') }}
                        </h2>
                        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                            {{ __('Tukar paparan sistem kepada mod gelap.') }}
                        </p>
                    </div>
                </div>
                <div class="flex items-center gap-3 shrink-0">
                    <span class="hidden sm:inline-block text-xs font-semibold {{ $dark_mode ? 'text-blue-300' : 'text-slate-400' }}">
                        {{ $dark_mode ? __('Aktif') : __('Dimatikan') }}
                    </span>
                    <button
                        type="button"
                        wire:click="toggleDarkMode"
                        role="switch"
                        aria-checked="{{ $dark_mode ? 'true' : 'false' }}"
                        aria-label="{{ __('Mod Gelap') }}"
                        class="relative inline-flex h-8 w-14 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none {{ $dark_mode ? 'bg-[#1d4ed8]' : 'bg-slate-300 dark:bg-slate-600' }}"
                    >
                        <span class="pointer-events-none inline-block h-7 w-7 transform rounded-full bg-white shadow-sm ring-0 transition duration-200 ease-in-out {{ $dark_mode ? 'translate-x-6' : 'translate-x-0' }}"></span>
                    </button>
                </div>
            </div>

            {{-- 5. Bahasa --}}
            <div class="w-full flex flex-col sm:flex-row sm:items-center justify-between gap-4 rounded-2xl bg-gradient-to-r from-[#f8fbff] to-white dark:from-[#13233f] dark:to-[#101e36] border border-slate-200/90 dark:border-[#2a3f66] px-5 py-4.5 transition-all">
                <div class="flex items-center gap-4 min-w-0">
                    <div class="w-12 h-12 rounded-2xl bg-[#e8f0fe] dark:bg-[#19325c] border border-blue-100 dark:border-blue-500/30 flex items-center justify-center text-[#2563eb] dark:text-blue-300 shrink-0">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m10.5 21 5.25-11.25L21 21m-9-3h7.5M3 5.621a48.474 48.474 0 0 1 6-.371m0 0c1.12 0 2.233.038 3.334.114M9 5.25V3m3.334 2.364C11.176 10.658 7.69 15.08 3 17.502m9.334-12.138c.896.061 1.785.147 2.666.257m-4.589 8.495a18.023 18.023 0 0 1-3.827-5.802" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <h2 class="text-base font-bold text-slate-900 dark:text-white">
                            {{ __('Bahasa') }}
                        </h2>
                        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                            {{ __('Pilih bahasa paparan sistem.') }}
                        </p>
                    </div>
                </div>
                <div class="shrink-0">
                    <select
                        wire:model.live="locale"
                        aria-label="{{ __('Bahasa') }}"
                        class="w-full sm:w-48 rounded-xl border border-slate-200 dark:border-[#324a74] bg-white dark:bg-[#0e1b33] px-4 py-2.5 text-sm font-semibold text-slate-800 dark:text-white shadow-2xs focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none cursor-pointer"
                    >
                        <option value="ms">Bahasa Melayu</option>
                        <option value="en">English</option>
                    </select>
                </div>
            </div>
        </div>
    </div>
</div>
