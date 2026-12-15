<?php

use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Unit;
use App\Models\User;
use function Livewire\Volt\layout;
use Livewire\Volt\Component;

layout('components.layouts.app');

new class extends Component {
    public $search = '';
    public $year_filter;
    public $unit_filter = 'all';
    public $leave_type_filter = 'all';

    // Form fields for Add / Adjust Balance Modal
    public $editing_id = null;
    public $user_id = null;
    public $leave_type_id = null;
    public $year;
    public $entitlement = 25;
    public $brought_forward = 0;
    public $used = 0;
    public $notes = '';

    public $showBalanceModal = false;
    public $successMessage = '';

    protected function rules(): array
    {
        return [
            'user_id' => 'required|exists:users,id',
            'leave_type_id' => 'required|exists:leave_types,id',
            'year' => 'required|integer|min:2020|max:2035',
            'entitlement' => 'required|integer|min:0',
            'brought_forward' => 'required|integer|min:0',
            'used' => 'required|integer|min:0',
            'notes' => 'nullable|string|max:255',
        ];
    }

    public function mount()
    {
        $this->year_filter = (int) date('Y');
        $this->year = (int) date('Y');
    }

    public function openCreateModal()
    {
        $this->reset(['editing_id', 'notes']);
        $this->year = $this->year_filter;
        $this->user_id = User::where('role', 'staff')->first()?->id ?? User::first()?->id;
        $this->leave_type_id = LeaveType::where('is_active', true)->first()?->id;

        $type = LeaveType::find($this->leave_type_id);
        $this->entitlement = $type ? $type->days_allowed : 25;
        $this->brought_forward = 0;
        $this->used = 0;
        $this->notes = 'Baki awal disahkan daripada Buku Rekod Cuti Perkhidmatan MDBB.';

        $this->showBalanceModal = true;
    }

    public function editBalance($id)
    {
        $bal = LeaveBalance::findOrFail($id);
        $this->editing_id = $bal->id;
        $this->user_id = $bal->user_id;
        $this->leave_type_id = $bal->leave_type_id;
        $this->year = $bal->year;
        $this->entitlement = $bal->entitlement;
        $this->brought_forward = $bal->brought_forward;
        $this->used = $bal->used;
        $this->notes = $bal->notes ?? '';

        $this->showBalanceModal = true;
    }

    public function updatedLeaveTypeId($val)
    {
        if (! $this->editing_id) {
            $type = LeaveType::find($val);
            if ($type) {
                $this->entitlement = $type->days_allowed;
            }
        }
    }

    public function saveBalance()
    {
        $this->validate();

        if ($this->editing_id) {
            $bal = LeaveBalance::findOrFail($this->editing_id);
            $bal->update([
                'user_id' => $this->user_id,
                'leave_type_id' => $this->leave_type_id,
                'year' => $this->year,
                'entitlement' => $this->entitlement,
                'brought_forward' => $this->brought_forward,
                'used' => $this->used,
                'notes' => $this->notes,
            ]);

            // Sync user's leave_balance if this is Cuti Rehat
            $type = LeaveType::find($this->leave_type_id);
            if ($type && $type->code === 'CR') {
                $user = User::find($this->user_id);
                if ($user) {
                    $user->leave_balance = $bal->remaining;
                    $user->save();
                }
            }

            $this->successMessage = "Rekod baki cuti bagi {$bal->user->name} berjaya dikemaskini.";
        } else {
            $existing = LeaveBalance::where('user_id', $this->user_id)
                ->where('leave_type_id', $this->leave_type_id)
                ->where('year', $this->year)
                ->first();

            if ($existing) {
                $this->addError('leave_type_id', 'Rekod baki bagi staf dan jenis cuti ini untuk tahun tersebut sudah wujud. Sila gunakan fungsi Kemaskini.');
                return;
            }

            $bal = LeaveBalance::create([
                'user_id' => $this->user_id,
                'leave_type_id' => $this->leave_type_id,
                'year' => $this->year,
                'entitlement' => $this->entitlement,
                'brought_forward' => $this->brought_forward,
                'used' => $this->used,
                'notes' => $this->notes,
            ]);

            $type = LeaveType::find($this->leave_type_id);
            if ($type && $type->code === 'CR') {
                $user = User::find($this->user_id);
                if ($user) {
                    $user->leave_balance = $bal->remaining;
                    $user->save();
                }
            }

            $this->successMessage = 'Rekod baki awal cuti staf berjaya didaftarkan ke dalam sistem.';
        }

        $this->showBalanceModal = false;
    }

    public function syncAllStaffBalances()
    {
        $year = (int) $this->year_filter;
        $users = User::all();
        $types = LeaveType::where('is_active', true)->get();
        $syncedCount = 0;

        foreach ($users as $user) {
            foreach ($types as $type) {
                $usedDays = LeaveRequest::where('user_id', $user->id)
                    ->where(function ($q) use ($type) {
                        $q->where('leave_type_id', $type->id)
                          ->orWhere('leave_type', $type->name);
                    })
                    ->where('status', 'approved')
                    ->whereYear('start_date', $year)
                    ->sum('total_days');

                $bal = LeaveBalance::firstOrCreate(
                    [
                        'user_id' => $user->id,
                        'leave_type_id' => $type->id,
                        'year' => $year,
                    ],
                    [
                        'entitlement' => $type->code === 'CR' ? ($user->leave_balance ?? $type->days_allowed) : $type->days_allowed,
                        'brought_forward' => 0,
                        'used' => $usedDays,
                        'notes' => 'Penyelarasan automatik sistem MDBB.',
                    ]
                );

                // Update used count
                $bal->used = $usedDays;
                $bal->save();

                $syncedCount++;
            }
        }

        $this->successMessage = "Berjaya menyelaras dan mengesahkan rekod baki cuti bagi semua kakitangan untuk Tahun {$year}.";
    }

    public function with(): array
    {
        $query = LeaveBalance::with(['user.unit', 'leaveType'])
            ->where('year', $this->year_filter);

        if ($this->search) {
            $query->whereHas('user', function ($q) {
                $q->where('name', 'like', '%' . $this->search . '%')
                  ->orWhere('staff_id', 'like', '%' . $this->search . '%')
                  ->orWhere('email', 'like', '%' . $this->search . '%');
            });
        }

        if ($this->unit_filter !== 'all') {
            $query->whereHas('user', function ($q) {
                $q->where('unit_id', $this->unit_filter);
            });
        }

        if ($this->leave_type_filter !== 'all') {
            $query->where('leave_type_id', $this->leave_type_filter);
        }

        return [
            'balances' => $query->get(),
            'users' => User::orderBy('name')->get(),
            'leaveTypes' => LeaveType::where('is_active', true)->get(),
            'units' => Unit::all(),
            'totalRecordsCount' => LeaveBalance::where('year', $this->year_filter)->count(),
        ];
    }
}; ?>

