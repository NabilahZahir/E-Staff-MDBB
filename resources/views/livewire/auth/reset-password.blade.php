<?php

use App\Rules\StrongPassword;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Volt\Component;

new #[Layout('components.layouts.register')] class extends Component {
    #[Locked]
    public string $token = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    /**
     * Mount the component.
     */
    public function mount(string $token): void
    {
        $this->token = $token;
        $this->email = (string) request()->string('email');
    }

    /**
     * Reset the password for the given user with full complexity enforcement.
     */
    public function resetPassword(): void
    {
        $this->validate([
            'token' => ['required'],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string', 'confirmed', new StrongPassword()],
        ], [
            'email.required' => __('Alamat e-mel rasmi wajib diisi.'),
            'email.email' => __('Format alamat e-mel tidak sah.'),
            'password.required' => __('Kata laluan baharu wajib diisi.'),
            'password.confirmed' => __('Pengesahan kata laluan baharu tidak sepadan.'),
        ]);

        $status = Password::reset(
            $this->only('email', 'password', 'password_confirmation', 'token'),
            function ($user) {
                $user->forceFill([
                    'password' => Hash::make($this->password),
                    'must_change_password' => false,
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PasswordReset) {
            $this->addError('email', __($status));

            return;
        }

        Session::flash('status', __('Kata laluan anda telah berjaya ditetapkan semula. Sila log masuk menggunakan kata laluan baharu.'));

        $this->redirectRoute('login', navigate: true);
    }
}; ?>

<div class="w-full max-w-[520px] mx-auto space-y-6" x-data="{ showPw: false, showConfirmPw: false }">
    <div class="text-center space-y-2 px-2">
        <div class="flex items-center justify-center mb-3">
            <img src="{{ asset('images/mdbb-logo.png') }}" alt="{{ __('Logo Majlis Daerah Bandar Baharu') }}" class="h-14 w-auto object-contain" />
        </div>
        <h1 class="text-2xl sm:text-[28px] font-extrabold text-[#0b1b36] tracking-tight">
            {{ __('Tetapkan Semula Kata Laluan') }}
        </h1>
        <p class="text-xs sm:text-sm text-slate-600 font-medium leading-relaxed">
            {{ __('Sila masukkan kata laluan baharu untuk akaun e-Staff MDBB anda.') }}
        </p>
    </div>

    <div class="w-full rounded-[24px] bg-white border border-slate-100 shadow-[0_20px_55px_-18px_rgba(15,23,42,0.12)] p-6 sm:p-8 space-y-5">
        <x-auth-session-status class="text-center text-xs text-emerald-600 font-semibold" :status="session('status')" />

        @error('password')
            <div class="rounded-2xl bg-rose-50 border border-rose-200 px-4 py-3 text-xs font-semibold text-rose-700 leading-relaxed">
                {{ $message }}
            </div>
        @enderror

        <form wire:submit="resetPassword" class="space-y-4">
            {{-- Email Address --}}
            <div>
                <label for="reset-email" class="block text-xs sm:text-[13px] font-bold text-[#0b1b36] mb-1.5">
                    {{ __('Alamat E-mel') }} <span class="text-rose-500">*</span>
                </label>
                <input
                    id="reset-email"
                    type="email"
                    wire:model="email"
                    name="email"
                    required
                    autocomplete="email"
                    class="w-full rounded-full border {{ $errors->has('email') ? 'border-rose-400' : 'border-slate-200' }} bg-[#f8fafc] focus:bg-white px-4 py-2.5 text-sm text-slate-800 focus:border-blue-600 focus:ring-2 focus:ring-blue-500/15 focus:outline-hidden transition"
                />
                @error('email')
                    <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- New Password --}}
            <div>
                <label for="reset-password" class="block text-xs sm:text-[13px] font-bold text-[#0b1b36] mb-1.5">
                    {{ __('Kata Laluan Baharu') }} <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <input
                        id="reset-password"
                        :type="showPw ? 'text' : 'password'"
                        wire:model="password"
                        name="password"
                        required
                        autocomplete="new-password"
                        placeholder="{{ __('Masukkan kata laluan baharu') }}"
                        class="w-full rounded-full border {{ $errors->has('password') ? 'border-rose-400' : 'border-slate-200' }} bg-[#f8fafc] focus:bg-white pl-4 pr-11 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:border-blue-600 focus:ring-2 focus:ring-blue-500/15 focus:outline-hidden transition"
                    />
                    <button
                        type="button"
                        @click="showPw = !showPw"
                        aria-label="{{ __('Tunjuk atau sembunyikan kata laluan baharu') }}"
                        class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 hover:text-slate-600 cursor-pointer"
                    >
                        <svg x-show="!showPw" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                        </svg>
                        <svg x-show="showPw" x-cloak class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                        </svg>
                    </button>
                </div>
            </div>

            {{-- Confirm New Password --}}
            <div>
                <label for="reset-password-confirmation" class="block text-xs sm:text-[13px] font-bold text-[#0b1b36] mb-1.5">
                    {{ __('Sahkan Kata Laluan Baharu') }} <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <input
                        id="reset-password-confirmation"
                        :type="showConfirmPw ? 'text' : 'password'"
                        wire:model="password_confirmation"
                        name="password_confirmation"
                        required
                        autocomplete="new-password"
                        placeholder="{{ __('Ulang kata laluan baharu') }}"
                        class="w-full rounded-full border {{ $errors->has('password_confirmation') || $errors->has('password') ? 'border-rose-400' : 'border-slate-200' }} bg-[#f8fafc] focus:bg-white pl-4 pr-11 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:border-blue-600 focus:ring-2 focus:ring-blue-500/15 focus:outline-hidden transition"
                    />
                    <button
                        type="button"
                        @click="showConfirmPw = !showConfirmPw"
                        aria-label="{{ __('Tunjuk atau sembunyikan pengesahan kata laluan') }}"
                        class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 hover:text-slate-600 cursor-pointer"
                    >
                        <svg x-show="!showConfirmPw" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                        </svg>
                        <svg x-show="showConfirmPw" x-cloak class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                        </svg>
                    </button>
                </div>
            </div>

            <button
                type="submit"
                wire:loading.attr="disabled"
                class="w-full py-3.5 px-6 rounded-full bg-gradient-to-r from-[#0645a8] via-[#0454cc] to-[#063f9e] hover:brightness-110 active:scale-[0.99] text-white font-bold text-sm shadow-md shadow-blue-900/20 transition-all cursor-pointer disabled:opacity-60"
            >
                <span wire:loading.remove wire:target="resetPassword">{{ __('Tetapkan Semula Kata Laluan') }}</span>
                <span wire:loading wire:target="resetPassword">{{ __('Menyimpan...') }}</span>
            </button>
        </form>
    </div>
</div>
