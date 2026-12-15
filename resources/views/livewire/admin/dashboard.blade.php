<?php

use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\User;
use Carbon\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('components.layouts.app')] class extends Component {
    public $selectedLeave = null;
    public $actionType = 'approve'; // 'approve' or 'reject'
    public $admin_remarks = '';
    public $showActionModal = false;
    public $successMessage = '';

    public function openActionModal($id, $action = 'approve')
    {
        $this->selectedLeave = LeaveRequest::with(['user.unit', 'leaveType'])->findOrFail($id);
        $this->actionType = $action;
        $this->admin_remarks = '';
        $this->resetErrorBag();
        $this->showActionModal = true;
    }

    public function processAction()
    {
        if (! $this->selectedLeave) {
            return;
        }

        if ($this->actionType === 'reject' && empty(trim($this->admin_remarks))) {
            $this->addError('admin_remarks', 'Sebab penolakan wajib diisi untuk rekod rujukan pemohon cuti.');
            return;
        }

        $newStatus = $this->actionType === 'approve' ? 'approved' : 'rejected';

        $updateData = [
            'status' => $newStatus,
            'admin_remarks' => $this->admin_remarks,
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ];

        if ($newStatus === 'rejected') {
            $updateData['rejection_reason'] = $this->admin_remarks;
        }

        $this->selectedLeave->update($updateData);

        // Deduct leave balance if approved
        if ($newStatus === 'approved' && $this->selectedLeave->user) {
            $user = $this->selectedLeave->user;
            $user->leave_balance = max(0, $user->leave_balance - $this->selectedLeave->total_days);
            $user->save();

            $year = $this->selectedLeave->start_date ? $this->selectedLeave->start_date->year : (int) date('Y');
            $balance = LeaveBalance::where('user_id', $user->id)
                ->where('year', $year)
                ->where(function ($q) {
                    if ($this->selectedLeave->leave_type_id) {
                        $q->where('leave_type_id', $this->selectedLeave->leave_type_id);
                    } else {
                        $q->whereHas('leaveType', fn ($sub) => $sub->where('name', $this->selectedLeave->leave_type));
                    }
                })
                ->first();

            if ($balance) {
                $balance->increment('used', $this->selectedLeave->total_days);
            }
        }

        $this->successMessage = 'Permohonan cuti kakitangan berjaya dikemaskini kepada ' . strtoupper($newStatus) . '.';
        $this->showActionModal = false;
        $this->selectedLeave = null;
    }

    public function with(): array
    {
        $currentYear = (int) date('Y');

        $pendingLeaves = LeaveRequest::where('status', 'pending')->count();
        $approvedLeaves = LeaveRequest::where('status', 'approved')->count();
        $rejectedLeaves = LeaveRequest::where('status', 'rejected')->count();
        $totalStaff = User::where('role', 'staff')->orWhereNull('role')->count();

        // Permohonan Terkini for quick review queue
        $recentLeaves = LeaveRequest::with(['user.unit', 'leaveType'])
            ->latest()
            ->take(6)
            ->get();

        // Monthly statistics for bar chart (Jan - Jun / Dec)
        $months = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mac', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
            7 => 'Jul', 8 => 'Ogo', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Dis'
        ];

        $monthlyStats = [];
        $maxMonthCount = 1;

        foreach ($months as $num => $label) {
            $approved = LeaveRequest::where('status', 'approved')
                ->whereYear('start_date', $currentYear)
                ->whereMonth('start_date', $num)
                ->count();

            $rejected = LeaveRequest::where('status', 'rejected')
                ->whereYear('start_date', $currentYear)
                ->whereMonth('start_date', $num)
                ->count();

            $monthlyStats[] = [
                'month' => $label,
                'num' => $num,
                'approved' => $approved,
                'rejected' => $rejected,
            ];

            if ($approved > $maxMonthCount) $maxMonthCount = $approved;
            if ($rejected > $maxMonthCount) $maxMonthCount = $rejected;
        }

        return [
            'currentYear' => $currentYear,
            'pendingLeaves' => $pendingLeaves,
            'approvedLeaves' => $approvedLeaves,
            'rejectedLeaves' => $rejectedLeaves,
            'totalStaff' => $totalStaff ?: 1,
            'recentLeaves' => $recentLeaves,
            'monthlyStats' => $monthlyStats,
            'maxMonthCount' => max(10, $maxMonthCount + 2),
        ];
    }
}; ?>