<div class="p-6 space-y-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-100 dark:bg-emerald-950/60 border border-emerald-300 dark:border-emerald-800 text-xs font-bold text-emerald-800 dark:text-emerald-300 mb-2">
                🏛️ Pengurusan Baki Cuti Staf (MDBB)
            </div>
            <h1 class="text-2xl font-black text-zinc-900 dark:text-white flex items-center gap-2">
                <span>📊</span> Pengurusan Baki Awal, Kelayakan & Rekod Lama Cuti
            </h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-0.5">
                Merekodkan kelayakan tahunan, baki awal yang disahkan daripada buku rekod fizikal, dan mengurus baki semasa staf.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button wire:click="syncAllStaffBalances" class="px-4 py-2.5 rounded-xl bg-zinc-100 dark:bg-zinc-800 hover:bg-zinc-200 dark:hover:bg-zinc-700 text-zinc-800 dark:text-zinc-200 font-bold text-xs shadow-xs border border-zinc-300 dark:border-zinc-700 transition-all flex items-center gap-1.5" title="Selaraskan baki semua kakitangan berdasarkan rekod semasa">
                <span>🔄</span> Selaraskan Baki Tahunan
            </button>
            <button wire:click="openCreateModal" class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-emerald-700 to-teal-700 hover:from-emerald-600 hover:to-teal-600 text-white font-bold text-sm shadow-md transition-all flex items-center gap-2">
                <span>➕</span> Rekod Baki Awal Staf
            </button>
        </div>
    </div>

    @if($successMessage)
        <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-sm font-semibold flex justify-between items-center shadow-sm">
            <span class="flex items-center gap-2">
                <span>✅</span> {{ $successMessage }}
            </span>
            <button wire:click="$set('successMessage', '')" class="text-emerald-700 hover:underline font-bold text-xs">✕ Tutup</button>
        </div>
    @endif

    <!-- Formula Information Card -->
    <div class="p-4 rounded-2xl bg-gradient-to-r from-slate-900 via-emerald-950 to-slate-900 text-white shadow-md border border-emerald-800/40">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
            <div>
                <span class="text-xs uppercase font-extrabold tracking-wider text-emerald-400">Prinsip Pengiraan Baki Cuti Sah MDBB</span>
                <p class="text-xs text-zinc-300 mt-1">
                    Baki Semasa = <strong class="text-emerald-300">(Kelayakan Tahunan + Baki Bawa Hadapan Disahkan)</strong> – <strong class="text-rose-300">Jumlah Cuti Diluluskan</strong>.<br>
                    Permohonan berstatus <em>Pending</em> tidak mengurangkan baki cuti yang sah.
                </p>
            </div>
            <div class="shrink-0 flex items-center gap-2">
                <span class="text-xs font-bold text-zinc-300">Tahun Kalendar:</span>
                <select wire:model.live="year_filter" class="rounded-xl border border-emerald-600/60 bg-emerald-900/60 text-white px-3 py-1.5 text-xs font-bold focus:ring-2 focus:ring-emerald-400">
                    @for($y = 2024; $y <= 2028; $y++)
                        <option value="{{ $y }}">{{ $y }}</option>
                    @endfor
                </select>
            </div>
        </div>
    </div>

    <!-- Filters Row -->
    <div class="bg-white dark:bg-zinc-800 p-4 rounded-2xl border border-zinc-200/80 dark:border-zinc-700/80 shadow-sm flex flex-col md:flex-row items-center justify-between gap-4">
        <div class="w-full md:w-80 relative">
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari nama kakitangan atau ID..." class="w-full pl-9 pr-4 py-2 rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 text-sm focus:ring-2 focus:ring-emerald-500 text-zinc-900 dark:text-white">
            <span class="absolute left-3 top-2.5 text-zinc-400 text-sm">🔍</span>
        </div>

        <div class="flex flex-wrap items-center gap-2 w-full md:w-auto">
            <select wire:model.live="leave_type_filter" class="rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3 py-2 text-xs font-semibold focus:ring-2 focus:ring-emerald-500 text-zinc-900 dark:text-white">
                <option value="all">Semua Jenis Cuti</option>
                @foreach($leaveTypes as $lt)
                    <option value="{{ $lt->id }}">{{ $lt->name }} ({{ $lt->code }})</option>
                @endforeach
            </select>

            <select wire:model.live="unit_filter" class="rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3 py-2 text-xs font-semibold focus:ring-2 focus:ring-emerald-500 text-zinc-900 dark:text-white">
                <option value="all">Semua Unit</option>
                @foreach($units as $u)
                    <option value="{{ $u->id }}">{{ $u->name }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <!-- Balances Table -->
    <div class="bg-white dark:bg-zinc-800 rounded-2xl border border-zinc-200/80 dark:border-zinc-700/80 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-zinc-50 dark:bg-zinc-900/50 text-zinc-500 dark:text-zinc-400 uppercase text-[11px] font-semibold tracking-wider">
                    <tr>
                        <th class="px-6 py-3.5">Kakitangan & Unit</th>
                        <th class="px-6 py-3.5">Jenis Cuti</th>
                        <th class="px-6 py-3.5 text-center">Kelayakan (Tahun {{ $year_filter }})</th>
                        <th class="px-6 py-3.5 text-center">Bawa Hadapan (Rekod Lama)</th>
                        <th class="px-6 py-3.5 text-center">Digunakan (Diluluskan)</th>
                        <th class="px-6 py-3.5 text-center">Baki Semasa</th>
                        <th class="px-6 py-3.5">Catatan Pengesahan</th>
                        <th class="px-6 py-3.5 text-right">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100 dark:divide-zinc-700/50">
                    @forelse($balances as $bal)
                        <tr class="hover:bg-zinc-50/50 dark:hover:bg-zinc-700/20 transition-colors">
                            <td class="px-6 py-4">
                                <div class="font-bold text-zinc-900 dark:text-white">{{ $bal->user->name ?? 'Staff' }}</div>
                                <span class="font-mono text-xs text-emerald-700 dark:text-emerald-400 font-bold">#{{ $bal->user->staff_id ?? 'STF-000' }}</span>
                                <span class="text-zinc-400 text-xs block">{{ $bal->user->unit->name ?? ($bal->user->department ?? '-') }}</span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="font-bold text-zinc-900 dark:text-white">{{ $bal->leaveType->name ?? 'Cuti' }}</span>
                                <span class="font-mono text-xs text-zinc-500 block">({{ $bal->leaveType->code ?? '-' }})</span>
                            </td>
                            <td class="px-6 py-4 text-center font-bold text-zinc-800 dark:text-zinc-200">
                                {{ $bal->entitlement }} Hari
                            </td>
                            <td class="px-6 py-4 text-center font-bold text-emerald-600">
                                +{{ $bal->brought_forward }} Hari
                            </td>
                            <td class="px-6 py-4 text-center font-bold text-rose-600">
                                -{{ $bal->used }} Hari
                            </td>
                            <td class="px-6 py-4 text-center">
                                <span class="inline-block px-3 py-1 rounded-full text-xs font-black {{ $bal->remaining > 0 ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300' : 'bg-zinc-100 text-zinc-600' }}">
                                    {{ $bal->remaining }} Hari
                                </span>
                            </td>
                            <td class="px-6 py-4 text-xs text-zinc-500 max-w-xs truncate" title="{{ $bal->notes }}">
                                {{ $bal->notes ?: 'Disahkan mengikut rekod perkhidmatan rasmi.' }}
                            </td>
                            <td class="px-6 py-4 text-right">
                                <button wire:click="editBalance({{ $bal->id }})" class="px-3 py-1.5 rounded-lg bg-emerald-700 hover:bg-emerald-600 text-white text-xs font-bold transition-all shadow-xs">
                                    ✏️ Selaras Baki
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-zinc-400 text-sm">
                                Tiada rekod baki cuti dijumpai untuk tahun {{ $year_filter }}. Klik butang <em>Selaraskan Baki Tahunan</em> atau <em>Rekod Baki Awal Staf</em> di atas.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Form Add / Edit Balance -->
    @if($showBalanceModal)
        <div class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white dark:bg-zinc-800 rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-zinc-200 dark:border-zinc-700 space-y-5">
                <div class="flex justify-between items-center border-b border-zinc-100 dark:border-zinc-700 pb-3">
                    <h3 class="text-lg font-bold text-zinc-900 dark:text-white flex items-center gap-2">
                        <span>📊</span> {{ $editing_id ? 'Kemaskini / Selaras Baki Cuti' : 'Daftar Baki Awal Cuti Kakitangan' }}
                    </h3>
                    <button wire:click="$set('showBalanceModal', false)" class="text-zinc-400 hover:text-zinc-600 font-bold">✕</button>
                </div>

                <form wire:submit.prevent="saveBalance" class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Kakitangan</label>
                        <select wire:model="user_id" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                            @foreach($users as $u)
                                <option value="{{ $u->id }}">{{ $u->name }} (ID: {{ $u->staff_id ?? 'Tiada' }}) - {{ $u->unit->name ?? ($u->department ?? 'Am') }}</option>
                            @endforeach
                        </select>
                        @error('user_id') <span class="text-xs text-rose-500 font-bold block mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Jenis Cuti</label>
                            <select wire:model.live="leave_type_id" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                                @foreach($leaveTypes as $lt)
                                    <option value="{{ $lt->id }}">{{ $lt->name }} ({{ $lt->code }})</option>
                                @endforeach
                            </select>
                            @error('leave_type_id') <span class="text-xs text-rose-500 font-bold block mt-1">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Tahun Rekod</label>
                            <input type="number" wire:model="year" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                            @error('year') <span class="text-xs text-rose-500 font-bold block mt-1">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Kelayakan (Hari)</label>
                            <input type="number" wire:model="entitlement" min="0" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2 text-sm focus:ring-2 focus:ring-emerald-500">
                            @error('entitlement') <span class="text-xs text-rose-500 font-bold block mt-1">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase text-emerald-700 dark:text-emerald-400 mb-1">Bawa Hadapan</label>
                            <input type="number" wire:model="brought_forward" min="0" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2 text-sm focus:ring-2 focus:ring-emerald-500">
                            @error('brought_forward') <span class="text-xs text-rose-500 font-bold block mt-1">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase text-rose-600 mb-1">Digunakan</label>
                            <input type="number" wire:model="used" min="0" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2 text-sm focus:ring-2 focus:ring-emerald-500">
                            @error('used') <span class="text-xs text-rose-500 font-bold block mt-1">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Catatan Pengesahan / Rujukan Buku Perkhidmatan</label>
                        <input type="text" wire:model="notes" placeholder="cth: Disahkan daripada Buku Rekod Cuti Perkhidmatan 2025" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                        @error('notes') <span class="text-xs text-rose-500 font-bold block mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div class="flex justify-end gap-3 pt-3 border-t border-zinc-100 dark:border-zinc-700">
                        <button type="button" wire:click="$set('showBalanceModal', false)" class="px-4 py-2 rounded-xl text-xs font-bold text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-700">
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold bg-emerald-700 hover:bg-emerald-600 text-white shadow">
                            Simpan Baki Cuti
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
