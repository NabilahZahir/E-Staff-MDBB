<?php

use App\Mail\PasswordResetOtpMail;
use App\Models\PasswordOtp;
use App\Rules\StrongPassword;
use App\Services\SmsOtpService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Layout('components.layouts.staff-dashboard')] #[Title('Tukar Kata Laluan')] class extends Component {
    public string $method = 'direct'; // 'direct' | 'otp'

    // Method A: Direct password change
    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    // Method B: OTP identity verification
    public string $otpChannel = 'email'; // 'email' | 'sms'

    public string $otpCode = '';

    public ?int $activeOtpId = null;

    public bool $otpSent = false;

    public bool $otpVerified = false;

    public int $resendRemainingSeconds = 0;

    public int $expiryRemainingSeconds = 0;

    public string $successMessage = '';

    public string $errorMessage = '';

    /**
     * Switch between Direct and OTP password change methods.
     */
    public function selectMethod(string $method): void
    {
        if (! in_array($method, ['direct', 'otp'], true)) {
            return;
        }

        $this->method = $method;
        $this->reset(['current_password', 'password', 'password_confirmation', 'otpCode', 'successMessage', 'errorMessage']);
        $this->resetValidation();
    }

    /**
     * Update the user's password directly using current password verification.
     */
    public function updatePasswordDirect(): void
    {
        $this->successMessage = '';
        $this->errorMessage = '';

        $validated = $this->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => $this->strongPasswordRules(),
        ], $this->passwordValidationMessages());

        Auth::user()->forceFill([
            'password' => Hash::make($validated['password']),
            'must_change_password' => false,
        ])->save();

        $this->reset(['current_password', 'password', 'password_confirmation']);
        $this->successMessage = __('Kata laluan anda berjaya dikemaskini.');
    }

    /**
     * Send a 6-digit OTP via real email or real configured SMS gateway.
     */
    public function sendVerificationCode(): void
    {
        $this->successMessage = '';
        $this->errorMessage = '';

        $user = Auth::user();
        $channel = $this->otpChannel === 'sms' ? 'sms' : 'email';

        if ($channel === 'sms') {
            if (blank($user->phone)) {
                $this->errorMessage = __('Nombor telefon rasmi belum didaftarkan pada profil anda.');

                return;
            }

            /** @var SmsOtpService $smsService */
            $smsService = app(SmsOtpService::class);
            if (! $smsService->isConfigured()) {
                $this->errorMessage = $smsService->configurationMessage();

                return;
            }
        }

        $latestOtp = PasswordOtp::where('user_id', $user->id)
            ->where('channel', $channel)
            ->whereNull('verified_at')
            ->latest()
            ->first();

        if ($latestOtp && $latestOtp->resendWaitSeconds() > 0) {
            $wait = $latestOtp->resendWaitSeconds();
            $this->resendRemainingSeconds = $wait;
            $this->errorMessage = __('Sila tunggu :seconds saat sebelum menghantar semula kod pengesahan.', ['seconds' => $wait]);

            return;
        }

        $plainCode = (string) random_int(100000, 999999);
        $destination = $channel === 'email' ? (string) $user->email : (string) $user->phone;

        try {
            if ($channel === 'email') {
                Mail::to($user->email)->send(new PasswordResetOtpMail($user, $plainCode, 5));
            } else {
                /** @var SmsOtpService $smsService */
                $smsService = app(SmsOtpService::class);
                $smsService->sendOtp($destination, $plainCode);
            }
        } catch (\Throwable $e) {
            Log::warning('OTP delivery failed', [
                'user_id' => $user->id,
                'channel' => $channel,
                'error' => $e->getMessage(),
            ]);

            $this->errorMessage = $channel === 'sms'
                ? $e->getMessage()
                : __('Penghantaran e-mel kod pengesahan gagal. Sila semak konfigurasi mel sistem.');

            return;
        }

        PasswordOtp::where('user_id', $user->id)
            ->whereNull('verified_at')
            ->delete();

        $otp = PasswordOtp::create([
            'user_id' => $user->id,
            'channel' => $channel,
            'destination' => $destination,
            'code_hash' => Hash::make($plainCode),
            'attempts' => 0,
            'max_attempts' => 5,
            'expires_at' => now()->addMinutes(5),
            'resend_available_at' => now()->addSeconds(60),
        ]);

        $this->activeOtpId = $otp->id;
        $this->otpSent = true;
        $this->otpVerified = false;
        $this->otpCode = '';
        $this->resendRemainingSeconds = 60;
        $this->expiryRemainingSeconds = 300;
        $this->successMessage = $channel === 'email'
            ? __('Kod pengesahan 6 digit telah dihantar ke e-mel rasmi berdaftar anda.')
            : __('Kod pengesahan 6 digit telah dihantar ke nombor telefon berdaftar anda.');
    }

    /**
     * Verify the 6-digit OTP before permitting password reset.
     */
    public function verifyOtp(): void
    {
        $this->successMessage = '';
        $this->errorMessage = '';

        $this->validate([
            'otpCode' => ['required', 'digits:6'],
        ], [
            'otpCode.required' => __('Sila masukkan kod OTP 6 digit.'),
            'otpCode.digits' => __('Kod OTP mestilah tepat 6 digit angka.'),
        ]);

        $user = Auth::user();
        $otp = PasswordOtp::where('id', $this->activeOtpId)
            ->where('user_id', $user->id)
            ->first();

        if (! $otp) {
            $this->errorMessage = __('Tiada rekod OTP aktif dijumpai. Sila minta kod baharu.');

            return;
        }

        if ($otp->isExpired()) {
            $this->errorMessage = __('Kod OTP telah tamat tempoh (5 minit). Sila minta kod pengesahan baharu.');

            return;
        }

        if ($otp->hasExceededAttempts()) {
            $this->errorMessage = __('Had percubaan kod OTP telah melebihi had. Sila minta kod pengesahan baharu.');

            return;
        }

        if (! Hash::check($this->otpCode, $otp->code_hash)) {
            $otp->increment('attempts');
            $remaining = max(0, $otp->max_attempts - $otp->attempts);

            $this->errorMessage = $remaining > 0
                ? __('Kod OTP tidak sah. Baki percubaan: :count.', ['count' => $remaining])
                : __('Kod OTP tidak sah dan had percubaan telah tamat. Sila minta kod baharu.');

            return;
        }

        $otp->forceFill(['verified_at' => now()])->save();
        $this->otpVerified = true;
        $this->successMessage = __('Identiti berjaya disahkan. Sila tetapkan kata laluan baharu anda.');
    }

    /**
     * Save the new password after OTP verification succeeds.
     */
    public function updatePasswordViaOtp(): void
    {
        $this->successMessage = '';
        $this->errorMessage = '';

        $user = Auth::user();
        $otp = PasswordOtp::where('id', $this->activeOtpId)
            ->where('user_id', $user->id)
            ->whereNotNull('verified_at')
            ->first();

        if (! $otp || $otp->isExpired()) {
            $this->otpVerified = false;
            $this->errorMessage = __('Sesi pengesahan OTP telah tamat. Sila sahkan identiti anda semula.');

            return;
        }

        $validated = $this->validate([
            'password' => $this->strongPasswordRules(),
        ], $this->passwordValidationMessages());

        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'must_change_password' => false,
        ])->save();

        $otp->delete();

        $this->reset(['password', 'password_confirmation', 'otpCode', 'activeOtpId', 'otpSent', 'otpVerified']);
        $this->successMessage = __('Kata laluan baharu berjaya disimpan selepas pengesahan identiti.');
    }

    /**
     * Shared mandatory password validation rules.
     *
     * @return array<int, mixed>
     */
    protected function strongPasswordRules(): array
    {
        return [
            'required',
            'string',
            'confirmed',
            new StrongPassword(),
        ];
    }

    /**
     * Localized password validation error messages.
     *
     * @return array<string, string>
     */
    protected function passwordValidationMessages(): array
    {
        return [
            'current_password.required' => __('Kata laluan semasa wajib diisi.'),
            'current_password.current_password' => __('Kata laluan semasa yang dimasukkan tidak sepadan.'),
            'password.required' => __('Kata laluan baharu wajib diisi.'),
            'password.min' => __('Kata laluan baharu mestilah sekurang-kurangnya 8 aksara.'),
            'password.mixed' => __('Kata laluan baharu mesti mengandungi huruf besar dan huruf kecil.'),
            'password.numbers' => __('Kata laluan baharu mesti mengandungi sekurang-kurangnya satu nombor.'),
            'password.symbols' => __('Kata laluan baharu mesti mengandungi sekurang-kurangnya satu aksara khas.'),
            'password.confirmed' => __('Pengesahan kata laluan baharu tidak sepadan.'),
        ];
    }

    /**
     * Mask an email address for display safety.
     */
    protected function maskEmail(?string $email): string
    {
        if (blank($email) || ! str_contains($email, '@')) {
            return '-';
        }

        [$local, $domain] = explode('@', $email, 2);
        $prefix = mb_substr($local, 0, min(2, mb_strlen($local)));

        return $prefix.str_repeat('*', max(3, mb_strlen($local) - 2)).'@'.$domain;
    }

    /**
     * Mask a phone number for display safety.
     */
    protected function maskPhone(?string $phone): string
    {
        if (blank($phone)) {
            return '-';
        }

        $clean = trim($phone);
        $len = mb_strlen($clean);
        if ($len <= 4) {
            return str_repeat('*', $len);
        }

        return mb_substr($clean, 0, 3).str_repeat('*', max(3, $len - 6)).mb_substr($clean, -3);
    }

    /**
     * Provide component view variables.
     *
     * @return array<string, mixed>
     */
    public function with(): array
    {
        $user = Auth::user();
        /** @var SmsOtpService $smsService */
        $smsService = app(SmsOtpService::class);

        $activeOtp = $this->activeOtpId
            ? PasswordOtp::where('id', $this->activeOtpId)->where('user_id', $user->id)->first()
            : null;

        return [
            'maskedEmail' => $this->maskEmail($user->email),
            'maskedPhone' => $this->maskPhone($user->phone),
            'hasPhone' => filled($user->phone),
            'smsConfigured' => $smsService->isConfigured(),
            'smsConfigNotice' => $smsService->configurationMessage(),
            'mailDriver' => (string) config('mail.default', 'log'),
            'resendWait' => $activeOtp ? $activeOtp->resendWaitSeconds() : 0,
            'expiryWait' => $activeOtp && ! $activeOtp->isExpired() ? (int) now()->diffInSeconds($activeOtp->expires_at) : 0,
        ];
    }
}; ?>

