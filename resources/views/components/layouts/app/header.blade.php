<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white dark:bg-zinc-800">
        <flux:header container class="border-b border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <a href="{{ route('dashboard') }}" class="ml-2 mr-5 flex items-center space-x-2 lg:ml-0" wire:navigate>
                <x-app-logo class="size-8" href="#"></x-app-logo>
            </a>

            <flux:navbar class="-mb-px max-lg:hidden">
                <flux:navbar.item icon="layout-grid" href="{{ route('dashboard') }}" :current="request()->routeIs('dashboard')" wire:navigate>
                    Dashboard
                </flux:navbar.item>
            </flux:navbar>

            <flux:spacer />

            <flux:navbar class="mr-1.5 space-x-0.5 py-0!">
                @if(auth()->user())
                    @php
                        $unreadHeaderCount = auth()->user()->unreadNotifications->count();
                    @endphp
                    <flux:tooltip content="Pusat Notifikasi" position="bottom">
                        <flux:navbar.item
                            class="!h-10 [&>div>svg]:size-5 relative"
                            icon="bell"
                            :href="route('notifications.index')"
                            wire:navigate
                            label="Notifikasi"
                        />
                    </flux:tooltip>
                    @if(auth()->user()->isAdmin())
                        <flux:tooltip content="Semakan Cuti" position="bottom">
                            <flux:navbar.item
                                class="h-10 max-lg:hidden [&>div>svg]:size-5"
                                icon="clipboard-document-check"
                                :href="route('admin.leaves-mcs')"
                                wire:navigate
                                label="Semakan Cuti"
                            />
                        </flux:tooltip>
                        <flux:tooltip content="Laporan" position="bottom">
                            <flux:navbar.item
                                class="h-10 max-lg:hidden [&>div>svg]:size-5"
                                icon="document-chart-bar"
                                :href="route('admin.reports')"
                                wire:navigate
                                label="Laporan"
                            />
                        </flux:tooltip>
                    @else
                        <flux:tooltip content="Mohon Cuti" position="bottom">
                            <flux:navbar.item
                                class="h-10 max-lg:hidden [&>div>svg]:size-5"
                                icon="calendar-days"
                                :href="route('staff.leaves', ['activeTab' => 'apply'])"
                                wire:navigate
                                label="Mohon Cuti"
                            />
                        </flux:tooltip>
                        <flux:tooltip content="Baki Cuti" position="bottom">
                            <flux:navbar.item
                                class="h-10 max-lg:hidden [&>div>svg]:size-5"
                                icon="calculator"
                                :href="route('staff.leaves', ['activeTab' => 'balance'])"
                                wire:navigate
                                label="Baki Cuti"
                            />
                        </flux:tooltip>
                    @endif
                @endif
            </flux:navbar>

            <!-- Desktop User Menu -->
            <flux:dropdown position="top" align="end">
                <flux:profile
                    class="cursor-pointer"
                    :avatar="auth()->user()->profile_photo_url"
                    :initials="auth()->user()->initials()"
                />

                <flux:menu>
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-left text-sm">
                                <span class="relative flex h-8 w-8 shrink-0 overflow-hidden rounded-lg">
                                    @if (auth()->user()->profile_photo_url)
                                        <img src="{{ auth()->user()->profile_photo_url }}" alt="{{ auth()->user()->name }}" class="h-full w-full object-cover" />
                                    @else
                                        <span
                                            class="flex h-full w-full items-center justify-center rounded-lg bg-neutral-200 text-black dark:bg-neutral-700 dark:text-white"
                                        >
                                            {{ auth()->user()->initials() }}
                                        </span>
                                    @endif
                                </span>

                                <div class="grid flex-1 text-left text-sm leading-tight">
                                    <span class="truncate font-semibold">{{ auth()->user()->name }}</span>
                                    <span class="truncate text-xs">{{ auth()->user()->email }}</span>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item :href="route('settings.profile')" icon="user" wire:navigate>Profil Pengguna</flux:menu.item>
                        <flux:menu.item :href="route('settings.password')" icon="key" wire:navigate>Tukar Kata Laluan</flux:menu.item>
                        <flux:menu.item :href="route('notifications.index')" icon="bell" wire:navigate>Notifikasi</flux:menu.item>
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
        </flux:header>

        <!-- Mobile Menu -->
        <flux:sidebar stashable sticky class="lg:hidden border-r border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:sidebar.toggle class="lg:hidden" icon="x-mark" />

            <a href="{{ route('dashboard') }}" class="ml-1 flex items-center space-x-2" wire:navigate>
                <x-mdbb-logo iconOnly="true" />
                <span class="font-bold text-xs">MDBB Cuti Staf</span>
            </a>

            <flux:navlist variant="outline">
                <flux:navlist.group heading="Sistem">
                    <flux:navlist.item icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>
                        Dashboard
                    </flux:navlist.item>
                    <flux:navlist.item icon="bell" :href="route('notifications.index')" :current="request()->routeIs('notifications.index')" wire:navigate>
                        Notifikasi
                    </flux:navlist.item>
                    <flux:navlist.item icon="user" :href="route('settings.profile')" :current="request()->routeIs('settings.*')" wire:navigate>
                        Profil
                    </flux:navlist.item>
                </flux:navlist.group>
            </flux:navlist>
        </flux:sidebar>

        {{ $slot }}

        @fluxScripts
    </body>
</html>
