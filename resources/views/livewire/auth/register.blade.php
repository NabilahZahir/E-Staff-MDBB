<?php

use App\Models\User;
use App\Models\Unit;
use App\Rules\StrongPassword;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('components.layouts.register')] class extends Component {
    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';
    public string $staff_id = '';
    public string $phone = '';
    public string $address = '';
    public string $designation = '';
    public string $role = 'staff';
    public string $admin_secret_code = '';
    public ?int $unit_id = null;

    public function mount(): void
    {
        $this->ensureDefaultUnitsExist();
        if (! $this->unit_id) {
            $this->unit_id = Unit::first()?->id;
        }
    }

    private function ensureDefaultUnitsExist(): void
    {
        if (Unit::count() === 0) {
            $units = [
                ['name' => 'Unit Teknologi Maklumat & ICT', 'code' => 'IT', 'description' => 'Sokongan perkakasan, rangkaian & sistem pejabat'],
                ['name' => 'Unit Pengurusan Sumber Manusia', 'code' => 'HR', 'description' => 'Pengurusan perkhidmatan, cuti & kebajikan staff'],
                ['name' => 'Unit Pentadbiran & Fasiliti', 'code' => 'PENTADBIRAN', 'description' => 'Penyelenggaraan dewan, bilik mesyuarat & logistik'],
                ['name' => 'Unit Kewangan & Akaun', 'code' => 'KEWANGAN', 'description' => 'Pengurusan bajet, tuntutan & akaun'],
                ['name' => 'Unit Operasi & Perkhidmatan', 'code' => 'OPERASI', 'description' => 'Operasi harian & khidmat pelanggan internal'],
            ];

            foreach ($units as $u) {
                Unit::create($u);
            }
        }
    }

    public function register(): void
    {
        $this->ensureDefaultUnitsExist();

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:' . User::class],
            'password' => ['required', 'string', 'confirmed', new StrongPassword()],
            'staff_id' => ['nullable', 'string', 'max:50'],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:500'],
            'designation' => ['nullable', 'string', 'max:100'],
            'role' => ['required', 'in:staff,admin'],
            'unit_id' => ['required', 'exists:units,id'],
        ];

        if ($this->role === 'admin') {
            $expectedKey = config('auth.admin_secret_key');
            if (! is_string($expectedKey) && ! app()->configurationIsCached()) {
                $expectedKey = env('ADMIN_SECRET_KEY');
            }

            if (! is_string($expectedKey) || trim($expectedKey) === '') {
                $this->addError('admin_secret_code', __('Pendaftaran pentadbir ditutup sementara kerana kod rahsia pentadbir belum dikonfigurasikan.'));

                return;
            }

            if (! hash_equals(trim($expectedKey), (string) $this->admin_secret_code)) {
                $this->addError('admin_secret_code', 'Kod Rahsia Pentadbir tidak sah! Sila dapatkan kod sah daripada pengurusan pejabat.');

                return;
            }
        }

        $validated = $this->validate($rules, [
            'password.required' => __('Kata laluan wajib diisi.'),
            'password.confirmed' => __('Pengesahan kata laluan tidak sepadan.'),
        ]);

        $unit = Unit::find($validated['unit_id']);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'staff_id' => $validated['staff_id'] ?: 'STF-' . str_pad((string)(User::count() + 1), 4, '0', STR_PAD_LEFT),
            'department' => $unit?->name,
            'unit_id' => $validated['unit_id'],
            'phone' => $validated['phone'],
            'address' => $validated['address'],
            'designation' => $validated['designation'] ?: ($validated['role'] === 'admin' ? 'Pentadbir Utama' : 'Pegawai Pentadbiran'),
            'leave_balance' => 25,
            'must_change_password' => false,
        ]);

        event(new Registered($user));

        Auth::login($user);

        $this->redirect(route('dashboard', absolute: false), navigate: true);
    }

    public function with(): array
    {
        return [
            'units' => Unit::all(),
        ];
    }
}; ?>

