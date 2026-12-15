<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="{{ auth()->user()?->dark_mode ? 'dark' : 'light' }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 antialiased font-sans">
        <flux:sidebar sticky stashable class="border-r border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
            <flux:sidebar.toggle class="lg:hidden" icon="x-mark" />

            <!-- MDBB Crest Branding matching Image 1 & Image 2 -->
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 py-3 px-2 border-b border-slate-100 dark:border-slate-800" wire:navigate>
                <x-mdbb-logo />
            </a>

            @if(auth()->user())
                @php
                    $pendingCount = \App\Models\LeaveRequest::where('status', 'pending')->count();
                    $unreadCount = auth()->user()->unreadNotifications->count();
                @endphp

                <!-- Quick Action Button in Sidebar matching Image 1 & Image 2 -->
                <div class="px-2 my-2.5">
                    @if(auth()->user()->isAdmin())
                        <a
                            href="{{ route('admin.leaves-mcs') }}"
                            wire:navigate
                            class="w-full flex items-center justify-between gap-2 py-2 px-3.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-sm hover:shadow transition-all duration-150 hover:scale-[1.02] active:scale-[0.98]"
                            title="Semak Permohonan Cuti Staf"
                        >
                            <span class="flex items-center gap-2">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                </svg>
                                <span>Semakan Cuti</span>
                            </span>
                            @if($pendingCount > 0)
                                <span class="px-1.5 py-0.5 rounded-full bg-amber-400 text-amber-950 text-[10px] font-black">
                                    {{ $pendingCount }}
                                </span>
                            @endif
                        </a>
                    @else
                        <a
                            href="{{ route('staff.leaves', ['activeTab' => 'apply']) }}"
                            wire:navigate
                            class="w-full flex items-center justify-center gap-2 py-2 px-3.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-sm hover:shadow transition-all duration-150 hover:scale-[1.02] active:scale-[0.98]"
                            title="Buka Borang Permohonan Cuti"
                        >
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                            </svg>
                            <span>+ Mohon Cuti</span>
                        </a>
                    @endif
                </div>
            @endif

            <flux:navlist variant="outline" class="mt-1">
                @if(auth()->user() && auth()->user()->isAdmin())
                    <!-- Admin / Pegawai Pelulus Menu -->
                    <flux:navlist.group heading="PANEL ADMIN / PELULUS" class="grid gap-1">
                        <flux:navlist.item icon="home" :href="route('admin.dashboard')" :current="request()->routeIs('admin.dashboard')" wire:navigate>
                            Dashboard
                        </flux:navlist.item>
                        <flux:navlist.item icon="clipboard-document-check" :href="route('admin.leaves-mcs')" :current="request()->routeIs('admin.leaves-mcs')" wire:navigate class="relative">
                            <span>Permohonan Cuti</span>
                            @if(isset($pendingCount) && $pendingCount > 0)
                                <flux:badge size="sm" color="amber" class="ml-auto font-bold">{{ $pendingCount }}</flux:badge>
                            @endif
                        </flux:navlist.item>
                        <flux:navlist.item icon="users" :href="route('admin.staff')" :current="request()->routeIs('admin.staff')" wire:navigate>
                            Urus Staf
                        </flux:navlist.item>
                        <flux:navlist.item icon="chart-bar" :href="route('admin.leave-balances')" :current="request()->routeIs('admin.leave-balances')" wire:navigate>
                            Baki Cuti Staf
                        </flux:navlist.item>
                        <flux:navlist.item icon="tag" :href="route('admin.leave-types')" :current="request()->routeIs('admin.leave-types')" wire:navigate>
                            Jenis Cuti
                        </flux:navlist.item>
                        <flux:navlist.item icon="document-chart-bar" :href="route('admin.reports')" :current="request()->routeIs('admin.reports')" wire:navigate>
                            Laporan
                        </flux:navlist.item>
                        <flux:navlist.item icon="chat-bubble-bottom-center-text" :href="route('ai.assistant')" :current="request()->routeIs('ai.assistant')" wire:navigate>
                            Pembantu Pintar MDBB
                        </flux:navlist.item>
                        <flux:navlist.item icon="bell" :href="route('notifications.index')" :current="request()->routeIs('notifications.index')" wire:navigate class="relative">
                            <span>Notifikasi</span>
                            @if(isset($unreadCount) && $unreadCount > 0)
                                <flux:badge size="sm" color="rose" class="ml-auto font-bold">{{ $unreadCount }}</flux:badge>
                            @endif
                        </flux:navlist.item>
                        <flux:navlist.item icon="user" :href="route('settings.profile')" :current="request()->routeIs('settings.*')" wire:navigate>
                            Profil
                        </flux:navlist.item>
                    </flux:navlist.group>

                    <flux:navlist.group heading="LAIN-LAIN MODUL" class="grid gap-1 mt-4">
                        <flux:navlist.item icon="building-office" :href="route('admin.units')" :current="request()->routeIs('admin.units')" wire:navigate>Unit / Jabatan</flux:navlist.item>
                        <flux:navlist.item icon="exclamation-triangle" :href="route('admin.complaints')" :current="request()->routeIs('admin.complaints')" wire:navigate>Aduan</flux:navlist.item>
                        <flux:navlist.item icon="squares-2x2" :href="route('admin.facilities')" :current="request()->routeIs('admin.facilities')" wire:navigate>Fasiliti</flux:navlist.item>
                        <flux:navlist.item icon="megaphone" :href="route('admin.announcements')" :current="request()->routeIs('admin.announcements')" wire:navigate>Pengumuman</flux:navlist.item>
                    </flux:navlist.group>
                @else
                    <!-- Staff Portal Menu -->
                    <flux:navlist.group heading="SISTEM CUTI STAF" class="grid gap-1">
                        <flux:navlist.item icon="home" :href="route('staff.dashboard')" :current="request()->routeIs('staff.dashboard')" wire:navigate>
                            Dashboard
                        </flux:navlist.item>
                        <flux:navlist.item icon="calendar-days" :href="route('staff.leaves', ['activeTab' => 'apply'])" :current="request()->routeIs('staff.leaves') && request('activeTab') === 'apply'" wire:navigate>
                            Mohon Cuti
                        </flux:navlist.item>
                        <flux:navlist.item icon="clock" :href="route('staff.leaves', ['activeTab' => 'history'])" :current="request()->routeIs('staff.leaves') && (request('activeTab') === 'history' || !request('activeTab'))" wire:navigate>
                            Sejarah Cuti
                        </flux:navlist.item>
                        <flux:navlist.item icon="calculator" :href="route('staff.leaves', ['activeTab' => 'balance'])" :current="request()->routeIs('staff.leaves') && request('activeTab') === 'balance'" wire:navigate>
                            Baki Cuti
                        </flux:navlist.item>
                        <flux:navlist.item icon="chat-bubble-bottom-center-text" :href="route('ai.assistant')" :current="request()->routeIs('ai.assistant')" wire:navigate>
                            Pembantu Pintar MDBB
                        </flux:navlist.item>
                        <flux:navlist.item icon="bell" :href="route('notifications.index')" :current="request()->routeIs('notifications.index')" wire:navigate class="relative">
                            <span>Notifikasi</span>
                            @if(isset($unreadCount) && $unreadCount > 0)
                                <flux:badge size="sm" color="rose" class="ml-auto font-bold">{{ $unreadCount }}</flux:badge>
                            @endif
                        </flux:navlist.item>
                        <flux:navlist.item icon="user" :href="route('settings.profile')" :current="request()->routeIs('settings.*')" wire:navigate>
                            Profil Saya
                        </flux:navlist.item>
                    </flux:navlist.group>
                @endif
            </flux:navlist>

            <flux:spacer />

            <!-- User Menu & Logout -->
            @if(auth()->user())
                <div class="border-t border-slate-100 dark:border-slate-800 pt-3">
                    <flux:dropdown position="bottom" align="start">
                        <flux:profile
                            :name="auth()->user()->name"
                            :avatar="auth()->user()->profile_photo_url"
                            :initials="auth()->user()->initials()"
                            icon-trailing="chevrons-up-down"
                        />

                        <flux:menu class="w-[240px]">
                            <flux:menu.radio.group>
                                <div class="p-1 text-sm font-normal">
                                    <div class="flex items-center gap-2 px-1 py-1.5 text-left text-sm">
                                        <div class="grid flex-1 text-left text-sm leading-tight">
                                            <span class="truncate font-bold text-slate-900 dark:text-white">{{ auth()->user()->name }}</span>
                                            <span class="truncate text-xs text-slate-500">{{ auth()->user()->email }}</span>
                                            <span class="inline-block mt-0.5 px-1.5 py-0.5 text-[10px] font-bold rounded bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-300">
                                                {{ auth()->user()->isAdmin() ? 'PEGAWAI PELULUS / ADMIN' : 'STAF MDBB' }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </flux:menu.radio.group>

                            <flux:menu.separator />

                            <flux:menu.radio.group>
                                <flux:menu.item :href="route('settings.profile')" icon="user" wire:navigate>Profil Pengguna</flux:menu.item>
                                <flux:menu.item :href="route('settings.password')" icon="key" wire:navigate>Tukar Kata Laluan</flux:menu.item>
                                <flux:menu.item :href="route('notifications.index')" icon="bell" wire:navigate>
                                    Notifikasi @if(isset($unreadCount) && $unreadCount > 0) ({{ $unreadCount }}) @endif
                                </flux:menu.item>
                            </flux:menu.radio.group>

                            <flux:menu.separator />

                            <form method="POST" action="{{ route('logout') }}" class="w-full">
                                @csrf
                                <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full text-rose-600">
                                    {{ __('Log Keluar') }}
                                </flux:menu.item>
                            </form>
                        </flux:menu>
                    </flux:dropdown>
                </div>
            @endif
        </flux:sidebar>

        <!-- Mobile Header -->
        <flux:header class="lg:hidden bg-white dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 px-3">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <a href="{{ route('dashboard') }}" class="flex items-center gap-2 hover:opacity-85 transition" wire:navigate>
                <x-mdbb-logo iconOnly="true" />
                <span class="font-bold text-xs text-slate-800 dark:text-white">MDBB Cuti Staf</span>
            </a>

            <flux:spacer />

            @if(auth()->user())
                <!-- Mobile Notification Bell -->
                <a
                    href="{{ route('notifications.index') }}"
                    wire:navigate
                    class="relative p-2 text-slate-600 dark:text-slate-300 hover:text-blue-600 transition rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800"
                    title="Pusat Notifikasi"
                >
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                    </svg>
                    @if(isset($unreadCount) && $unreadCount > 0)
                        <span class="absolute top-1 right-1 w-2.5 h-2.5 rounded-full bg-rose-600 ring-2 ring-white"></span>
                    @endif
                </a>

                <flux:dropdown position="top" align="end">
                    <flux:profile
                        :avatar="auth()->user()->profile_photo_url"
                        :initials="auth()->user()->initials()"
                        icon-trailing="chevron-down"
                    />

                    <flux:menu>
                        <div class="p-2 border-b border-slate-100 dark:border-slate-800 text-xs">
                            <div class="font-bold text-slate-900 dark:text-white">{{ auth()->user()->name }}</div>
                            <div class="text-slate-400 truncate">{{ auth()->user()->email }}</div>
                        </div>
                        <flux:menu.item :href="route('settings.profile')" icon="user" wire:navigate>Profil Saya</flux:menu.item>
                        <flux:menu.item :href="route('settings.password')" icon="key" wire:navigate>Tukar Kata Laluan</flux:menu.item>
                        <flux:menu.item :href="route('notifications.index')" icon="bell" wire:navigate>Notifikasi</flux:menu.item>
                        <flux:menu.separator />
                        <form method="POST" action="{{ route('logout') }}" class="w-full">
                            @csrf
                            <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full text-rose-600">
                                Log Keluar
                            </flux:menu.item>
                        </form>
                    </flux:menu>
                </flux:dropdown>
            @endif
        </flux:header>

        {{ $slot }}

        @fluxScripts
    </body>
</html>