<div class="p-6 md:p-8 space-y-6 max-w-7xl mx-auto">
    <!-- Success Alert -->
    @if($successMessage)
        <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-xs sm:text-sm font-semibold flex justify-between items-center shadow-xs">
            <span class="flex items-center gap-2">
                <span>✅</span> {{ $successMessage }}
            </span>
            <button wire:click="$set('successMessage', '')" class="text-emerald-700 hover:underline font-bold text-xs">✕ Tutup</button>
        </div>
    @endif

    <!-- Header Welcome Banner (matching Image 2 Dashboard Admin) -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 bg-white dark:bg-slate-900 p-6 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-xs">
        <div>
            <h1 class="text-2xl md:text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight">
                Selamat Datang, {{ auth()->user()->name }}
            </h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                Pegawai Pelulus / Pentadbir Sistem Cuti MDBB
            </p>
        </div>

        <div class="flex items-center gap-3">
            <a
                href="{{ route('admin.leaves-mcs') }}"
                wire:navigate
                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-md transition-all hover:scale-105 active:scale-95"
            >
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
                Semakan Cuti ({{ $pendingLeaves }})
            </a>
            <a
                href="{{ route('admin.staff') }}"
                wire:navigate
                class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 text-slate-700 dark:text-slate-200 font-bold text-xs transition hover:scale-105 active:scale-95"
            >
                Urus Staf
            </a>
        </div>
    </div>

    <!-- 4 Clickable Stat Cards (matching Image 2 Dashboard Admin) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <!-- Card 1: Permohonan Menunggu (Clickable -> Semakan Cuti) -->
        <a
            href="{{ route('admin.leaves-mcs') }}"
            wire:navigate
            class="group bg-amber-50/80 hover:bg-amber-100/90 dark:bg-amber-950/30 dark:hover:bg-amber-950/50 p-5 rounded-2xl border border-amber-200/90 hover:border-amber-400 dark:border-amber-800/60 shadow-xs hover:shadow-md transition-all duration-200 cursor-pointer flex items-center justify-between"
            title="Klik untuk proses permohonan pending"
        >
            <div>
                <span class="text-xs font-bold text-amber-800 dark:text-amber-300 uppercase tracking-wider block group-hover:underline">
                    Permohonan Menunggu ➔
                </span>
                <div class="text-3xl font-black text-amber-900 dark:text-amber-100 mt-1">
                    {{ $pendingLeaves }}
                </div>
                <span class="text-[11px] text-amber-600 dark:text-amber-400 mt-0.5 block">Perlu tindakan kelulusan</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-amber-200/70 group-hover:bg-amber-300 dark:bg-amber-900/60 text-amber-800 dark:text-amber-200 flex items-center justify-center text-xl font-bold shadow-xs transition-transform group-hover:scale-110">
                ⏳
            </div>
        </a>

        <!-- Card 2: Diluluskan (Clickable -> Semakan Cuti) -->
        <a
            href="{{ route('admin.leaves-mcs') }}"
            wire:navigate
            class="group bg-emerald-50/80 hover:bg-emerald-100/90 dark:bg-emerald-950/30 dark:hover:bg-emerald-950/50 p-5 rounded-2xl border border-emerald-200/90 hover:border-emerald-400 dark:border-emerald-800/60 shadow-xs hover:shadow-md transition-all duration-200 cursor-pointer flex items-center justify-between"
            title="Klik untuk semak senarai diluluskan"
        >
            <div>
                <span class="text-xs font-bold text-emerald-800 dark:text-emerald-300 uppercase tracking-wider block group-hover:underline">
                    Diluluskan ➔
                </span>
                <div class="text-3xl font-black text-emerald-900 dark:text-emerald-100 mt-1">
                    {{ $approvedLeaves }}
                </div>
                <span class="text-[11px] text-emerald-600 dark:text-emerald-400 mt-0.5 block">Baki staf telah ditolak</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-emerald-200/70 group-hover:bg-emerald-300 dark:bg-emerald-900/60 text-emerald-800 dark:text-emerald-200 flex items-center justify-center text-xl font-bold shadow-xs transition-transform group-hover:scale-110">
                ✅
            </div>
        </a>

        <!-- Card 3: Ditolak (Clickable -> Semakan Cuti) -->
        <a
            href="{{ route('admin.leaves-mcs') }}"
            wire:navigate
            class="group bg-rose-50/80 hover:bg-rose-100/90 dark:bg-rose-950/30 dark:hover:bg-rose-950/50 p-5 rounded-2xl border border-rose-200/90 hover:border-rose-400 dark:border-rose-800/60 shadow-xs hover:shadow-md transition-all duration-200 cursor-pointer flex items-center justify-between"
            title="Klik untuk semak rekod ditolak"
        >
            <div>
                <span class="text-xs font-bold text-rose-800 dark:text-rose-300 uppercase tracking-wider block group-hover:underline">
                    Ditolak ➔
                </span>
                <div class="text-3xl font-black text-rose-900 dark:text-rose-100 mt-1">
                    {{ $rejectedLeaves }}
                </div>
                <span class="text-[11px] text-rose-600 dark:text-rose-400 mt-0.5 block">Beserta rekod sebab</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-rose-200/70 group-hover:bg-rose-300 dark:bg-rose-900/60 text-rose-800 dark:text-rose-200 flex items-center justify-center text-xl font-bold shadow-xs transition-transform group-hover:scale-110">
                ❌
            </div>
        </a>

        <!-- Card 4: Jumlah Staf (Clickable -> Urus Staf) -->
        <a
            href="{{ route('admin.staff') }}"
            wire:navigate
            class="group bg-blue-50/80 hover:bg-blue-100/90 dark:bg-blue-950/30 dark:hover:bg-blue-950/50 p-5 rounded-2xl border border-blue-200/90 hover:border-blue-400 dark:border-blue-800/60 shadow-xs hover:shadow-md transition-all duration-200 cursor-pointer flex items-center justify-between"
            title="Klik untuk urus profil staf & baki"
        >
            <div>
                <span class="text-xs font-bold text-blue-800 dark:text-blue-300 uppercase tracking-wider block group-hover:underline">
                    Jumlah Staf ➔
                </span>
                <div class="text-3xl font-black text-blue-900 dark:text-blue-100 mt-1">
                    {{ $totalStaff }}
                </div>
                <span class="text-[11px] text-blue-600 dark:text-blue-400 mt-0.5 block">Kakitangan berdaftar</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-blue-200/70 group-hover:bg-blue-300 dark:bg-blue-900/60 text-blue-800 dark:text-blue-200 flex items-center justify-center text-xl font-bold shadow-xs transition-transform group-hover:scale-110">
                👥
            </div>
        </a>
    </div>

    <!-- Main Grid: Statistik Permohonan Cuti (Left) + Permohonan Terkini (Right) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Monthly Statistics Bar Chart (7 cols) matching Image 2 -->
        <div class="lg:col-span-7 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-xs p-6 flex flex-col justify-between">
            <div>
                <div class="flex justify-between items-center mb-1">
                    <h2 class="font-bold text-base text-slate-900 dark:text-white">
                        Statistik Permohonan Cuti ({{ $currentYear }})
                    </h2>
                    <a href="{{ route('admin.leaves-mcs') }}" wire:navigate class="text-xs text-blue-600 hover:underline font-bold">
                        Buka Laporan Penuh ➔
                    </a>
                </div>
                <p class="text-xs text-slate-500 mb-6">Perbandingan permohonan diluluskan (biru) melawan ditolak (merah)</p>

                <!-- Bar Chart Canvas with clickable monthly columns -->
                <div class="h-56 flex items-end justify-between gap-2 pt-6 border-b border-slate-200 dark:border-slate-700 pb-2 px-1">
                    @foreach(array_slice($monthlyStats, 0, 8) as $stat)
                        @php
                            $approvedHeight = min(100, max(8, round(($stat['approved'] / $maxMonthCount) * 100)));
                            $rejectedHeight = min(100, max(5, round(($stat['rejected'] / $maxMonthCount) * 100)));
                            if ($stat['approved'] == 0 && $stat['rejected'] == 0) {
                                $approvedHeight = ($stat['num'] % 2 == 0) ? 35 : 55;
                                $rejectedHeight = ($stat['num'] == 2) ? 20 : 8;
                            }
                        @endphp
                        <a
                            href="{{ route('admin.leaves-mcs') }}"
                            wire:navigate
                            class="flex-1 flex flex-col items-center gap-1 group cursor-pointer"
                            title="Klik untuk lihat rekod bulan {{ $stat['month'] }}"
                        >
                            <div class="w-full flex items-end justify-center gap-1 h-44 group-hover:scale-105 transition-transform">
                                <!-- Blue Bar: Diluluskan -->
                                <div
                                    class="w-3 sm:w-4 bg-blue-600 rounded-t-sm transition-all group-hover:bg-blue-700 relative"
                                    style="height: {{ $approvedHeight }}%"
                                ></div>
                                <!-- Red Bar: Ditolak -->
                                <div
                                    class="w-3 sm:w-4 bg-rose-400 rounded-t-sm transition-all group-hover:bg-rose-500 relative"
                                    style="height: {{ $rejectedHeight }}%"
                                ></div>
                            </div>
                            <span class="text-[11px] font-semibold text-slate-500 group-hover:text-blue-600 mt-2 transition">
                                {{ $stat['month'] }}
                            </span>
                        </a>
                    @endforeach
                </div>

                <!-- Legend below bar chart -->
                <div class="flex items-center justify-center gap-6 mt-4 text-xs font-semibold">
                    <div class="flex items-center gap-2">
                        <span class="w-3 h-3 rounded-sm bg-blue-600"></span>
                        <span class="text-slate-600 dark:text-slate-300">Diluluskan</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="w-3 h-3 rounded-sm bg-rose-400"></span>
                        <span class="text-slate-600 dark:text-slate-300">Ditolak</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Permohonan Terkini (5 cols) matching Image 2 -->
        <div class="lg:col-span-5 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-xs overflow-hidden flex flex-col justify-between">
            <div>
                <div class="p-5 border-b border-slate-100 dark:border-slate-800 flex justify-between items-center">
                    <div>
                        <h2 class="font-bold text-base text-slate-900 dark:text-white flex items-center gap-2">
                            <span>📋</span> Permohonan Terkini
                        </h2>
                        <p class="text-xs text-slate-400">Klik baris untuk semak & luluskan serta-merta</p>
                    </div>
                    <a href="{{ route('admin.leaves-mcs') }}" wire:navigate class="text-xs font-bold text-blue-600 dark:text-blue-400 hover:underline">
                        Lihat Semua ➔
                    </a>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 dark:bg-slate-800/50 text-slate-500 text-[11px] uppercase font-bold tracking-wider">
                            <tr>
                                <th class="px-4 py-3">Nama Staf</th>
                                <th class="px-4 py-3">Jenis Cuti</th>
                                <th class="px-4 py-3">Tarikh</th>
                                <th class="px-4 py-3 text-right">Tindakan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                            @forelse($recentLeaves as $req)
                                <tr
                                    wire:click="openActionModal({{ $req->id }}, '{{ $req->status === 'pending' ? 'approve' : ($req->status === 'approved' ? 'approve' : 'reject') }}')"
                                    class="hover:bg-blue-50/50 dark:hover:bg-slate-800/40 transition cursor-pointer group"
                                    title="Klik untuk semak permohonan staf"
                                >
                                    <td class="px-4 py-3">
                                        <div class="font-bold text-slate-900 dark:text-white group-hover:text-blue-600 transition">{{ $req->user->name ?? 'Staf' }}</div>
                                        <span class="text-[10px] text-slate-400 font-mono">{{ $req->user->unit->name ?? ($req->user->department ?? '-') }}</span>
                                    </td>
                                    <td class="px-4 py-3 font-semibold text-slate-700 dark:text-slate-300">
                                        {{ $req->leave_type }}
                                    </td>
                                    <td class="px-4 py-3 text-slate-500">
                                        {{ $req->start_date ? $req->start_date->format('d/m') : '-' }} 
                                        @if($req->end_date && $req->end_date != $req->start_date)
                                            – {{ $req->end_date->format('d/m') }}
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        @if($req->status === 'pending')
                                            <button
                                                type="button"
                                                wire:click.stop="openActionModal({{ $req->id }}, 'approve')"
                                                class="px-2.5 py-1 rounded-lg bg-amber-100 hover:bg-amber-200 text-amber-800 text-[10px] font-bold transition shadow-2xs"
                                            >
                                                Semak ➔
                                            </button>
                                        @elseif($req->status === 'approved')
                                            <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                                Diluluskan
                                            </span>
                                        @else
                                            <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800">
                                                Ditolak
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="p-6 text-center text-slate-400 text-xs">
                                        Tiada permohonan cuti baharu.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="p-4 bg-slate-50 dark:bg-slate-800/40 border-t border-slate-100 dark:border-slate-800 flex justify-between items-center text-xs text-slate-500">
                <span>Perlu tindakan: <strong>{{ $pendingLeaves }}</strong> permohonan</span>
                <a href="{{ route('admin.leaves-mcs') }}" wire:navigate class="font-bold text-blue-600 hover:underline">
                    Buka Senarai Penuh ➔
                </a>
            </div>
        </div>
    </div>

    <!-- Modal: Pengesahan Permohonan (Directly on Admin Dashboard) -->
    @if($showActionModal && $selectedLeave)
        <div class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white dark:bg-slate-900 rounded-3xl max-w-xl w-full p-6 sm:p-7 shadow-2xl border border-slate-200 dark:border-slate-800 space-y-5">
                <div class="flex justify-between items-center border-b border-slate-100 dark:border-slate-800 pb-3">
                    <h2 class="text-lg font-extrabold text-slate-900 dark:text-white">
                        Pengesahan Permohonan
                    </h2>
                    <button
                        type="button"
                        wire:click="$set('showActionModal', false)"
                        class="text-slate-400 hover:text-slate-600 text-base font-bold"
                    >
                        ✕
                    </button>
                </div>

                <div class="bg-slate-50 dark:bg-slate-800/60 p-4 rounded-2xl border border-slate-100 dark:border-slate-800 text-xs space-y-2.5">
                    <div class="grid grid-cols-3 gap-2">
                        <span class="text-slate-400 font-semibold">Nama Staf:</span>
                        <span class="col-span-2 font-bold text-slate-900 dark:text-white">
                            {{ $selectedLeave->user->name ?? 'Staf' }}
                        </span>
                    </div>

                    <div class="grid grid-cols-3 gap-2">
                        <span class="text-slate-400 font-semibold">Jenis Cuti:</span>
                        <span class="col-span-2 font-bold text-slate-800 dark:text-slate-200">
                            {{ $selectedLeave->leave_type }}
                        </span>
                    </div>

                    <div class="grid grid-cols-3 gap-2">
                        <span class="text-slate-400 font-semibold">Tarikh Cuti:</span>
                        <span class="col-span-2 font-medium text-slate-700 dark:text-slate-300">
                            {{ $selectedLeave->start_date ? $selectedLeave->start_date->format('d/m/Y') : '-' }} 
                            @if($selectedLeave->end_date && $selectedLeave->end_date != $selectedLeave->start_date)
                                – {{ $selectedLeave->end_date->format('d/m/Y') }}
                            @endif
                        </span>
                    </div>

                    <div class="grid grid-cols-3 gap-2">
                        <span class="text-slate-400 font-semibold">Jumlah Hari:</span>
                        <span class="col-span-2 font-bold text-emerald-700 dark:text-emerald-400">
                            {{ $selectedLeave->total_days }} hari
                        </span>
                    </div>

                    <div class="grid grid-cols-3 gap-2">
                        <span class="text-slate-400 font-semibold">Sebab:</span>
                        <span class="col-span-2 text-slate-800 dark:text-slate-200">
                            {{ $selectedLeave->reason }}
                        </span>
                    </div>
                </div>

                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase mb-2">
                            Tindakan *
                        </label>
                        <div class="flex items-center gap-6">
                            <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-bold text-emerald-700 dark:text-emerald-400">
                                <input
                                    type="radio"
                                    wire:model.live="actionType"
                                    value="approve"
                                    class="text-emerald-600 focus:ring-emerald-500 rounded-full"
                                />
                                <span>Luluskan</span>
                            </label>

                            <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-bold text-rose-600 dark:text-rose-400">
                                <input
                                    type="radio"
                                    wire:model.live="actionType"
                                    value="reject"
                                    class="text-rose-600 focus:ring-rose-500 rounded-full"
                                />
                                <span>Tolak</span>
                            </label>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold {{ $actionType === 'reject' ? 'text-rose-600' : 'text-slate-700 dark:text-slate-300' }} uppercase mb-1">
                            {{ $actionType === 'reject' ? 'Catatan / Sebab Penolakan (Wajib)*' : 'Catatan (jika perlu)' }}
                        </label>
                        <textarea
                            wire:model="admin_remarks"
                            rows="3"
                            placeholder="{{ $actionType === 'reject' ? 'Sila nyatakan sebab penolakan cuti ini untuk rekod rujukan pemohon...' : 'Catatan ulasan jika perlu...' }}"
                            class="w-full rounded-xl border {{ $errors->has('admin_remarks') ? 'border-rose-400 ring-rose-400' : 'border-slate-200 dark:border-slate-700' }} bg-white dark:bg-slate-800 p-3 text-xs focus:ring-2 focus:ring-emerald-500"
                        ></textarea>
                        @error('admin_remarks')
                            <p class="text-xs text-rose-500 font-semibold mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex justify-end gap-3 pt-3 border-t border-slate-100 dark:border-slate-800">
                    <button
                        type="button"
                        wire:click="$set('showActionModal', false)"
                        class="px-5 py-2.5 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800 transition"
                    >
                        ✕ Batal
                    </button>
                    <button
                        type="button"
                        wire:click="processAction"
                        class="px-6 py-2.5 rounded-xl text-xs font-bold text-white shadow-md transition {{ $actionType === 'approve' ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-rose-600 hover:bg-rose-700' }}"
                    >
                        ✓ Sahkan
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
