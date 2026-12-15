<?php

use function Livewire\Volt\layout;
use Livewire\Volt\Component;

layout('components.layouts.app');
use App\Models\User;
use App\Models\Unit;
use App\Models\LeaveRequest;
use App\Models\MedicalCertificate;
use App\Rules\StrongPassword;
use Illuminate\Support\Facades\Hash;

new class extends Component {
    public $search = '';
    public $unit_filter = 'all';
    public $status_filter = 'all';

    // Form fields
    public $editing_id = null;
    public $name = '';
    public $email = '';
    public $password = '';
    public $staff_id = '';
    public $unit_id = null;
    public $department = '';
    public $designation = '';
    public $phone = '';
    public $address = '';
    public $role = 'staff';
    public $leave_balance = 25;
    public $is_active = true;

    public $showStaffModal = false;
    public $showRecordsModal = false;
    public $selectedStaffForRecords = null;

    public $successMessage = '';

    protected function rules()
    {
        return [
            'name' => 'required|string|min:3',
            'email' => 'required|email|unique:users,email,' . ($this->editing_id ?? 'NULL'),
            'password' => $this->editing_id
                ? ['nullable', 'string', new StrongPassword()]
                : ['required', 'string', new StrongPassword()],
            'staff_id' => 'required|string|unique:users,staff_id,' . ($this->editing_id ?? 'NULL'),
            'unit_id' => 'nullable|exists:units,id',
            'designation' => 'required|string',
            'phone' => 'nullable|string',
            'address' => 'nullable|string',
            'role' => 'required|in:staff,admin',
            'leave_balance' => 'required|integer|min:0',
        ];
    }

    public function openCreateModal()
    {
        $this->reset(['editing_id', 'name', 'email', 'password', 'staff_id', 'designation', 'phone', 'address']);
        $this->role = 'staff';
        $this->unit_id = Unit::first()?->id;
        $this->leave_balance = 25;
        $this->is_active = true;
        $this->showStaffModal = true;
    }

    public function editStaff($id)
    {
        $staff = User::findOrFail($id);
        $this->editing_id = $staff->id;
        $this->name = $staff->name;
        $this->email = $staff->email;
        $this->staff_id = $staff->staff_id;
        $this->unit_id = $staff->unit_id;
        $this->department = $staff->department;
        $this->designation = $staff->designation;
        $this->phone = $staff->phone;
        $this->address = $staff->address ?? '';
        $this->role = $staff->role;
        $this->leave_balance = $staff->leave_balance;
        $this->is_active = $staff->is_active;
        $this->password = '';
        $this->showStaffModal = true;
    }

    public function toggleUserRole(int $userId)
    {
        $user = User::findOrFail($userId);

        // Prevent self demotion if only 1 admin left
        if ($user->id === auth()->id() && User::where('role', 'admin')->count() <= 1) {
            $this->successMessage = '⚠️ Anda tidak boleh menukar peranan sendiri kerana anda satu-satunya Pentadbir (Admin) aktif.';
            return;
        }

        $newRole = $user->role === 'admin' ? 'staff' : 'admin';
        $user->update(['role' => $newRole]);

        $roleTitle = $newRole === 'admin' ? 'Pentadbir (Admin)' : 'Staff Biasa';
        $this->successMessage = "Peranan akaun bagi {$user->name} telah berjaya ditukar kepada '{$roleTitle}'.";
    }

    public function toggleActiveStatus(int $userId)
    {
        $user = User::findOrFail($userId);

        if ($user->id === auth()->id()) {
            $this->successMessage = '⚠️ Anda tidak boleh menyahaktifkan akaun sendiri.';
            return;
        }

        $user->is_active = ! $user->is_active;
        $user->save();

        $statusStr = $user->is_active ? 'diaktifkan semula' : 'dinyahaktifkan';
        $this->successMessage = "Akaun {$user->name} telah {$statusStr}. Rekod cuti lama kekal terpelihara.";
    }

    public function saveStaff()
    {
        $this->validate();

        $unit = Unit::find($this->unit_id);

        $data = [
            'name' => $this->name,
            'email' => $this->email,
            'staff_id' => $this->staff_id,
            'unit_id' => $this->unit_id ?: null,
            'department' => $unit?->name ?? $this->department,
            'designation' => $this->designation,
            'phone' => $this->phone,
            'address' => $this->address,
            'role' => $this->role,
            'leave_balance' => $this->leave_balance,
        ];

        if (filled($this->password)) {
            $data['password'] = Hash::make($this->password);
        }

        if ($this->editing_id) {
            $user = User::findOrFail($this->editing_id);
            $user->update($data);
            $this->successMessage = "Maklumat kakitangan '{$user->name}' berjaya dikemaskini.";
        } else {
            if (empty($data['password'])) {
                $this->addError('password', __('Kata laluan keselamatan wajib diisi bagi kakitangan baharu.'));

                return;
            }
            $data['is_active'] = true;
            $data['must_change_password'] = true;

            $user = User::create($data);

            // Initialize leave balances for current year
            $year = (int) date('Y');
            $leaveTypes = \App\Models\LeaveType::where('is_active', true)->get();
            foreach ($leaveTypes as $type) {
                \App\Models\LeaveBalance::firstOrCreate(
                    [
                        'user_id' => $user->id,
                        'leave_type_id' => $type->id,
                        'year' => $year,
                    ],
                    [
                        'entitlement' => $type->code === 'CR' ? $this->leave_balance : $type->days_allowed,
                        'brought_forward' => 0,
                        'used' => 0,
                        'notes' => 'Kelayakan awal pendaftaran sistem MDBB.',
                    ]
                );
            }

            $this->successMessage = "Kakitangan baharu '{$user->name}' berjaya didaftarkan dengan kata laluan sementara.";
        }

        $this->showStaffModal = false;
    }

    public function viewRecords($id)
    {
        $this->selectedStaffForRecords = User::with(['leaveRequests', 'medicalCertificates', 'unit', 'leaveBalances.leaveType'])->findOrFail($id);
        $this->showRecordsModal = true;
    }

    public function with(): array
    {
        $query = User::with('unit');

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('name', 'like', '%' . $this->search . '%')
                  ->orWhere('email', 'like', '%' . $this->search . '%')
                  ->orWhere('staff_id', 'like', '%' . $this->search . '%')
                  ->orWhere('designation', 'like', '%' . $this->search . '%')
                  ->orWhere('phone', 'like', '%' . $this->search . '%');
            });
        }

        if ($this->unit_filter !== 'all') {
            $query->where('unit_id', $this->unit_filter);
        }

        if ($this->status_filter !== 'all') {
            $query->where('is_active', $this->status_filter === 'active');
        }

        return [
            'staffList' => $query->orderBy('name')->get(),
            'units' => Unit::all(),
            'totalUsers' => User::count(),
            'activeUsersCount' => User::where('is_active', true)->count(),
            'inactiveUsersCount' => User::where('is_active', false)->count(),
            'adminUsersCount' => User::where('role', 'admin')->count(),
            'staffUsersCount' => User::where('role', 'staff')->count(),
        ];
    }
}; ?>

