<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="{{ auth()->user()?->dark_mode ? 'dark' : 'light' }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 antialiased font-sans flex flex-col lg:flex-row transition-colors duration-200" x-data="{ mobileSidebarOpen: false }">
        <!-- Mobile Sidebar Backdrop -->
        <div
            x-show="mobileSidebarOpen"
            x-transition:enter="transition-opacity ease-linear duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity ease-linear duration-200"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 bg-slate-900/80 z-40 lg:hidden backdrop-blur-xs"
            @click="mobileSidebarOpen = false"
            style="display: none;"
        ></div>

        <!-- Shared Standardized Staff Sidebar -->
        <x-staff-sidebar />

        <!-- Main Content Area with Desktop Left Margin for Fixed Sidebar -->
        <div class="flex-1 lg:pl-64 flex flex-col min-h-screen bg-[#f8fafc] dark:bg-slate-950 transition-colors duration-200">
            @if (! request()->routeIs('staff.dashboard') && ! request()->routeIs('staff.leaves'))
                <div class="lg:hidden bg-[#162238] text-white px-4 py-3 flex items-center justify-between sticky top-0 z-30 border-b border-white/10">
                    <button
                        @click="mobileSidebarOpen = true"
                        type="button"
                        class="p-2 rounded-lg text-slate-300 hover:text-white hover:bg-white/10 transition cursor-pointer"
                        aria-label="{{ __('Buka Menu') }}"
                    >
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                        </svg>
                    </button>
                    <span class="font-bold text-sm tracking-tight text-white">{{ __('Sistem Pengurusan Cuti Staf') }}</span>
                    <div class="w-9"></div>
                </div>
            @endif

            {{ $slot }}
        </div>

        @fluxScripts
        <script>
            (function () {
                function applyEStaffTheme(isDark) {
                    var mode = isDark ? 'dark' : 'light';
                    document.documentElement.classList.toggle('dark', isDark);
                    document.documentElement.classList.toggle('light', !isDark);
                    try {
                        window.localStorage.setItem('flux.appearance', mode);
                    } catch (e) {}
                    if (window.Flux && typeof window.Flux.applyAppearance === 'function') {
                        window.Flux.applyAppearance(mode);
                    }
                }

                window.addEventListener('theme-changed', function (event) {
                    var isDark = !!(event && event.detail && event.detail.dark);
                    applyEStaffTheme(isDark);
                });

                document.addEventListener('livewire:navigated', function () {
                    try {
                        var stored = window.localStorage.getItem('flux.appearance');
                        if (stored === 'dark' || stored === 'light') {
                            document.documentElement.classList.toggle('dark', stored === 'dark');
                            document.documentElement.classList.toggle('light', stored !== 'dark');
                        }
                    } catch (e) {}
                });
            })();
        </script>
    </body>
</html>