<div class="w-full space-y-6">
    {{-- Page Title & Subtitle Centered Above Card --}}
    <div class="text-center space-y-2 px-2">
        <h1 class="text-2xl sm:text-[32px] font-extrabold text-[#0b1b36] tracking-tight leading-tight">
            Pendaftaran Akaun Pengguna
        </h1>
    </div>

    {{-- Main White Card --}}
    <div class="w-full rounded-[24px] bg-white border border-slate-100 shadow-[0_20px_55px_-18px_rgba(15,23,42,0.12)] p-5 sm:p-8 space-y-6">
        <x-auth-session-status class="text-center text-xs text-emerald-600 font-semibold" :status="session('status')" />

        <form wire:submit="register" class="space-y-6">
            {{-- SECTION 1: PILIH PERANAN AKAUN (ROLE) --}}
            <div class="space-y-4">
                <div class="rounded-xl bg-[#e7f0fb] px-4 py-2.5 text-sm font-bold text-[#0b1b36]">
                    Pilih Peranan Akaun (Role)
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    {{-- Staf Card --}}
                    <label
                        class="flex items-center gap-3.5 rounded-2xl border px-4 py-3.5 cursor-pointer transition-all {{ $role === 'staff' ? 'border-[#2563eb] bg-[#edf4fe] shadow-2xs' : 'border-slate-200 bg-white hover:border-slate-300' }}"
                    >
                        <input
                            type="radio"
                            wire:model.live="role"
                            value="staff"
                            class="w-4 h-4 text-[#1d4ed8] border-slate-300 focus:ring-blue-500 cursor-pointer shrink-0"
                        />
                        <div class="leading-tight">
                            <span class="block text-sm font-bold text-[#0b1b36]">Staf</span>
                            <span class="block text-xs text-slate-500 mt-0.5">Pengguna Staf MDBB</span>
                        </div>
                    </label>

                    {{-- Pentadbir (Admin) Card --}}
                    <label
                        class="flex items-center gap-3.5 rounded-2xl border px-4 py-3.5 cursor-pointer transition-all {{ $role === 'admin' ? 'border-[#2563eb] bg-[#edf4fe] shadow-2xs' : 'border-slate-200 bg-white hover:border-slate-300' }}"
                    >
                        <input
                            type="radio"
                            wire:model.live="role"
                            value="admin"
                            class="w-4 h-4 text-[#1d4ed8] border-slate-300 focus:ring-blue-500 cursor-pointer shrink-0"
                        />
                        <div class="leading-tight">
                            <span class="block text-sm font-bold text-[#0b1b36]">Pentadbir (Admin)</span>
                            <span class="block text-xs text-slate-500 mt-0.5">Pengurusan Sistem</span>
                        </div>
                    </label>
                </div>
                @error('role')
                    <p class="text-xs text-rose-600 font-semibold">{{ $message }}</p>
                @enderror

                @if($role === 'admin')
                    <div class="space-y-1.5 pt-1">
                        <label for="admin_secret_code" class="block text-xs sm:text-[13px] font-bold text-[#0b1b36]">
                            Kod Rahsia Pentadbir (Admin Secret Key) <span class="text-rose-500">*</span>
                        </label>
                        <input
                            id="admin_secret_code"
                            type="password"
                            wire:model="admin_secret_code"
                            placeholder="Masukkan Kod Rahsia Pentadbir"
                            class="w-full rounded-full border {{ $errors->has('admin_secret_code') ? 'border-rose-400 ring-1 ring-rose-400/40' : 'border-slate-200' }} bg-[#f8fafc] focus:bg-white px-4 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:border-blue-600 focus:ring-2 focus:ring-blue-500/15 focus:outline-hidden transition"
                        />
                        @error('admin_secret_code')
                            <p class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                @endif
            </div>

            {{-- SECTION 2: MAKLUMAT PERIBADI --}}
            <div class="space-y-4">
                <div class="rounded-xl bg-[#e7f0fb] px-4 py-2.5 text-sm font-bold text-[#0b1b36]">
                    Maklumat Peribadi
                </div>

                {{-- Nama Penuh --}}
                <div>
                    <label for="name" class="block text-xs sm:text-[13px] font-bold text-[#0b1b36] mb-1.5">
                        Nama Penuh <span class="text-rose-500">*</span>
                    </label>
                    <input
                        id="name"
                        type="text"
                        wire:model="name"
                        name="name"
                        required
                        autofocus
                        placeholder="Contoh: Ahmad Zaki bin Ramli"
                        class="w-full rounded-full border {{ $errors->has('name') ? 'border-rose-400' : 'border-slate-200' }} bg-[#f8fafc] focus:bg-white px-4 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:border-blue-600 focus:ring-2 focus:ring-blue-500/15 focus:outline-hidden transition"
                    />
                    @error('name')
                        <p class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{--E-mel --}}
                <div>
                    <label for="email" class="block text-xs sm:text-[13px] font-bold text-[#0b1b36] mb-1.5">
                        E-mel <span class="text-rose-500">*</span>
                    </label>
                    <input
                        id="email"
                        type="email"
                        wire:model="email"
                        name="email"
                        required
                        placeholder="nama@gov.my / emel@syarikat.com"
                        class="w-full rounded-full border {{ $errors->has('email') ? 'border-rose-400' : 'border-slate-200' }} bg-[#f8fafc] focus:bg-white px-4 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:border-blue-600 focus:ring-2 focus:ring-blue-500/15 focus:outline-hidden transition"
                    />
                    @error('email')
                        <p class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- No. Staf & No. Telefon --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="staff_id" class="block text-xs sm:text-[13px] font-bold text-[#0b1b36] mb-1.5">
                            No. Staf <span class="text-rose-500">*</span>
                        </label>
                        <input
                            id="staff_id"
                            type="text"
                            wire:model="staff_id"
                            placeholder="Contoh: STF-2026-088"
                            class="w-full rounded-full border {{ $errors->has('staff_id') ? 'border-rose-400' : 'border-slate-200' }} bg-[#f8fafc] focus:bg-white px-4 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:border-blue-600 focus:ring-2 focus:ring-blue-500/15 focus:outline-hidden transition"
                        />
                        @error('staff_id')
                            <p class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="phone" class="block text-xs sm:text-[13px] font-bold text-[#0b1b36] mb-1.5">
                            No. Telefon <span class="text-rose-500">*</span>
                        </label>
                        <input
                            id="phone"
                            type="text"
                            wire:model="phone"
                            placeholder="Contoh: 012-3456789"
                            class="w-full rounded-full border {{ $errors->has('phone') ? 'border-rose-400' : 'border-slate-200' }} bg-[#f8fafc] focus:bg-white px-4 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:border-blue-600 focus:ring-2 focus:ring-blue-500/15 focus:outline-hidden transition"
                        />
                        @error('phone')
                            <p class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Unit / Jabatan & Program / Pentadbiran --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="unit_id" class="block text-xs sm:text-[13px] font-bold text-[#0b1b36] mb-1.5">
                            Unit / Jabatan <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <select
                                id="unit_id"
                                wire:model="unit_id"
                                class="w-full appearance-none rounded-full border {{ $errors->has('unit_id') ? 'border-rose-400' : 'border-slate-200' }} bg-[#f8fafc] focus:bg-white pl-4 pr-10 py-2.5 text-sm text-slate-800 focus:border-blue-600 focus:ring-2 focus:ring-blue-500/15 focus:outline-hidden transition cursor-pointer"
                            >
                                <option value="">Pilih Unit / Jabatan</option>
                                @foreach($units as $unit)
                                    <option value="{{ $unit->id }}">{{ $unit->name }} ({{ $unit->code }})</option>
                                @endforeach
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-4 text-slate-500">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                </svg>
                            </div>
                        </div>
                        @error('unit_id')
                            <p class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="designation" class="block text-xs sm:text-[13px] font-bold text-[#0b1b36] mb-1.5">
                            Program / Pentadbiran
                        </label>
                        <input
                            id="designation"
                            type="text"
                            wire:model="designation"
                            placeholder="Contoh: Program Pentadbiran"
                            class="w-full rounded-full border {{ $errors->has('designation') ? 'border-rose-400' : 'border-slate-200' }} bg-[#f8fafc] focus:bg-white px-4 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:border-blue-600 focus:ring-2 focus:ring-blue-500/15 focus:outline-hidden transition"
                        />
                        @error('designation')
                            <p class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Alamat--}}
                <div>
                    <label for="address" class="block text-xs sm:text-[13px] font-bold text-[#0b1b36] mb-1.5">
                        Alamat <span class="text-rose-500">*</span>
                    </label>
                    <textarea
                        id="address"
                        wire:model="address"
                        rows="2"
                        placeholder="Contoh: No 12, Jalan Presint 11, 62000 Putrajaya"
                        class="w-full rounded-2xl border {{ $errors->has('address') ? 'border-rose-400' : 'border-slate-200' }} bg-[#f8fafc] focus:bg-white px-4 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:border-blue-600 focus:ring-2 focus:ring-blue-500/15 focus:outline-hidden transition"
                    ></textarea>
                    @error('address')
                        <p class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>


            <div class="space-y-4" x-data="{ showPw: false, showConfirmPw: false }">
                @error('password')
                    <div class="rounded-2xl bg-rose-50 border border-rose-200 px-4 py-3 text-xs font-semibold text-rose-700 leading-relaxed">
                        {{ $message }}
                    </div>
                @enderror

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="password" class="block text-xs sm:text-[13px] font-bold text-[#0b1b36] mb-1.5">
                            Kata Laluan <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <input
                                id="password"
                                :type="showPw ? 'text' : 'password'"
                                wire:model="password"
                                name="password"
                                required
                                autocomplete="new-password"
                                placeholder="Masukkan kata laluan"
                                class="w-full rounded-full border {{ $errors->has('password') ? 'border-rose-400 ring-1 ring-rose-400/30' : 'border-slate-200' }} bg-[#f8fafc] focus:bg-white pl-4 pr-11 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:border-blue-600 focus:ring-2 focus:ring-blue-500/15 focus:outline-hidden transition"
                            />
                            <button
                                type="button"
                                @click="showPw = !showPw"
                                aria-label="Tunjuk atau sembunyi kata laluan"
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

                    <div>
                        <label for="password_confirmation" class="block text-xs sm:text-[13px] font-bold text-[#0b1b36] mb-1.5">
                            Ulang Kata Laluan <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <input
                                id="password_confirmation"
                                :type="showConfirmPw ? 'text' : 'password'"
                                wire:model="password_confirmation"
                                name="password_confirmation"
                                required
                                autocomplete="new-password"
                                placeholder="Ulang semula kata laluan"
                                class="w-full rounded-full border {{ $errors->has('password_confirmation') || $errors->has('password') ? 'border-rose-400' : 'border-slate-200' }} bg-[#f8fafc] focus:bg-white pl-4 pr-11 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:border-blue-600 focus:ring-2 focus:ring-blue-500/15 focus:outline-hidden transition"
                            />
                            <button
                                type="button"
                                @click="showConfirmPw = !showConfirmPw"
                                aria-label="Tunjuk atau sembunyi pengesahan kata laluan"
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
                        @error('password_confirmation')
                            <p class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            {{-- Primary Gradient Pill Button --}}
            <div class="pt-1">
                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    class="w-full py-3.5 px-6 rounded-full bg-gradient-to-r from-[#0645a8] via-[#0454cc] to-[#063f9e] hover:brightness-110 active:scale-[0.99] text-white font-bold text-sm shadow-md shadow-blue-900/20 transition-all cursor-pointer disabled:opacity-60"
                >
                    <span wire:loading.remove wire:target="register">
                        Daftar Sebagai {{ $role === 'admin' ? 'Pentadbir' : 'Staf' }}
                    </span>
                    <span wire:loading wire:target="register">
                        Mendaftarkan Akaun...
                    </span>
                </button>
            </div>

            {{-- Footer Login Prompt --}}
            <div class="text-center text-xs sm:text-sm text-slate-600 pt-1">
                Sudah mempunyai akaun?
                <a href="{{ route('login') }}" wire:navigate class="font-bold text-[#0645a8] hover:underline ml-1">
                    Log Masuk
                </a>
            </div>
        </form>
    </div>
</div>
