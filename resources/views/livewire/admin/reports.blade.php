<?php

use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Unit;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('components.layouts.app')] class extends Component {
    public $selectedYear;
    public $selectedType = 'all';
    public $selectedStatus = 'all';
    public $selectedUnit = 'all';
    public $search = '';

    public function mount()
    {
        $this->selectedYear = (int) date('Y');
    }

    public function with(): array
    {
        $query = LeaveRequest::with(['user.unit', 'leaveType', 'approver'])
            ->whereYear('start_date', $this->selectedYear)
            ->latest('start_date');

        if ($this->search) {
            $query->whereHas('user', function ($q) {
                $q->where('name', 'like', '%' . $this->search . '%')
                  ->orWhere('staff_id', 'like', '%' . $this->search . '%');
            });
        }

        if ($this->selectedType !== 'all') {
            $query->where(function ($q) {
                $q->where('leave_type_id', $this->selectedType)
                  ->orWhere('leave_type', $this->selectedType);
            });
        }

        if ($this->selectedStatus !== 'all') {
            $query->where('status', $this->selectedStatus);
        }

        if ($this->selectedUnit !== 'all') {
            $query->whereHas('user', function ($q) {
                $q->where('unit_id', $this->selectedUnit);
            });
        }

        $records = $query->get();

        return [
            'records' => $records,
            'leaveTypes' => LeaveType::where('is_active', true)->get(),
            'units' => Unit::all(),
            'totalApprovedDays' => $records->where('status', 'approved')->sum('total_days'),
            'totalApprovedCount' => $records->where('status', 'approved')->count(),
            'totalPendingCount' => $records->where('status', 'pending')->count(),
            'totalRejectedCount' => $records->where('status', 'rejected')->count(),
        ];
    }
}; ?>