<div class="p-6 space-y-8">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-zinc-900 dark:text-white flex items-center gap-2">
                <span>👥</span> Pengurusan Kakitangan & Peranan Akaun (Role Control)
            </h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-0.5">
                Lihat senarai maklumat lengkap kakitangan, alamat rumah, e-mel, telefon, jawatan, dan kawal peranan akaun (Admin / Staff).
            </p>
        </div>
        <button wire:click="openCreateModal" class="px-5 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-600 text-white font-bold text-sm shadow-md transition-all flex items-center gap-2">
            <span>➕</span> Tambah Kakitangan Baharu
        </button>
    </div>

    @if($successMessage)
        <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-sm font-semibold flex justify-between items-center">
            <span>✅ {{ $successMessage }}</span>
            <button wire:click="$set('successMessage', '')" class="text-emerald-700 hover:underline text-xs font-bold">✕ Tutup</button>
        </div>
    @endif

    <!-- Statistics Summary Bar -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="p-5 rounded-2xl bg-white dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 shadow-sm flex justify-between items-center">
            <div>
                <span class="text-xs font-extrabold uppercase text-zinc-400">Jumlah Kakitangan</span>
                <p class="text-3xl font-black text-zinc-900 dark:text-white mt-1">{{ $totalUsers }}</p>
            </div>
            <span class="text-3xl">👥</span>
        </div>

        <div class="p-5 rounded-2xl bg-purple-50/60 dark:bg-purple-950/30 border border-purple-200 dark:border-purple-800/50 shadow-sm flex justify-between items-center">
            <div>
                <span class="text-xs font-extrabold uppercase text-purple-700 dark:text-purple-300">Pentadbir (Admin)</span>
                <p class="text-3xl font-black text-purple-800 dark:text-purple-200 mt-1">{{ $adminUsersCount }}</p>
            </div>
            <span class="text-3xl">🛡️</span>
        </div>

        <div class="p-5 rounded-2xl bg-emerald-50/60 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800/50 shadow-sm flex justify-between items-center">
            <div>
                <span class="text-xs font-extrabold uppercase text-emerald-700 dark:text-emerald-300">Staff Biasa</span>
                <p class="text-3xl font-black text-emerald-800 dark:text-emerald-200 mt-1">{{ $staffUsersCount }}</p>
            </div>
            <span class="text-3xl">👤</span>
        </div>

        <div class="p-5 rounded-2xl bg-teal-50/60 dark:bg-teal-950/30 border border-teal-200 dark:border-teal-800/50 shadow-sm flex justify-between items-center">
            <div>
                <span class="text-xs font-extrabold uppercase text-teal-700 dark:text-teal-300">Unit / Jabatan</span>
                <p class="text-3xl font-black text-teal-800 dark:text-teal-200 mt-1">{{ count($units) }}</p>
            </div>
            <span class="text-3xl">🏛️</span>
        </div>
    </div>

    <!-- Search & Unit Filter -->
    <div class="bg-white dark:bg-zinc-800 p-4 rounded-2xl border border-zinc-200/80 dark:border-zinc-700/80 shadow-sm flex flex-col md:flex-row items-center justify-between gap-4">
        <div class="w-full md:w-96 relative">
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari nama, e-mel, telefon, jawatan atau ID staff..." class="w-full pl-9 pr-4 py-2 rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 text-sm focus:ring-2 focus:ring-emerald-500 text-zinc-900 dark:text-white">
            <span class="absolute left-3 top-2.5 text-zinc-400 text-sm">🔍</span>
        </div>

        <div class="flex flex-wrap items-center gap-2 w-full md:w-auto">
            <span class="text-xs font-bold text-zinc-500 uppercase">Tapis:</span>
            <select wire:model.live="unit_filter" class="rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3 py-2 text-xs font-semibold focus:ring-2 focus:ring-emerald-500 text-zinc-900 dark:text-white">
                <option value="all">Semua Unit</option>
                @foreach($units as $u)
                    <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->code }})</option>
                @endforeach
            </select>

            <select wire:model.live="status_filter" class="rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3 py-2 text-xs font-semibold focus:ring-2 focus:ring-emerald-500 text-zinc-900 dark:text-white">
                <option value="all">Semua Status</option>
                <option value="active">🟢 Akaun Aktif</option>
                <option value="inactive">🔴 Dinyahaktifkan</option>
            </select>
        </div>
    </div>

    <!-- Staff Table -->
    <div class="bg-white dark:bg-zinc-800 rounded-2xl border border-zinc-200/80 dark:border-zinc-700/80 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-zinc-50 dark:bg-zinc-900/50 text-zinc-500 dark:text-zinc-400 uppercase text-[11px] font-semibold tracking-wider">
                    <tr>
                        <th class="px-6 py-3.5">Maklumat Kakitangan & ID</th>
                        <th class="px-6 py-3.5">Status Akaun</th>
                        <th class="px-6 py-3.5">Peranan (Role)</th>
                        <th class="px-6 py-3.5">Unit & Jawatan</th>
                        <th class="px-6 py-3.5">No. Telefon & E-mel</th>
                        <th class="px-6 py-3.5 text-right">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100 dark:divide-zinc-700/50">
                    @forelse($staffList as $st)
                        <tr class="hover:bg-zinc-50/50 dark:hover:bg-zinc-700/20 transition-colors {{ !$st->is_active ? 'opacity-70 bg-zinc-50/60 dark:bg-zinc-900/40' : '' }}">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-full overflow-hidden {{ $st->is_active ? 'bg-emerald-700' : 'bg-zinc-400' }} text-white font-bold flex items-center justify-center text-sm shrink-0">
                                        @if($st->profile_photo_url)
                                            <img src="{{ $st->profile_photo_url }}" alt="{{ $st->name }}" class="w-full h-full object-cover" />
                                        @else
                                            {{ $st->initials() }}
                                        @endif
                                    </div>
                                    <div>
                                        <div class="font-bold text-zinc-900 dark:text-white flex items-center gap-1.5">
                                            <span>{{ $st->name }}</span>
                                            @if(!$st->is_active)
                                                <span class="text-[10px] font-bold text-rose-600 bg-rose-50 border border-rose-200 px-1.5 py-0.2 rounded">Nyahaktif</span>
                                            @endif
                                        </div>
                                        <span class="font-mono text-[11px] text-emerald-700 dark:text-emerald-400 font-bold">#{{ $st->staff_id ?? 'STF-000' }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                @if($st->is_active)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-extrabold bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 animate-pulse"></span> Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-extrabold bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-300 border border-rose-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-600"></span> Dinyahaktifkan
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-2">
                                    @if($st->isAdmin())
                                        <span class="px-2.5 py-1 rounded-full text-xs font-extrabold uppercase bg-purple-100 text-purple-800 dark:bg-purple-950 dark:text-purple-300 border border-purple-200">
                                            🛡️ Admin
                                        </span>
                                    @else
                                        <span class="px-2.5 py-1 rounded-full text-xs font-extrabold uppercase bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300 border border-emerald-200">
                                            👤 Staff
                                        </span>
                                    @endif

                                    <!-- Role Toggle Button -->
                                    <button wire:click="toggleUserRole({{ $st->id }})" title="Tukar peranan akaun antara Staff dan Admin" class="px-2 py-0.5 rounded text-[11px] font-bold bg-zinc-100 dark:bg-zinc-700 hover:bg-zinc-200 text-zinc-700 dark:text-zinc-200 transition-all border border-zinc-300 dark:border-zinc-600">
                                        🔄 {{ $st->isAdmin() ? 'Ke Staff' : 'Ke Admin' }}
                                    </button>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <span class="font-bold text-xs text-zinc-900 dark:text-white block">{{ $st->unit->name ?? ($st->department ?? 'Am') }}</span>
                                <span class="text-xs text-zinc-500 block mt-0.5">{{ $st->designation ?? 'Pegawai' }}</span>
                            </td>
                            <td class="px-6 py-4 text-xs">
                                <span class="font-bold text-zinc-900 dark:text-white block">📞 {{ $st->phone ?? '-' }}</span>
                                <span class="text-zinc-500 block">✉️ {{ $st->email }}</span>
                            </td>
                            <td class="px-6 py-4 text-right space-x-1.5 shrink-0 whitespace-nowrap">
                                <button wire:click="viewRecords({{ $st->id }})" class="px-2.5 py-1.5 rounded-lg bg-zinc-100 hover:bg-zinc-200 dark:bg-zinc-700 text-zinc-800 dark:text-zinc-200 text-xs font-bold transition-all">
                                    📄 Rekod
                                </button>
                                <button wire:click="editStaff({{ $st->id }})" class="px-2.5 py-1.5 rounded-lg bg-emerald-700 hover:bg-emerald-600 text-white text-xs font-bold transition-all shadow">
                                    ✏️ Edit
                                </button>
                                <button wire:click="toggleActiveStatus({{ $st->id }})" class="px-2.5 py-1.5 rounded-lg text-xs font-bold transition-all border {{ $st->is_active ? 'bg-rose-50 hover:bg-rose-100 text-rose-700 border-rose-200' : 'bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border-emerald-200' }}" title="{{ $st->is_active ? 'Nyahaktifkan akaun staf ini' : 'Aktifkan semula akaun' }}">
                                    {{ $st->is_active ? '⛔ Nyahaktif' : '✅ Aktifkan' }}
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-zinc-400 text-sm">
                                Tiada kakitangan ditemui.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Form Add/Edit Staff -->
    @if($showStaffModal)
        <div class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white dark:bg-zinc-800 rounded-2xl max-w-xl w-full p-6 shadow-2xl border border-zinc-200 dark:border-zinc-700 space-y-5">
                <div class="flex justify-between items-center border-b border-zinc-100 dark:border-zinc-700 pb-3">
                    <h3 class="text-lg font-bold text-zinc-900 dark:text-white flex items-center gap-2">
                        <span>👥</span> {{ $editing_id ? 'Kemaskini Maklumat Kakitangan' : 'Daftar Kakitangan Baharu' }}
                    </h3>
                    <button wire:click="$set('showStaffModal', false)" class="text-zinc-400 hover:text-zinc-600 font-bold">✕</button>
                </div>

                <form wire:submit.prevent="saveStaff" class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Nama Penuh Kakitangan</label>
                        <input type="text" wire:model="name" placeholder="Contoh: Ahmad Zaki bin Ramli" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                        @error('name') <span class="text-xs text-rose-500 font-semibold mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">E-mel Rasmi</label>
                            <input type="email" wire:model="email" placeholder="nama@gov.my" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                            @error('email') <span class="text-xs text-rose-500 font-semibold mt-1">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Kata Laluan</label>
                            <input type="password" wire:model="password" placeholder="{{ $editing_id ? 'Tukar jika perlu' : 'Kata laluan keselamatan' }}" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                            @error('password') <span class="text-xs text-rose-500 font-semibold mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">ID Kakitangan</label>
                            <input type="text" wire:model="staff_id" placeholder="STF-1001" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Peranan Akaun (Role)</label>
                            <select wire:model="role" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                                <option value="staff">👤 Staff Kakitangan</option>
                                <option value="admin">🛡️ Pentadbir (Admin)</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Kategori Unit / Jabatan</label>
                            <select wire:model="unit_id" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                                <option value="">-- Pilih Unit --</option>
                                @foreach($units as $u)
                                    <option value="{{ $u->id }}">{{ $u->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Jawatan & Gred</label>
                            <input type="text" wire:model="designation" placeholder="cth: Pegawai IT F41" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">No. Telefon Hubungan</label>
                            <input type="text" wire:model="phone" placeholder="012-3456789" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Baki Cuti Rehat (Hari)</label>
                            <input type="number" wire:model="leave_balance" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Alamat Kediaman / Rumah</label>
                        <textarea wire:model="address" rows="2" placeholder="Masukkan alamat kediaman lengkap kakitangan..." class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500"></textarea>
                    </div>

                    <div class="flex justify-end gap-3 pt-3 border-t border-zinc-100 dark:border-zinc-700">
                        <button type="button" wire:click="$set('showStaffModal', false)" class="px-4 py-2 rounded-xl text-xs font-bold text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-700">
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold bg-emerald-700 hover:bg-emerald-600 text-white shadow">
                            Simpan Rekod Kakitangan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Detailed Profile & Records Modal -->
    @if($showRecordsModal && $selectedStaffForRecords)
        <div class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white dark:bg-zinc-800 rounded-2xl max-w-2xl w-full p-6 shadow-2xl border border-zinc-200 dark:border-zinc-700 space-y-5">
                <div class="flex justify-between items-center border-b border-zinc-100 dark:border-zinc-700 pb-3">
                    <div>
                        <h3 class="text-lg font-bold text-zinc-900 dark:text-white flex items-center gap-2">
                            <span>👤</span> Profil Kakitangan: {{ $selectedStaffForRecords->name }}
                        </h3>
                        <p class="text-xs text-zinc-500">ID: {{ $selectedStaffForRecords->staff_id }} • {{ $selectedStaffForRecords->designation }}</p>
                    </div>
                    <button wire:click="$set('showRecordsModal', false)" class="text-zinc-400 hover:text-zinc-600 font-bold">✕</button>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 p-4 rounded-xl bg-zinc-50 dark:bg-zinc-900 text-xs">
                    <div>
                        <span class="font-bold text-zinc-400 uppercase block">Nama Penuh:</span>
                        <p class="font-bold text-zinc-900 dark:text-white text-sm mt-0.5">{{ $selectedStaffForRecords->name }}</p>
                    </div>
                    <div>
                        <span class="font-bold text-zinc-400 uppercase block">Alamat E-mel Rasmi:</span>
                        <p class="font-bold text-zinc-900 dark:text-white text-sm mt-0.5">{{ $selectedStaffForRecords->email }}</p>
                    </div>
                    <div>
                        <span class="font-bold text-zinc-400 uppercase block">No. Telefon Hubungan:</span>
                        <p class="font-bold text-zinc-900 dark:text-white mt-0.5">📞 {{ $selectedStaffForRecords->phone ?: '-' }}</p>
                    </div>
                    <div>
                        <span class="font-bold text-zinc-400 uppercase block">Unit / Kategori Jabatan:</span>
                        <p class="font-bold text-zinc-900 dark:text-white mt-0.5">🏛️ {{ $selectedStaffForRecords->unit->name ?? 'Am' }}</p>
                    </div>
                    <div class="col-span-full">
                        <span class="font-bold text-zinc-400 uppercase block">Alamat Rumah / Kediaman:</span>
                        <p class="font-bold text-zinc-900 dark:text-white mt-0.5">🏠 {{ $selectedStaffForRecords->address ?: 'Tiada maklumat alamat' }}</p>
                    </div>
                </div>

                <div class="space-y-3 max-h-[40vh] overflow-y-auto pr-1">
                    <h4 class="font-bold text-xs uppercase tracking-wider text-zinc-500">Rekod Cuti Terkini</h4>
                    @forelse($selectedStaffForRecords->leaveRequests as $l)
                        <div class="p-3 rounded-xl bg-zinc-50 dark:bg-zinc-900 flex justify-between items-center text-xs">
                            <div>
                                <span class="font-bold text-zinc-900 dark:text-white">{{ $l->leave_type }}</span> ({{ $l->total_days }} Hari)
                                <span class="block text-zinc-500">{{ $l->start_date->format('d/m/Y') }} - {{ $l->end_date->format('d/m/Y') }}</span>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full font-bold uppercase text-[10px] {{ $l->status === 'approved' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">{{ $l->status }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-zinc-400">Tiada rekod permohonan cuti.</p>
                    @endforelse
                </div>
            </div>
        </div>
    @endif
</div>
