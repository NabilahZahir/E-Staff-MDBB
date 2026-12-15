<?php

use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Validate;
use Livewire\Volt\Component;

new #[Layout('components.layouts.login')] class extends Component {
    #[Validate('required|string')]
    public string $email = '';

    #[Validate('required|string')]
    public string $password = '';

    public bool $remember = false;
    public bool $showPassword = false;

    /**
     * Handle an incoming authentication request.
     */
    public function login(): void
    {
        $this->validate();

        $this->ensureIsNotRateLimited();

        $identifier = trim($this->email);
        $isEmail = filter_var($identifier, FILTER_VALIDATE_EMAIL) !== false;
        $authenticated = false;

        if ($isEmail) {
            $matchedUser = User::whereRaw('LOWER(email) = ?', [Str::lower($identifier)])->first();
            $emailToAttempt = $matchedUser?->email ?? Str::lower($identifier);
            $authenticated = Auth::attempt([
                'email' => $emailToAttempt,
                'password' => $this->password,
            ], $this->remember);
        } else {
            $matchedUser = User::whereRaw('LOWER(staff_id) = ?', [Str::lower($identifier)])
                ->where('staff_id', '!=', '')
                ->first();

            if ($matchedUser) {
                $authenticated = Auth::attempt([
                    'email' => $matchedUser->email,
                    'password' => $this->password,
                ], $this->remember);
            }

            if (! $authenticated) {
                $authenticated = Auth::attempt([
                    'email' => $identifier,
                    'password' => $this->password,
                ], $this->remember);
            }
        }

        if (! $authenticated) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        $user = Auth::user();

        // Check if account is active
        if ($user && ! $user->is_active) {
            Auth::logout();
            Session::invalidate();
            Session::regenerateToken();

            throw ValidationException::withMessages([
                'email' => 'Akaun anda telah dinyahaktifkan oleh Pentadbir MDBB. Sila hubungi Bahagian Pentadbiran.',
            ]);
        }

        RateLimiter::clear($this->throttleKey());
        Session::regenerate();

        $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
    }

    /**
     * Ensure the authentication request is not rate limited.
     */
    protected function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout(request()));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => __('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the authentication rate limiting throttle key.
     */
    protected function throttleKey(): string
    {
        return Str::transliterate(Str::lower(trim($this->email)).'|'.request()->ip());
    }
}; ?>

