<?php

use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('components.layouts.staff-dashboard')] class extends Component {
    //
}; ?>

<div class="p-6 md:p-8 max-w-3xl">
    {{-- Page Header --}}
    <div class="mb-8">
        <h1 class="text-2xl font-bold text-slate-900">Penampilan</h1>
        <p class="text-sm text-slate-500 mt-1">Tetapkan tema paparan akaun anda.</p>
    </div>

    {{-- Tabs --}}
    <div class="flex gap-1 mb-8 border-b border-slate-200">
        <a href="{{ route('settings.profile') }}" wire:navigate
           class="px-4 py-2 text-sm font-semibold text-slate-500 hover:text-slate-700 border-b-2 border-transparent -mb-px">
            Profil
        </a>
        <a href="{{ route('settings.password') }}" wire:navigate
           class="px-4 py-2 text-sm font-semibold text-slate-500 hover:text-slate-700 border-b-2 border-transparent -mb-px">
            Kata Laluan
        </a>
    </div>

    <div class="space-y-4">
        <div>
            <label class="block text-sm font-semibold text-slate-700 mb-3">Tema Paparan</label>
            <flux:radio.group x-data variant="segmented" x-model="$flux.appearance">
                <flux:radio value="light" icon="sun">Terang</flux:radio>
                <flux:radio value="dark" icon="moon">Gelap</flux:radio>
                <flux:radio value="system" icon="computer-desktop">Sistem</flux:radio>
            </flux:radio.group>
        </div>
    </div>
</div>