<div
    class="relative min-h-screen w-full overflow-x-hidden bg-gradient-to-br from-[#f4f8ff] via-[#f8fafc] to-[#eef5ff] dark:from-[#071021] dark:via-[#0b172c] dark:to-[#0d1f3c] text-slate-900 dark:text-slate-100 transition-colors duration-200"
    x-data="{
        showCurrent: false,
        showNew: false,
        showConfirm: false
    }"
>
    <div class="relative z-10 w-full px-5 sm:px-8 lg:px-10 py-6 sm:py-8 space-y-6">
        {{-- Back Navigation & Page Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-4">
                <a
                    href="{{ route('settings.password') }}"
                    wire:navigate
                    class="inline-flex items-center gap-2 rounded-xl bg-white dark:bg-[#13233f] border border-slate-200 dark:border-[#2a3f66] hover:border-blue-400 px-3.5 py-2 text-xs sm:text-sm font-semibold text-slate-700 dark:text-slate-200 shadow-2xs transition cursor-pointer"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                    </svg>
                    <span>{{ __('Kembali') }}</span>
                </a>
                <div>
                    <h1 class="text-2xl sm:text-[26px] font-bold tracking-tight text-slate-900 dark:text-white leading-tight">
                        {{ __('Tukar Kata Laluan') }}
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-400 mt-0.5">
                        {{ __('Pilih kaedah kata laluan semasa atau pengesahan identiti OTP untuk menukar kata laluan.') }}
                    </p>
                </div>
            </div>
        </div>

        @if ($successMessage)
            <div class="rounded-xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-700/70 px-4 py-3 flex items-center justify-between gap-3 text-sm font-medium text-emerald-800 dark:text-emerald-200">
                <span>{{ $successMessage }}</span>
                <button type="button" wire:click="$set('successMessage', '')" class="text-xs font-semibold hover:underline cursor-pointer">
                    {{ __('Tutup') }}
                </button>
            </div>
        @endif

        @if ($errorMessage)
            <div class="rounded-xl bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-700/70 px-4 py-3 flex items-center justify-between gap-3 text-sm font-medium text-rose-800 dark:text-rose-200">
                <span>{{ $errorMessage }}</span>
                <button type="button" wire:click="$set('errorMessage', '')" class="text-xs font-semibold hover:underline cursor-pointer">
                    {{ __('Tutup') }}
                </button>
            </div>
        @endif

        <div class="w-full rounded-3xl bg-white/95 dark:bg-[#0e1b33]/95 backdrop-blur-md border border-slate-200/80 dark:border-[#2b3f66] shadow-[0_14px_35px_-16px_rgba(15,23,42,0.14)] p-5 sm:p-8 space-y-6">
            {{-- Method Switch Tabs --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 bg-slate-100/90 dark:bg-[#13233f] p-1.5 rounded-2xl border border-slate-200/80 dark:border-[#2a3f66]">
                <button
                    type="button"
                    wire:click="selectMethod('direct')"
                    class="rounded-xl px-4 py-3 text-sm font-semibold transition flex items-center justify-center gap-2 cursor-pointer {{ $method === 'direct' ? 'bg-[#0b1b36] dark:bg-[#2563eb] text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white' }}"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                    </svg>
                    <span>{{ __('Kaedah A: Kata Laluan Semasa') }}</span>
                </button>
                <button
                    type="button"
                    wire:click="selectMethod('otp')"
                    class="rounded-xl px-4 py-3 text-sm font-semibold transition flex items-center justify-center gap-2 cursor-pointer {{ $method === 'otp' ? 'bg-[#0b1b36] dark:bg-[#2563eb] text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white' }}"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" />
                    </svg>
                    <span>{{ __('Kaedah B: Pengesahan Identiti (OTP)') }}</span>
                </button>
            </div>

            {{-- METHOD A: DIRECT PASSWORD CHANGE --}}
            @if ($method === 'direct')
                <form wire:submit="updatePasswordDirect" class="max-w-2xl space-y-5">
                    @error('password')
                        <div class="rounded-xl bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-700/70 px-4 py-3 text-xs font-semibold text-rose-700 dark:text-rose-200 leading-relaxed">
                            {{ $message }}
                        </div>
                    @enderror

                    <div class="space-y-5">
                        {{-- Current Password --}}
                        <div>
                            <label for="direct-current-password" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                {{ __('Kata Laluan Semasa') }}
                            </label>
                            <div class="relative">
                                <input
                                    id="direct-current-password"
                                    :type="showCurrent ? 'text' : 'password'"
                                    wire:model="current_password"
                                    autocomplete="current-password"
                                    class="w-full rounded-xl border border-slate-200 dark:border-[#304770] bg-white dark:bg-[#13233f] pl-4 pr-11 py-2.5 text-sm text-slate-900 dark:text-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                                />
                                <button
                                    type="button"
                                    @click="showCurrent = !showCurrent"
                                    aria-label="{{ __('Tunjuk atau sembunyikan kata laluan semasa') }}"
                                    class="absolute inset-y-0 right-0 px-3.5 flex items-center text-slate-400 hover:text-slate-700 dark:hover:text-white cursor-pointer"
                                >
                                    <svg x-show="!showCurrent" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                    </svg>
                                    <svg x-show="showCurrent" x-cloak class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                                    </svg>
                                </button>
                            </div>
                            @error('current_password')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- New Password --}}
                        <div>
                            <label for="direct-new-password" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                {{ __('Kata Laluan Baharu') }}
                            </label>
                            <div class="relative">
                                <input
                                    id="direct-new-password"
                                    :type="showNew ? 'text' : 'password'"
                                    wire:model="password"
                                    autocomplete="new-password"
                                    class="w-full rounded-xl border border-slate-200 dark:border-[#304770] bg-white dark:bg-[#13233f] pl-4 pr-11 py-2.5 text-sm text-slate-900 dark:text-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                                />
                                <button
                                    type="button"
                                    @click="showNew = !showNew"
                                    aria-label="{{ __('Tunjuk atau sembunyikan kata laluan baharu') }}"
                                    class="absolute inset-y-0 right-0 px-3.5 flex items-center text-slate-400 hover:text-slate-700 dark:hover:text-white cursor-pointer"
                                >
                                    <svg x-show="!showNew" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                    </svg>
                                    <svg x-show="showNew" x-cloak class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                                    </svg>
                                </button>
                            </div>
                            @error('password')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Confirm New Password --}}
                        <div>
                            <label for="direct-confirm-password" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                {{ __('Sahkan Kata Laluan Baharu') }}
                            </label>
                            <div class="relative">
                                <input
                                    id="direct-confirm-password"
                                    :type="showConfirm ? 'text' : 'password'"
                                    wire:model="password_confirmation"
                                    autocomplete="new-password"
                                    class="w-full rounded-xl border border-slate-200 dark:border-[#304770] bg-white dark:bg-[#13233f] pl-4 pr-11 py-2.5 text-sm text-slate-900 dark:text-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                                />
                                <button
                                    type="button"
                                    @click="showConfirm = !showConfirm"
                                    aria-label="{{ __('Tunjuk atau sembunyikan pengesahan kata laluan') }}"
                                    class="absolute inset-y-0 right-0 px-3.5 flex items-center text-slate-400 hover:text-slate-700 dark:hover:text-white cursor-pointer"
                                >
                                    <svg x-show="!showConfirm" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                    </svg>
                                    <svg x-show="showConfirm" x-cloak class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div class="pt-2">
                            <button
                                type="submit"
                                wire:loading.attr="disabled"
                                class="rounded-xl bg-[#0b1b36] hover:bg-[#162d57] dark:bg-[#2563eb] dark:hover:bg-[#1d4ed8] px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition cursor-pointer disabled:opacity-50"
                            >
                                {{ __('Kemaskini Kata Laluan') }}
                            </button>
                        </div>
                    </div>
                </form>

            {{-- METHOD B: IDENTITY VERIFICATION VIA REAL OTP --}}
            @else
                <div class="max-w-2xl space-y-6">
                    <div class="space-y-6">
                        @if (! $otpVerified)
                            {{-- Step 1: Select Channel & Request OTP --}}
                            <div class="space-y-4">
                                <h2 class="text-base font-bold text-slate-900 dark:text-white">
                                    {{ __('Pilih Saluran Penghantaran Kod Pengesahan (OTP)') }}
                                </h2>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <label class="rounded-2xl border p-4 cursor-pointer transition {{ $otpChannel === 'email' ? 'border-blue-500 bg-blue-50/60 dark:bg-blue-950/35' : 'border-slate-200 dark:border-[#2a3f66] bg-white dark:bg-[#13233f]' }}">
                                        <div class="flex items-start gap-3">
                                            <input type="radio" wire:model.live="otpChannel" value="email" class="mt-1 text-blue-600" />
                                            <div>
                                                <p class="text-sm font-bold text-slate-900 dark:text-white">{{ __('E-mel Rasmi Berdaftar') }}</p>
                                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ $maskedEmail }}</p>
                                                @if ($mailDriver === 'log')
                                                    <span class="inline-block mt-2 text-[11px] font-medium text-amber-700 dark:text-amber-300">
                                                        {{ __('Mod log Laravel aktif (MAIL_MAILER=log)') }}
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                    </label>

                                    <label class="rounded-2xl border p-4 cursor-pointer transition {{ $otpChannel === 'sms' ? 'border-blue-500 bg-blue-50/60 dark:bg-blue-950/35' : 'border-slate-200 dark:border-[#2a3f66] bg-white dark:bg-[#13233f]' }}">
                                        <div class="flex items-start gap-3">
                                            <input type="radio" wire:model.live="otpChannel" value="sms" class="mt-1 text-blue-600" />
                                            <div>
                                                <p class="text-sm font-bold text-slate-900 dark:text-white">{{ __('Nombor Telefon (SMS)') }}</p>
                                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                                    {{ $hasPhone ? $maskedPhone : __('Tiada nombor telefon berdaftar') }}
                                                </p>
                                                <span class="inline-block mt-2 text-[11px] font-medium {{ $smsConfigured ? 'text-emerald-700 dark:text-emerald-300' : 'text-amber-700 dark:text-amber-300' }}">
                                                    {{ $smsConfigured ? __('Gerbang SMS dikonfigurasi') : __('Gerbang SMS belum dikonfigurasi') }}
                                                </span>
                                            </div>
                                        </div>
                                    </label>
                                </div>

                                @if ($otpChannel === 'sms' && ! $smsConfigured)
                                    <div class="rounded-xl bg-amber-50 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-700/70 px-4 py-3 text-xs font-medium text-amber-800 dark:text-amber-200">
                                        {{ $smsConfigNotice }}
                                    </div>
                                @endif

                                <div class="flex flex-wrap items-center gap-3">
                                    <button
                                        type="button"
                                        wire:click="sendVerificationCode"
                                        wire:loading.attr="disabled"
                                        class="rounded-xl bg-[#0b1b36] hover:bg-[#162d57] dark:bg-[#2563eb] dark:hover:bg-[#1d4ed8] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition cursor-pointer disabled:opacity-50"
                                    >
                                        <span wire:loading.remove wire:target="sendVerificationCode">
                                            {{ $otpSent ? __('Hantar Semula Kod OTP') : __('Hantar Kod Pengesahan') }}
                                        </span>
                                        <span wire:loading wire:target="sendVerificationCode">{{ __('Menghantar...') }}</span>
                                    </button>
                                    @if ($resendWait > 0)
                                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400">
                                            {{ __('Hantar semula dibenarkan dalam :seconds saat.', ['seconds' => $resendWait]) }}
                                        </span>
                                    @endif
                                </div>
                            </div>

                            {{-- Step 2: Enter 6-Digit OTP --}}
                            @if ($otpSent)
                                <form wire:submit="verifyOtp" class="pt-5 border-t border-slate-100 dark:border-[#223454] space-y-4">
                                    <div>
                                        <label for="otp-code-input" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                            {{ __('Masukkan Kod Pengesahan 6 Digit') }}
                                        </label>
                                        <input
                                            id="otp-code-input"
                                            type="text"
                                            inputmode="numeric"
                                            maxlength="6"
                                            wire:model="otpCode"
                                            placeholder="123456"
                                            class="w-full sm:w-64 rounded-xl border border-slate-200 dark:border-[#304770] bg-white dark:bg-[#13233f] px-4 py-2.5 text-center text-lg font-bold tracking-[0.35em] text-slate-900 dark:text-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                                        />
                                        @error('otpCode')
                                            <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                        @enderror
                                        <p class="mt-1.5 text-xs text-slate-500 dark:text-slate-400">
                                            {{ __('Kod OTP sah selama 5 minit. Maksimum 5 percubaan salah dibenarkan.') }}
                                        </p>
                                    </div>
                                    <button
                                        type="submit"
                                        wire:loading.attr="disabled"
                                        class="rounded-xl bg-[#1d4ed8] hover:bg-[#1e40af] px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition cursor-pointer"
                                    >
                                        {{ __('Sahkan Kod OTP') }}
                                    </button>
                                </form>
                            @endif
                        @else
                            {{-- Step 3: Verified -> Set New Password --}}
                            <form wire:submit="updatePasswordViaOtp" class="space-y-5">
                                <div class="rounded-xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-700 px-4 py-3 text-xs font-semibold text-emerald-800 dark:text-emerald-200">
                                    {{ __('Identiti telah disahkan. Lengkapkan kata laluan baharu anda di bawah.') }}
                                </div>

                                @error('password')
                                    <div class="rounded-xl bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-700/70 px-4 py-3 text-xs font-semibold text-rose-700 dark:text-rose-200 leading-relaxed">
                                        {{ $message }}
                                    </div>
                                @enderror

                                <div>
                                    <label for="otp-new-password" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                        {{ __('Kata Laluan Baharu') }}
                                    </label>
                                    <div class="relative">
                                        <input
                                            id="otp-new-password"
                                            :type="showNew ? 'text' : 'password'"
                                            wire:model="password"
                                            autocomplete="new-password"
                                            class="w-full rounded-xl border border-slate-200 dark:border-[#304770] bg-white dark:bg-[#13233f] pl-4 pr-11 py-2.5 text-sm text-slate-900 dark:text-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                                        />
                                        <button
                                            type="button"
                                            @click="showNew = !showNew"
                                            class="absolute inset-y-0 right-0 px-3.5 flex items-center text-slate-400 hover:text-slate-700 dark:hover:text-white cursor-pointer"
                                        >
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                            </svg>
                                        </button>
                                    </div>
                                    @error('password')
                                        <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label for="otp-confirm-password" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                        {{ __('Sahkan Kata Laluan Baharu') }}
                                    </label>
                                    <div class="relative">
                                        <input
                                            id="otp-confirm-password"
                                            :type="showConfirm ? 'text' : 'password'"
                                            wire:model="password_confirmation"
                                            autocomplete="new-password"
                                            class="w-full rounded-xl border border-slate-200 dark:border-[#304770] bg-white dark:bg-[#13233f] pl-4 pr-11 py-2.5 text-sm text-slate-900 dark:text-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                                        />
                                        <button
                                            type="button"
                                            @click="showConfirm = !showConfirm"
                                            class="absolute inset-y-0 right-0 px-3.5 flex items-center text-slate-400 hover:text-slate-700 dark:hover:text-white cursor-pointer"
                                        >
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                            </svg>
                                        </button>
                                    </div>
                                </div>

                                <button
                                    type="submit"
                                    wire:loading.attr="disabled"
                                    class="rounded-xl bg-[#0b1b36] hover:bg-[#162d57] dark:bg-[#2563eb] dark:hover:bg-[#1d4ed8] px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition cursor-pointer disabled:opacity-50"
                                >
                                    {{ __('Simpan Kata Laluan Baharu') }}
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