<div class="w-full bg-white/95 backdrop-blur-2xl rounded-[32px] border border-white/80 shadow-[0_24px_70px_-15px_rgba(15,23,42,0.16)] p-3 sm:p-4">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch">
        {{-- LEFT COLUMN: Brand Header + Login Form --}}
        <div class="lg:col-span-5 px-4 sm:px-7 py-5 sm:py-7 flex flex-col justify-center space-y-5">
            {{-- Top Brand Row --}}
            <div class="flex items-center justify-center gap-3.5">
                <img
                    src="{{ asset('images/mdbb-logo.png') }}"
                    alt="{{ __('Logo Majlis Daerah Bandar Baharu') }}"
                    class="h-12 w-auto object-contain shrink-0"
                />
                <div class="h-10 w-px bg-slate-200 shrink-0"></div>
                <div class="flex flex-col leading-tight text-left">
                    <span class="text-[22px] font-extrabold text-[#0b1b36] tracking-tight leading-none">
                        E-Staff+
                    </span>
                    <span class="text-[11px] font-semibold text-slate-600 mt-1">
                        Sistem Pengurusan Cuti Staf
                    </span>
                    <span class="text-[11px] font-medium text-slate-500">
                        Majlis Daerah Bandar Baharu
                    </span>
                </div>
            </div>

            {{-- Heading & Subtitle --}}
            <div class="text-center space-y-1 pt-1">
                <h1 class="text-[25px] sm:text-[28px] font-extrabold text-[#0b1b36] tracking-tight leading-tight inline-flex items-center justify-center gap-2">
                    <span>Selamat Kembali</span>
                    <svg class="w-6 h-6 text-amber-400 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M18.5 7.5a1.25 1.25 0 0 0-1.25 1.25v3.5a.5.5 0 0 1-1 0V4.75a1.25 1.25 0 1 0-2.5 0v6.75a.5.5 0 0 1-1 0V3.5a1.25 1.25 0 1 0-2.5 0v8a.5.5 0 0 1-1 0V5.25a1.25 1.25 0 1 0-2.5 0v8.96l-1.54-1.85a1.25 1.25 0 0 0-1.92 1.6l3.36 4.18A4.75 4.75 0 0 0 10.4 20h3.1a5 5 0 0 0 5-5V8.75A1.25 1.25 0 0 0 18.5 7.5Z" />
                    </svg>
                </h1>
                <p class="text-xs sm:text-[13px] text-slate-500 font-medium leading-relaxed">
                    Sila masukkan maklumat akaun anda.
                </p>
            </div>

            {{-- Status / Warning / Flash Messages --}}
            <x-auth-session-status class="text-center text-xs text-emerald-600 font-semibold" :status="session('status')" />

            @if(session('warning'))
                <div class="p-3 rounded-2xl bg-amber-50 border border-amber-200 text-amber-800 text-xs font-medium leading-snug">
                    {{ session('warning') }}
                </div>
            @endif

            {{-- Google Login Pill --}}
            <div>
                <a
                    href="{{ route('auth.google') }}"
                    class="w-full py-2.5 px-4 rounded-full bg-[#f8fafc] hover:bg-slate-100 border border-slate-200/80 active:scale-[0.99] text-slate-800 font-semibold text-xs sm:text-[13px] transition-all flex items-center justify-center gap-2.5 shadow-2xs hover:shadow-xs cursor-pointer"
                >
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24">
                        <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" />
                        <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" />
                        <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z" />
                        <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z" />
                    </svg>
                    <span>Log Masuk dengan Google</span>
                </a>
            </div>

            {{-- Divider --}}
            <div class="relative flex items-center">
                <div class="grow border-t border-slate-200/90"></div>
                <span class="shrink mx-3 text-xs text-slate-400 font-medium">atau</span>
                <div class="grow border-t border-slate-200/90"></div>
            </div>

            {{-- Credentials Form --}}
            <form wire:submit="login" class="space-y-3.5">
                {{-- Email / Staff ID Pill Input --}}
                <div>
                    <label for="email" class="sr-only">Alamat E-mel</label>
                    <div class="relative flex items-center">
                        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-slate-500">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
                            </svg>
                        </div>
                        <input
                            wire:model="email"
                            id="email"
                            type="text"
                            name="email"
                            required
                            autofocus
                            autocomplete="username"
                            placeholder="Alamat E-mel"
                            class="block w-full rounded-full border {{ $errors->has('email') ? 'border-rose-400 ring-1 ring-rose-400/40 bg-rose-50/20' : 'border-slate-200/90 hover:border-slate-300 bg-[#f8fafc] focus:bg-white' }} pl-10 pr-4 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:border-blue-600 focus:ring-2 focus:ring-blue-600/15 focus:outline-hidden transition shadow-2xs"
                        />
                    </div>
                    @error('email')
                        <p class="text-xs text-rose-500 font-semibold mt-1.5 pl-3">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Password Pill Input --}}
                <div>
                    <label for="password" class="sr-only">Kata Laluan</label>
                    <div class="relative flex items-center">
                        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-slate-500">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                            </svg>
                        </div>
                        <input
                            wire:model="password"
                            id="password"
                            type="{{ $showPassword ? 'text' : 'password' }}"
                            name="password"
                            required
                            autocomplete="current-password"
                            placeholder="Kata Laluan"
                            class="block w-full rounded-full border {{ $errors->has('password') ? 'border-rose-400 ring-1 ring-rose-400/40 bg-rose-50/20' : 'border-slate-200/90 hover:border-slate-300 bg-[#f8fafc] focus:bg-white' }} pl-10 pr-11 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:border-blue-600 focus:ring-2 focus:ring-blue-600/15 focus:outline-hidden transition shadow-2xs"
                        />
                        <button
                            type="button"
                            wire:click="$toggle('showPassword')"
                            class="absolute inset-y-0 right-0 flex items-center pr-4 text-slate-400 hover:text-slate-600 focus:outline-hidden transition cursor-pointer"
                            aria-label="Tunjuk atau sembunyi kata laluan"
                        >
                            @if($showPassword)
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                </svg>
                            @else
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                                </svg>
                            @endif
                        </button>
                    </div>
                    @error('password')
                        <p class="text-xs text-rose-500 font-semibold mt-1.5 pl-3">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Row: Ingat Saya & Lupa Kata Laluan? --}}
                <div class="flex items-center justify-between text-xs pt-0.5 px-1">
                    <label class="flex items-center gap-2 cursor-pointer text-slate-700 hover:text-slate-900 transition">
                        <input
                            wire:model="remember"
                            type="checkbox"
                            class="w-4 h-4 rounded border-slate-300 text-[#1252cf] focus:ring-blue-500/20 focus:ring-offset-0 cursor-pointer"
                        >
                        <span class="font-semibold text-slate-700">Ingat Saya</span>
                    </label>

                    @if (Route::has('password.request'))
                        <a
                            href="{{ route('password.request') }}"
                            wire:navigate
                            class="text-xs text-[#1d4ed8] hover:text-blue-800 font-semibold hover:underline transition"
                        >
                            Lupa Kata Laluan?
                        </a>
                    @endif
                </div>

                {{-- Primary Gradient Submit Pill Button --}}
                <div class="pt-1.5">
                    <button
                        type="submit"
                        class="w-full py-3 px-4 rounded-full bg-gradient-to-r from-[#0d3b96] via-[#1252cf] to-[#0a3282] hover:brightness-110 active:scale-[0.99] text-white font-bold text-sm tracking-wide transition-all cursor-pointer flex items-center justify-center gap-2 shadow-md shadow-blue-900/20"
                    >
                        <span wire:loading.remove wire:target="login" class="inline-flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m-3-3 3-3m0 0-3-3m3 3H3" />
                            </svg>
                            <span>Log Masuk</span>
                        </span>
                        <span wire:loading wire:target="login" class="inline-flex items-center gap-2">
                            <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span>Memproses...</span>
                        </span>
                    </button>
                </div>

                {{-- Register Prompt --}}
                @if (Route::has('register'))
                    <p class="text-center text-xs text-slate-500 pt-1">
                        Tiada akaun?
                        <a href="{{ route('register') }}" wire:navigate class="font-bold text-[#1d4ed8] hover:underline">
                            Daftar Sekarang
                        </a>
                    </p>
                @endif
            </form>
        </div>

        {{-- RIGHT COLUMN: Crisp 3D Isometric Artwork Panel --}}
        <div class="lg:col-span-7 hidden lg:block relative rounded-[24px] overflow-hidden min-h-[520px] bg-[#1e40af]">
            <img
                src="{{ asset('images/login-hero-art.png') }}"
                alt="Ilustrasi E-Staff+ MDBB"
                class="absolute inset-0 w-full h-full object-cover object-center scale-[1.015]"
            />
        </div>
    </div>
</div>
