<?php

use App\Models\Unit;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;
use Livewire\WithFileUploads;

new #[Layout('components.layouts.staff-dashboard')] #[Title('Kemaskini Maklumat Profil')] class extends Component {
    use WithFileUploads;

    public string $name = '';

    public string $staff_id = '';

    public string $email = '';

    public string $phone = '';

    public ?int $unit_id = null;

    public string $department = '';

    public string $designation = '';

    public $photo = null;

    public string $successMessage = '';

    public string $errorMessage = '';

    /**
     * Pre-fill the authenticated user's profile values.
     */
    public function mount(): void
    {
        $this->fillFromAuthenticatedUser();
    }

    /**
     * Populate form properties directly from the authenticated user record.
     */
    protected function fillFromAuthenticatedUser(): void
    {
        $user = Auth::user()->fresh(['unit']);
        $this->name = (string) ($user->name ?? '');
        $this->staff_id = (string) ($user->staff_id ?? '');
        $this->email = (string) ($user->email ?? '');
        $this->phone = (string) ($user->phone ?? '');
        $this->unit_id = $user->unit_id;
        $this->department = (string) ($user->unit?->name ?? $user->department ?? '');
        $this->designation = (string) ($user->designation ?? '');
    }

    /**
     * Validate an uploaded profile picture immediately for live preview.
     */
    public function updatedPhoto(): void
    {
        $this->successMessage = '';
        $this->errorMessage = '';

        try {
            $this->validate([
                'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            ], [
                'photo.required' => __('Sila pilih fail gambar.'),
                'photo.image' => __('Fail yang dimuat naik mestilah gambar yang sah.'),
                'photo.mimes' => __('Format gambar yang dibenarkan hanyalah JPG, JPEG, PNG atau WEBP.'),
                'photo.max' => __('Saiz gambar profil tidak boleh melebihi 2MB.'),
            ]);
        } catch (ValidationException $e) {
            $this->photo = null;

            throw $e;
        }
    }

    /**
     * Discard unsaved changes and restore values from the database.
     */
    public function cancelChanges(): void
    {
        $this->photo = null;
        $this->resetValidation();
        $this->successMessage = '';
        $this->errorMessage = '';
        $this->fillFromAuthenticatedUser();
    }

    /**
     * Validate and persist profile updates and optional uploaded profile photo.
     */
    public function saveProfile(): void
    {
        $this->successMessage = '';
        $this->errorMessage = '';

        $user = Auth::user();

        $rules = [
            'name' => ['required', 'string', 'min:3', 'max:255'],
            'staff_id' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique(User::class, 'staff_id')->ignore($user->id),
            ],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique(User::class, 'email')->ignore($user->id),
            ],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{7,20}$/'],
            'department' => ['nullable', 'string', 'max:255'],
            'designation' => ['nullable', 'string', 'max:255'],
        ];

        if ($this->photo) {
            $rules['photo'] = ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'];
        }

        $validated = $this->validate($rules, [
            'name.required' => __('Nama penuh wajib diisi.'),
            'staff_id.unique' => __('No. Staf / ID Pekerja ini telah digunakan oleh pengguna lain.'),
            'email.required' => __('Alamat e-mel rasmi wajib diisi.'),
            'email.email' => __('Format alamat e-mel tidak sah.'),
            'email.unique' => __('Alamat e-mel ini telah digunakan oleh pengguna lain.'),
            'phone.regex' => __('Format nombor telefon tidak sah.'),
            'photo.image' => __('Fail yang dimuat naik mestilah gambar yang sah.'),
            'photo.mimes' => __('Format gambar yang dibenarkan hanyalah JPG, JPEG, PNG atau WEBP.'),
            'photo.max' => __('Saiz gambar profil tidak boleh melebihi 2MB.'),
        ]);

        $emailChanged = $validated['email'] !== $user->email;
        $matchedUnit = filled($validated['department'] ?? null)
            ? Unit::where('name', $validated['department'])->first()
            : null;

        $attributes = [
            'name' => $validated['name'],
            'staff_id' => filled($validated['staff_id'] ?? null) ? $validated['staff_id'] : null,
            'email' => $validated['email'],
            'phone' => filled($validated['phone'] ?? null) ? $validated['phone'] : null,
            'department' => filled($validated['department'] ?? null) ? $validated['department'] : null,
            'unit_id' => $matchedUnit?->id,
            'designation' => filled($validated['designation'] ?? null) ? $validated['designation'] : null,
        ];

        if ($emailChanged) {
            $attributes['email_verified_at'] = null;
        }

        if ($this->photo) {
            $newPhotoPath = $this->photo->store('profile-photos', 'public');
            if ($user->profile_photo_path && Storage::disk('public')->exists($user->profile_photo_path)) {
                Storage::disk('public')->delete($user->profile_photo_path);
            }
            $attributes['profile_photo_path'] = $newPhotoPath;
        }

        $user->forceFill($attributes)->save();

        $this->photo = null;
        $this->fillFromAuthenticatedUser();
        $this->successMessage = __('Maklumat profil dan gambar berjaya dikemaskini.');
        $this->dispatch('profile-photo-updated');
    }

    /**
     * Build template data including predefined Unit / Jabatan and Jawatan & Gred options.
     *
     * @return array<string, mixed>
     */
    public function with(): array
    {
        $user = Auth::user()->loadMissing('unit');

        $unitNames = Unit::orderBy('name')->pluck('name')->all();
        $defaultUnits = [
            'Unit Teknologi Maklumat & ICT',
            'Bahagian Teknologi Maklumat',
            'Bahagian Pentadbiran Utama',
            'Bahagian Sumber Manusia',
            'Bahagian Kewangan & Akaun',
            'Bahagian Pengurusan Fasiliti',
            'Bahagian Undang-Undang',
        ];
        $unitOptions = array_values(array_unique(array_filter(array_merge(
            $unitNames,
            $defaultUnits,
            [$this->department]
        ))));

        $designationOptions = array_values(array_unique(array_filter([
            'Pegawai Pentadbiran N41',
            'Pegawai Teknologi Maklumat F41',
            'Penolong Pegawai Akaun W29',
            'Pegawai Sumber Manusia N48',
            'Pegawai Undang-Undang L44',
            'Setiausaha Bahagian N54',
            'Pembantu Tadbir (P/O) N19',
            'Pegawai Tadbir N44',
            $this->designation,
        ])));

        $photoPreviewUrl = null;
        if ($this->photo && method_exists($this->photo, 'temporaryUrl')) {
            try {
                $photoPreviewUrl = $this->photo->temporaryUrl();
            } catch (\Throwable) {
                $photoPreviewUrl = null;
            }
        }

        return [
            'user' => $user,
            'unitOptions' => $unitOptions,
            'designationOptions' => $designationOptions,
            'photoPreviewUrl' => $photoPreviewUrl,
        ];
    }
}; ?>

