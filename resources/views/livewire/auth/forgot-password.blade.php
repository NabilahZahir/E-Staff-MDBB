<?php

use Illuminate\Support\Facades\Password;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('components.layouts.register')] class extends Component {
    public string $email = '';

    /**
     * Send a password reset link to the provided email address.
     */
    public function sendPasswordResetLink(): void
    {
        $this->validate([
            'email' => ['required', 'string', 'email'],
        ], [
            'email.required' => __('Alamat e-mel rasmi wajib diisi.'),
            'email.email' => __('Format alamat e-mel tidak sah.'),
        ]);

        Password::sendResetLink($this->only('email'));

        session()->flash('status', __('Pautan tetapan semula kata laluan akan dihantar jika akaun berdaftar wujud.'));
    }
}; ?>

<div class="w-full max-w-[500px] mx-auto space-y-6">
    <div class="text-center space-y-2 px-2">
        <div class="flex items-center justify-center mb-3">
            <img src="{{ asset('images/mdbb-logo.png') }}" alt="{{ __('Logo Majlis Daerah Bandar Baharu') }}" class="h-14 w-auto object-contain" />
        </div>
        <h1 class="text-2xl sm:text-[28px] font-extrabold text-[#0b1b36] tracking-tight">
            {{ __('Lupa Kata Laluan?') }}
        </h1>
        <p class="text-xs sm:text-sm text-slate-600 font-medium leading-relaxed">
            {{ __('Masukkan alamat e-mel rasmi berdaftar anda untuk menerima pautan tetapan semula kata laluan.') }}
        </p>
    </div>

    <div class="w-full rounded-[24px] bg-white border border-slate-100 shadow-[0_20px_55px_-18px_rgba(15,23,42,0.12)] p-6 sm:p-8 space-y-5">
        <x-auth-session-status class="rounded-2xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-center text-xs text-emerald-700 font-semibold" :status="session('status')" />

        <form wire:submit="sendPasswordResetLink" class="space-y-5">
            <div>
                <label for="forgot-email" class="block text-xs sm:text-[13px] font-bold text-[#0b1b36] mb-1.5">
                    {{ __('Alamat E-mel') }} <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
                        </svg>
                    </div>
                    <input
                        id="forgot-email"
                        type="email"
                        wire:model="email"
                        name="email"
                        required
                        autofocus
                        placeholder="staf@mdbb.gov.my"
                        class="w-full rounded-full border {{ $errors->has('email') ? 'border-rose-400' : 'border-slate-200' }} bg-[#f8fafc] focus:bg-white pl-10 pr-4 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:border-blue-600 focus:ring-2 focus:ring-blue-500/15 focus:outline-hidden transition"
                    />
                </div>
                @error('email')
                    <p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <button
                type="submit"
                wire:loading.attr="disabled"
                class="w-full py-3.5 px-6 rounded-full bg-gradient-to-r from-[#0645a8] via-[#0454cc] to-[#063f9e] hover:brightness-110 active:scale-[0.99] text-white font-bold text-sm shadow-md shadow-blue-900/20 transition-all cursor-pointer disabled:opacity-60"
            >
                <span wire:loading.remove wire:target="sendPasswordResetLink">{{ __('Hantar Pautan Tetapan Semula') }}</span>
                <span wire:loading wire:target="sendPasswordResetLink">{{ __('Menghantar...') }}</span>
            </button>
        </form>

        <div class="text-center text-xs sm:text-sm text-slate-600 pt-1">
            {{ __('Ingat kata laluan anda?') }}
            <a href="{{ route('login') }}" wire:navigate class="font-bold text-[#0645a8] hover:underline ml-1">
                {{ __('Log Masuk') }}
            </a>
        </div>
    </div>
</div>