<div class="p-6 md:p-8 space-y-6 max-w-7xl mx-auto">
    <!-- Header with Print Trigger -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 bg-white dark:bg-slate-900 p-6 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-xs">
        <div>
            <h1 class="text-2xl md:text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight flex items-center gap-2">
                <span>📑</span> Laporan Rasmi Pengurusan Cuti MDBB
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">
                Janaan laporan kehadiran, kelulusan cuti tahunan dan statistik rekod kakitangan
            </p>
        </div>

        <button
            type="button"
            onclick="window.print()"
            class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-md transition flex items-center gap-2 hover:scale-105 active:scale-95"
        >
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24-1.018-.72-2.025-1.44-2.829a6 6 0 1 1 8.485 0c-.72.804-1.2 1.811-1.44 2.829m-5.605 0h5.605m-5.605 0A2.25 2.25 0 0 0 4.5 16.079v3.171c0 .414.336.75.75.75h13.5a.75.75 0 0 0 .75-.75v-3.171a2.25 2.25 0 0 0-2.225-2.25m-10.775 0h10.775" />
            </svg>
            Cetak / PDF Laporan
        </button>
    </div>

    <!-- 4 Summary Stats (Clickable to Filter) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <button
            type="button"
            wire:click="$set('selectedStatus', 'approved')"
            class="text-left bg-emerald-50 dark:bg-emerald-950/40 p-5 rounded-2xl border border-emerald-200 dark:border-emerald-800 shadow-xs hover:shadow-md transition group cursor-pointer"
        >
            <span class="text-xs font-bold text-emerald-800 dark:text-emerald-300 uppercase block group-hover:underline">Jumlah Hari Diluluskan ➔</span>
            <div class="text-3xl font-black text-emerald-900 dark:text-emerald-100 mt-1">{{ $totalApprovedDays }} <span class="text-xs font-semibold">hari</span></div>
            <span class="text-[11px] text-emerald-600">Bagi {{ $totalApprovedCount }} permohonan sah</span>
        </button>

        <button
            type="button"
            wire:click="$set('selectedStatus', 'pending')"
            class="text-left bg-amber-50 dark:bg-amber-950/40 p-5 rounded-2xl border border-amber-200 dark:border-amber-800 shadow-xs hover:shadow-md transition group cursor-pointer"
        >
            <span class="text-xs font-bold text-amber-800 dark:text-amber-300 uppercase block group-hover:underline">Permohonan Pending ➔</span>
            <div class="text-3xl font-black text-amber-900 dark:text-amber-100 mt-1">{{ $totalPendingCount }}</div>
            <span class="text-[11px] text-amber-600">Menunggu tindakan</span>
        </button>

        <button
            type="button"
            wire:click="$set('selectedStatus', 'rejected')"
            class="text-left bg-rose-50 dark:bg-rose-950/40 p-5 rounded-2xl border border-rose-200 dark:border-rose-800 shadow-xs hover:shadow-md transition group cursor-pointer"
        >
            <span class="text-xs font-bold text-rose-800 dark:text-rose-300 uppercase block group-hover:underline">Permohonan Ditolak ➔</span>
            <div class="text-3xl font-black text-rose-900 dark:text-rose-100 mt-1">{{ $totalRejectedCount }}</div>
            <span class="text-[11px] text-rose-600">Permohonan tidak diluluskan</span>
        </button>

        <button
            type="button"
            wire:click="$set('selectedStatus', 'all')"
            class="text-left bg-blue-50 dark:bg-blue-950/40 p-5 rounded-2xl border border-blue-200 dark:border-blue-800 shadow-xs hover:shadow-md transition group cursor-pointer"
        >
            <span class="text-xs font-bold text-blue-800 dark:text-blue-300 uppercase block group-hover:underline">Jumlah Rekod Disaring ➔</span>
            <div class="text-3xl font-black text-blue-900 dark:text-blue-100 mt-1">{{ count($records) }}</div>
            <span class="text-[11px] text-blue-600">Tahun {{ $selectedYear }}</span>
        </button>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-xs flex flex-wrap items-center gap-3">
        <!-- Search -->
        <input
            type="text"
            wire:model.live.debounce.300ms="search"
            placeholder="Cari nama atau ID staf..."
            class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3.5 py-2 text-xs flex-1 min-w-[200px]"
        />

        <!-- Year Select -->
        <select wire:model.live="selectedYear" class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs">
            @for($y = date('Y'); $y >= date('Y') - 3; $y--)
                <option value="{{ $y }}">Tahun {{ $y }}</option>
            @endfor
        </select>

        <!-- Leave Type Select -->
        <select wire:model.live="selectedType" class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs">
            <option value="all">Semua Jenis Cuti</option>
            @foreach($leaveTypes as $lt)
                <option value="{{ $lt->id }}">{{ $lt->name }}</option>
            @endforeach
        </select>

        <!-- Status Select -->
        <select wire:model.live="selectedStatus" class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs">
            <option value="all">Semua Status</option>
            <option value="approved">Diluluskan</option>
            <option value="pending">Menunggu</option>
            <option value="rejected">Ditolak</option>
        </select>

        <!-- Unit Select -->
        <select wire:model.live="selectedUnit" class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs">
            <option value="all">Semua Unit</option>
            @foreach($units as $u)
                <option value="{{ $u->id }}">{{ $u->name }}</option>
            @endforeach
        </select>
    </div>

    <!-- Report Table -->
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 dark:bg-slate-800/50 text-slate-500 uppercase text-[11px] font-bold tracking-wider">
                    <tr>
                        <th class="px-5 py-3.5">#</th>
                        <th class="px-5 py-3.5">Kakitangan</th>
                        <th class="px-5 py-3.5">Unit / Jabatan</th>
                        <th class="px-5 py-3.5">Kategori Cuti</th>
                        <th class="px-5 py-3.5">Tarikh Cuti</th>
                        <th class="px-5 py-3.5 text-center">Tempoh (Hari)</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5">Pegawai Pelulus</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                    @forelse($records as $index => $rec)
                        <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40 transition">
                            <td class="px-5 py-3.5 font-mono text-slate-400">{{ $index + 1 }}</td>
                            <td class="px-5 py-3.5 font-bold text-slate-900 dark:text-white">
                                {{ $rec->user->name ?? 'Staf' }}
                                <span class="block text-[10px] text-slate-400 font-mono">{{ $rec->user->staff_id ?? '-' }}</span>
                            </td>
                            <td class="px-5 py-3.5 text-slate-600 dark:text-slate-300">
                                {{ $rec->user->unit->name ?? ($rec->user->department ?? '-') }}
                            </td>
                            <td class="px-5 py-3.5 font-semibold text-slate-800 dark:text-slate-200">
                                {{ $rec->leave_type }}
                            </td>
                            <td class="px-5 py-3.5 text-slate-600 dark:text-slate-300">
                                {{ $rec->start_date ? $rec->start_date->format('d/m/Y') : '-' }}
                                @if($rec->end_date && $rec->end_date != $rec->start_date)
                                    – {{ $rec->end_date->format('d/m/Y') }}
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-center font-bold text-slate-900 dark:text-white">
                                {{ $rec->total_days }}
                            </td>
                            <td class="px-5 py-3.5">
                                @if($rec->status === 'approved')
                                    <span class="inline-block px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                        Diluluskan
                                    </span>
                                @elseif($rec->status === 'pending')
                                    <span class="inline-block px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">
                                        Menunggu
                                    </span>
                                @else
                                    <span class="inline-block px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800">
                                        Ditolak
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-slate-500">
                                {{ $rec->approver->name ?? '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="p-8 text-center text-slate-400 text-xs">
                                Tiada rekod permohonan cuti memenuhi tapisan laporan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