<div class="relative min-h-screen w-full overflow-x-hidden bg-gradient-to-br from-[#f4f8ff] via-[#f8fafc] to-[#eef5ff] dark:from-[#071021] dark:via-[#0b172c] dark:to-[#0d1f3c] text-slate-900 dark:text-slate-100 transition-colors duration-200">
    <div class="relative z-10 w-full px-5 sm:px-8 lg:px-10 py-6 sm:py-8 space-y-6">
        {{-- Back Navigation & Page Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-4">
                <a
                    href="{{ route('settings.password') }}"
                    wire:navigate
                    class="inline-flex items-center gap-2 rounded-xl bg-white dark:bg-[#13233f] border border-slate-200 dark:border-[#2a3f66] hover:border-blue-400 dark:hover:border-blue-400 px-3.5 py-2 text-xs sm:text-sm font-semibold text-slate-700 dark:text-slate-200 shadow-2xs transition cursor-pointer"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                    </svg>
                    <span>{{ __('Kembali') }}</span>
                </a>
                <div>
                    <h1 class="text-2xl sm:text-[26px] font-bold tracking-tight text-slate-900 dark:text-white leading-tight">
                        {{ __('Kemaskini Maklumat Profil') }}
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-400 mt-0.5">
                        {{ __('Urus gambar profil dan maklumat perkhidmatan rasmi anda.') }}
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
            <div class="rounded-xl bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-700/70 px-4 py-3 text-sm font-medium text-rose-800 dark:text-rose-200">
                {{ $errorMessage }}
            </div>
        @endif

        <form wire:submit="saveProfile" class="w-full grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
            {{-- Left Column: Profile Photo Upload --}}
            <div class="xl:col-span-4 rounded-3xl bg-white/95 dark:bg-[#0e1b33]/95 backdrop-blur-md border border-slate-200/80 dark:border-[#2b3f66] shadow-[0_14px_35px_-16px_rgba(15,23,42,0.14)] p-6 sm:p-7 flex flex-col items-center text-center">
                <div class="w-40 h-40 rounded-full overflow-hidden bg-gradient-to-br from-blue-50 to-slate-100 dark:from-[#1d3156] dark:to-[#0e1b33] border-4 border-blue-200 dark:border-[#3c598a] shadow-md flex items-center justify-center">
                    @if ($photoPreviewUrl)
                        <img src="{{ $photoPreviewUrl }}" alt="{{ __('Pratonton gambar profil') }}" class="w-full h-full object-cover" />
                    @elseif ($user->profile_photo_url)
                        <img src="{{ $user->profile_photo_url }}" alt="{{ $user->name }}" class="w-full h-full object-cover" />
                    @else
                        <span class="text-4xl font-extrabold text-blue-800 dark:text-white">{{ $user->initials() ?: 'ST' }}</span>
                    @endif
                </div>

                <h2 class="mt-4 text-lg font-bold text-slate-900 dark:text-white">{{ $user->name }}</h2>
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mt-0.5">{{ $user->staff_id ?: '-' }}</p>

                <div class="mt-5 w-full space-y-3">
                    <label
                        for="account-profile-photo"
                        class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-[#1d4ed8] hover:bg-[#1e40af] text-white px-4 py-2.5 text-sm font-semibold shadow-sm transition cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5" />
                        </svg>
                        <span>{{ __('Muat Naik Gambar') }}</span>
                    </label>
                    <input
                        id="account-profile-photo"
                        type="file"
                        wire:model="photo"
                        accept="image/jpeg,image/png,image/webp"
                        class="sr-only"
                    />
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">
                        {{ __('Format disokong: JPG, JPEG, PNG, WEBP. Maksimum 2MB.') }}
                    </p>

                    <div wire:loading wire:target="photo" class="text-xs font-medium text-blue-600 dark:text-blue-300">
                        {{ __('Menyediakan pratonton gambar...') }}
                    </div>

                    @if ($photo && ! $errors->has('photo'))
                        <p class="text-xs font-semibold text-emerald-700 dark:text-emerald-300">
                            {{ __('Pratonton baharu sedia disimpan bersama profil.') }}
                        </p>
                    @endif

                    @error('photo')
                        <p class="text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Right Column: 6-Field Form --}}
            <div class="xl:col-span-8 rounded-3xl bg-white/95 dark:bg-[#0e1b33]/95 backdrop-blur-md border border-slate-200/80 dark:border-[#2b3f66] shadow-[0_14px_35px_-16px_rgba(15,23,42,0.14)] p-6 sm:p-8 space-y-6">
                <div class="border-b border-slate-100 dark:border-[#223454] pb-4">
                    <h2 class="text-lg font-bold text-slate-900 dark:text-white">{{ __('Maklumat Peribadi & Perkhidmatan') }}</h2>
                    <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">{{ __('Pastikan semua maklumat rasmi sentiasa tepat dan terkini.') }}</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    {{-- Nama Penuh --}}
                    <div>
                        <label for="edit-name" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            {{ __('Nama Penuh') }}
                        </label>
                        <input
                            id="edit-name"
                            type="text"
                            wire:model="name"
                            class="w-full rounded-xl border border-slate-200 dark:border-[#304770] bg-white dark:bg-[#13233f] px-4 py-2.5 text-sm text-slate-900 dark:text-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                        />
                        @error('name')
                            <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- No. Staf / ID Pekerja --}}
                    <div>
                        <label for="edit-staff-id" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            {{ __('No. Staf / ID Pekerja') }}
                        </label>
                        <input
                            id="edit-staff-id"
                            type="text"
                            wire:model="staff_id"
                            class="w-full rounded-xl border border-slate-200 dark:border-[#304770] bg-white dark:bg-[#13233f] px-4 py-2.5 text-sm text-slate-900 dark:text-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                        />
                        @error('staff_id')
                            <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Alamat E-mel Rasmi --}}
                    <div>
                        <label for="edit-email" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            {{ __('Alamat E-mel Rasmi') }}
                        </label>
                        <input
                            id="edit-email"
                            type="email"
                            wire:model="email"
                            class="w-full rounded-xl border border-slate-200 dark:border-[#304770] bg-white dark:bg-[#13233f] px-4 py-2.5 text-sm text-slate-900 dark:text-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                        />
                        @error('email')
                            <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- No. Telefon --}}
                    <div>
                        <label for="edit-phone" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            {{ __('No. Telefon') }}
                        </label>
                        <input
                            id="edit-phone"
                            type="text"
                            wire:model="phone"
                            placeholder="012-3456789"
                            class="w-full rounded-xl border border-slate-200 dark:border-[#304770] bg-white dark:bg-[#13233f] px-4 py-2.5 text-sm text-slate-900 dark:text-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                        />
                        @error('phone')
                            <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Unit / Jabatan --}}
                    <div>
                        <label for="edit-department" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            {{ __('Unit / Jabatan') }}
                        </label>
                        <select
                            id="edit-department"
                            wire:model="department"
                            class="w-full rounded-xl border border-slate-200 dark:border-[#304770] bg-white dark:bg-[#13233f] px-4 py-2.5 text-sm text-slate-900 dark:text-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                        >
                            @foreach ($unitOptions as $unitName)
                                <option value="{{ $unitName }}">{{ $unitName }}</option>
                            @endforeach
                        </select>
                        @error('department')
                            <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Jawatan & Gred --}}
                    <div>
                        <label for="edit-designation" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            {{ __('Jawatan & Gred') }}
                        </label>
                        <select
                            id="edit-designation"
                            wire:model="designation"
                            class="w-full rounded-xl border border-slate-200 dark:border-[#304770] bg-white dark:bg-[#13233f] px-4 py-2.5 text-sm text-slate-900 dark:text-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                        >
                            @foreach ($designationOptions as $designationOption)
                                <option value="{{ $designationOption }}">{{ $designationOption }}</option>
                            @endforeach
                        </select>
                        @error('designation')
                            <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Form Actions --}}
                <div class="pt-4 border-t border-slate-100 dark:border-[#223454] flex flex-wrap items-center justify-end gap-3">
                    <button
                        type="button"
                        wire:click="cancelChanges"
                        wire:loading.attr="disabled"
                        class="rounded-xl border border-slate-200 dark:border-[#324a74] bg-white dark:bg-[#14233e] hover:bg-slate-50 dark:hover:bg-[#1c3054] px-5 py-2.5 text-sm font-semibold text-slate-700 dark:text-slate-200 transition cursor-pointer"
                    >
                        {{ __('Batal') }}
                    </button>
                    <button
                        type="submit"
                        wire:loading.attr="disabled"
                        class="rounded-xl bg-[#0b1b36] hover:bg-[#162d57] dark:bg-[#2563eb] dark:hover:bg-[#1d4ed8] px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition cursor-pointer disabled:opacity-60"
                    >
                        <span wire:loading.remove wire:target="saveProfile">{{ __('Simpan Perubahan') }}</span>
                        <span wire:loading wire:target="saveProfile">{{ __('Menyimpan...') }}</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
