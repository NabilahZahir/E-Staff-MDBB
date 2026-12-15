<?php

use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\MedicalCertificate;
use App\Notifications\LeaveStatusChangedNotification;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('components.layouts.app')] class extends Component {
    public $activeTab = 'leaves'; // 'leaves' or 'mcs'
    public $status_filter = 'pending';
    public $leave_type_filter = 'all';
    public $search = '';

    // Action modal state matching Image 2 "Pengesahan Permohonan"
    public $selectedType = 'leave'; // 'leave' or 'mc'
    public $selectedItem = null;
    public $actionType = 'approve'; // 'approve' or 'reject'
    public $admin_remarks = '';
    public $showActionModal = false;
    public $successMessage = '';

    public $selectedRows = [];
    public $selectAll = false;

    public function updatedSelectAll($value)
    {
        if ($value) {
            $this->selectedRows = LeaveRequest::where('status', 'pending')->pluck('id')->map(fn ($id) => (string) $id)->toArray();
        } else {
            $this->selectedRows = [];
        }
    }

    public function quickApprove($id)
    {
        $leave = LeaveRequest::with('user')->findOrFail($id);
        $leave->update([
            'status' => 'approved',
            'admin_remarks' => 'Diluluskan oleh Pegawai Pelulus MDBB',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        if ($leave->user) {
            $user = $leave->user;
            $user->leave_balance = max(0, $user->leave_balance - $leave->total_days);
            $user->save();

            $year = $leave->start_date ? $leave->start_date->year : (int) date('Y');
            $balance = LeaveBalance::where('user_id', $user->id)
                ->where('year', $year)
                ->where(function ($q) use ($leave) {
                    if ($leave->leave_type_id) {
                        $q->where('leave_type_id', $leave->leave_type_id);
                    } else {
                        $q->whereHas('leaveType', fn ($sub) => $sub->where('name', $leave->leave_type));
                    }
                })
                ->first();

            if ($balance) {
                $balance->increment('used', $leave->total_days);
            }

            $user->notify(new LeaveStatusChangedNotification(
                title: __('Permohonan Cuti Diluluskan'),
                message: __('Permohonan :type anda telah diluluskan.', ['type' => $leave->leave_type]),
                status: 'approved',
            ));
        }

        $this->successMessage = 'Permohonan ' . ($leave->user->name ?? 'staf') . ' berjaya diluluskan.';
    }

    public function bulkApprove()
    {
        if (empty($this->selectedRows)) {
            return;
        }

        $count = 0;
        foreach ($this->selectedRows as $id) {
            $leave = LeaveRequest::with('user')->find($id);
            if ($leave && $leave->status === 'pending') {
                $leave->update([
                    'status' => 'approved',
                    'admin_remarks' => 'Diluluskan secara pukal oleh Pegawai Pelulus MDBB',
                    'approved_by' => auth()->id(),
                    'approved_at' => now(),
                ]);

                if ($leave->user) {
                    $user = $leave->user;
                    $user->leave_balance = max(0, $user->leave_balance - $leave->total_days);
                    $user->save();

                    $year = $leave->start_date ? $leave->start_date->year : (int) date('Y');
                    $balance = LeaveBalance::where('user_id', $user->id)
                        ->where('year', $year)
                        ->where(function ($q) use ($leave) {
                            if ($leave->leave_type_id) {
                                $q->where('leave_type_id', $leave->leave_type_id);
                            } else {
                                $q->whereHas('leaveType', fn ($sub) => $sub->where('name', $leave->leave_type));
                            }
                        })
                        ->first();

                    if ($balance) {
                        $balance->increment('used', $leave->total_days);
                    }

                    $user->notify(new LeaveStatusChangedNotification(
                        title: __('Permohonan Cuti Diluluskan'),
                        message: __('Permohonan :type anda telah diluluskan.', ['type' => $leave->leave_type]),
                        status: 'approved',
                    ));
                }
                $count++;
            }
        }

        $this->selectedRows = [];
    }

    public function openActionModal($type, $id, $action = 'approve')
    {
        $this->selectedType = $type;
        $this->actionType = $action;
        $this->admin_remarks = '';
        $this->resetErrorBag();

        if ($type === 'leave') {
            $this->selectedItem = LeaveRequest::with(['user.unit', 'leaveType'])->findOrFail($id);
        } else {
            $this->selectedItem = MedicalCertificate::with(['user.unit'])->findOrFail($id);
        }

        $this->showActionModal = true;
    }

    public function processAction()
    {
        if (! $this->selectedItem) {
            return;
        }

        // Validation: Rejection MUST have reason
        if ($this->actionType === 'reject' && empty(trim($this->admin_remarks))) {
            $this->addError('admin_remarks', 'Sebab penolakan wajib diisi untuk rekod rujukan pemohon cuti.');
            return;
        }

        $newStatus = $this->actionType === 'approve' ? 'approved' : 'rejected';

        if ($this->selectedType === 'leave') {
            $updateData = [
                'status' => $newStatus,
                'admin_remarks' => $this->admin_remarks,
                'approved_by' => auth()->id(),
                'approved_at' => now(),
            ];

            if ($newStatus === 'rejected') {
                $updateData['rejection_reason'] = $this->admin_remarks;
            }

            $this->selectedItem->update($updateData);

            // Deduct leave balance if approved
            if ($newStatus === 'approved' && $this->selectedItem->user) {
                $user = $this->selectedItem->user;
                $user->leave_balance = max(0, $user->leave_balance - $this->selectedItem->total_days);
                $user->save();

                // Increment used count in leave_balances table
                $year = $this->selectedItem->start_date ? $this->selectedItem->start_date->year : (int) date('Y');
                $balance = LeaveBalance::where('user_id', $user->id)
                    ->where('year', $year)
                    ->where(function ($q) {
                        if ($this->selectedItem->leave_type_id) {
                            $q->where('leave_type_id', $this->selectedItem->leave_type_id);
                        } else {
                            $q->whereHas('leaveType', fn ($sub) => $sub->where('name', $this->selectedItem->leave_type));
                        }
                    })
                    ->first();

                if ($balance) {
                    $balance->increment('used', $this->selectedItem->total_days);
                }
            }

            if ($this->selectedItem->user) {
                $statusTitle = $newStatus === 'approved'
                    ? __('Permohonan Cuti Diluluskan')
                    : __('Permohonan Cuti Ditolak');
                $statusMsg = $newStatus === 'approved'
                    ? __('Permohonan :type anda telah diluluskan.', ['type' => $this->selectedItem->leave_type])
                    : __('Permohonan :type anda ditolak: :reason', ['type' => $this->selectedItem->leave_type, 'reason' => $this->admin_remarks]);
                $this->selectedItem->user->notify(new LeaveStatusChangedNotification(
                    title: $statusTitle,
                    message: $statusMsg,
                    status: $newStatus,
                ));
            }

            $this->successMessage = 'Permohonan cuti berjaya dikemaskini kepada ' . strtoupper($newStatus) . '.';
        } else {
            $this->selectedItem->update([
                'status' => $newStatus,
                'admin_remarks' => $this->admin_remarks,
                'approved_by' => auth()->id(),
                'approved_at' => now(),
            ]);

            $this->successMessage = 'Rekod Sijil Sakit (MC) berjaya dikemaskini kepada ' . strtoupper($newStatus) . '.';
        }

        $this->showActionModal = false;
    }

    public function with(): array
    {
        $leaveQuery = LeaveRequest::with(['user.unit', 'leaveType'])->latest();
        $mcQuery = MedicalCertificate::with(['user.unit'])->latest();

        if ($this->search) {
            $leaveQuery->whereHas('user', function ($q) {
                $q->where('name', 'like', '%' . $this->search . '%')
                  ->orWhere('staff_id', 'like', '%' . $this->search . '%')
                  ->orWhere('department', 'like', '%' . $this->search . '%');
            });

            $mcQuery->whereHas('user', function ($q) {
                $q->where('name', 'like', '%' . $this->search . '%')
                  ->orWhere('staff_id', 'like', '%' . $this->search . '%')
                  ->orWhere('department', 'like', '%' . $this->search . '%');
            });
        }

        if ($this->leave_type_filter !== 'all') {
            $leaveQuery->where(function ($q) {
                $q->where('leave_type_id', $this->leave_type_filter)
                  ->orWhere('leave_type', $this->leave_type_filter);
            });
        }

        if ($this->status_filter !== 'all') {
            $leaveQuery->where('status', $this->status_filter);
            $mcQuery->where('status', $this->status_filter);
        }

        return [
            'leaves' => $leaveQuery->get(),
            'mcs' => $mcQuery->get(),
            'leaveTypes' => LeaveType::where('is_active', true)->get(),
            'pendingLeavesCount' => LeaveRequest::where('status', 'pending')->count(),
            'pendingMcsCount' => MedicalCertificate::where('status', 'pending')->count(),
            'approvedLeavesCount' => LeaveRequest::where('status', 'approved')->count(),
            'rejectedLeavesCount' => LeaveRequest::where('status', 'rejected')->count(),
        ];
    }
}; ?>

<div class="p-6 md:p-8 space-y-6 max-w-7xl mx-auto">
    <!-- Header Title (matching Image 2 Panel 5) -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <h1 class="text-2xl md:text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight">
                Permohonan Cuti
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                Pengesahan kelulusan permohonan cuti dan semakan dokumen staf MDBB
            </p>
        </div>

        <!-- Mode Toggle (Leaves / MC) -->
        <div class="flex items-center gap-2 bg-slate-100 dark:bg-slate-800 p-1 rounded-xl">
            <button
                type="button"
                wire:click="$set('activeTab', 'leaves')"
                class="px-4 py-2 rounded-lg text-xs font-bold transition {{ $activeTab === 'leaves' ? 'bg-white dark:bg-slate-700 text-blue-700 dark:text-white shadow-xs' : 'text-slate-600 dark:text-slate-400' }}"
            >
                Cuti Staf @if($pendingLeavesCount > 0) <span class="ml-1 px-1.5 py-0.5 bg-amber-400 text-amber-950 rounded-full text-[10px]">{{ $pendingLeavesCount }}</span> @endif
            </button>
            <button
                type="button"
                wire:click="$set('activeTab', 'mcs')"
                class="px-4 py-2 rounded-lg text-xs font-bold transition {{ $activeTab === 'mcs' ? 'bg-white dark:bg-slate-700 text-blue-700 dark:text-white shadow-xs' : 'text-slate-600 dark:text-slate-400' }}"
            >
                Sijil Sakit (MC) @if($pendingMcsCount > 0) <span class="ml-1 px-1.5 py-0.5 bg-amber-400 text-amber-950 rounded-full text-[10px]">{{ $pendingMcsCount }}</span> @endif
            </button>
        </div>
    </div>

    @if($successMessage)
        <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-xs sm:text-sm font-semibold flex justify-between items-center shadow-xs">
            <span class="flex items-center gap-2">
                <span>✅</span> {{ $successMessage }}
            </span>
            <button wire:click="$set('successMessage', '')" class="text-emerald-700 hover:underline font-bold text-xs">✕ Tutup</button>
        </div>
    @endif

    <!-- Search & Filters Bar (matching Image 2 Panel 5) -->
    <div class="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-xs flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3">
        <!-- Search input -->
        <div class="relative flex-1">
            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                </svg>
            </div>
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Cari nama staf..."
                class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/60 pl-10 pr-3.5 py-2 text-xs text-slate-900 dark:text-white placeholder-slate-400 focus:border-blue-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-600/20"
            />
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <!-- Leave Type Filter -->
            @if($activeTab === 'leaves')
                <select
                    wire:model.live="leave_type_filter"
                    class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                >
                    <option value="all">Semua Jenis Cuti</option>
                    @foreach($leaveTypes as $lt)
                        <option value="{{ $lt->id }}">{{ $lt->name }}</option>
                    @endforeach
                </select>
            @endif

            <!-- Status Filter Dropdown -->
            <select
                wire:model.live="status_filter"
                class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
            >
                <option value="pending">Menunggu</option>
                <option value="approved">Diluluskan</option>
                <option value="rejected">Ditolak</option>
                <option value="all">Semua Status</option>
            </select>
        </div>
    </div>

    <!-- Bulk Actions Banner (When checkboxes are selected) -->
    @if(count($selectedRows) > 0)
        <div class="p-3.5 bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800 rounded-2xl flex items-center justify-between text-xs shadow-xs animate-in fade-in duration-200">
            <span class="font-bold text-blue-900 dark:text-blue-200 flex items-center gap-2">
                <span>☑️</span> <strong>{{ count($selectedRows) }}</strong> permohonan staf telah dipilih
            </span>
            <div class="flex items-center gap-2">
                <button
                    type="button"
                    wire:click="bulkApprove"
                    class="px-4 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-xs transition hover:scale-105 active:scale-95"
                >
                    ✓ Luluskan Semua Yang Dipilih
                </button>
                <button
                    type="button"
                    wire:click="$set('selectedRows', [])"
                    class="px-3 py-1.5 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-semibold transition"
                >
                    Batal Pilihan
                </button>
            </div>
        </div>
    @endif

    <!-- Table: Permohonan Cuti (matching Image 2 Panel 5) -->
    @if($activeTab === 'leaves')
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800/50 text-slate-500 uppercase text-[11px] font-bold tracking-wider">
                        <tr>
                            <th class="px-4 py-3.5 w-10 text-center">
                                <input
                                    type="checkbox"
                                    wire:model.live="selectAll"
                                    class="rounded border-slate-300 text-blue-600 focus:ring-blue-500 cursor-pointer"
                                    title="Pilih Semua Pending"
                                />
                            </th>
                            <th class="px-4 py-3.5 w-12">#</th>
                            <th class="px-5 py-3.5">Nama Staf</th>
                            <th class="px-5 py-3.5">Jenis Cuti</th>
                            <th class="px-5 py-3.5">Tarikh Cuti</th>
                            <th class="px-4 py-3.5 text-center">Bil. Hari</th>
                            <th class="px-5 py-3.5">Status</th>
                            <th class="px-5 py-3.5 text-right">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                        @forelse($leaves as $index => $leave)
                            <tr
                                wire:click="openActionModal('leave', {{ $leave->id }}, '{{ $leave->status === 'pending' ? 'approve' : 'approve' }}')"
                                class="hover:bg-blue-50/50 dark:hover:bg-slate-800/40 transition cursor-pointer group"
                                title="Klik untuk semak permohonan staf"
                            >
                                <td class="px-4 py-3.5 text-center" wire:click.stop>
                                    <input
                                        type="checkbox"
                                        wire:model.live="selectedRows"
                                        value="{{ $leave->id }}"
                                        class="rounded border-slate-300 text-blue-600 focus:ring-blue-500 cursor-pointer"
                                    />
                                </td>
                                <td class="px-4 py-3.5 font-mono text-slate-400">
                                    {{ $index + 1 }}
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="font-bold text-slate-900 dark:text-white group-hover:text-blue-600 transition">{{ $leave->user->name ?? 'Staf' }}</div>
                                    <span class="text-[10px] text-slate-400 font-mono">{{ $leave->user->staff_id ?? '-' }} • {{ $leave->user->unit->name ?? ($leave->user->department ?? '-') }}</span>
                                </td>
                                <td class="px-5 py-3.5 font-semibold text-slate-700 dark:text-slate-300">
                                    {{ $leave->leave_type }}
                                </td>
                                <td class="px-5 py-3.5 text-slate-600 dark:text-slate-300">
                                    {{ $leave->start_date ? $leave->start_date->format('d/m/Y') : '-' }} 
                                    @if($leave->end_date && $leave->end_date != $leave->start_date)
                                        – {{ $leave->end_date->format('d/m/Y') }}
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-center font-bold text-slate-800 dark:text-slate-200">
                                    {{ $leave->total_days }}
                                </td>
                                <td class="px-5 py-3.5">
                                    @if($leave->status === 'pending')
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300">
                                            Menunggu
                                        </span>
                                    @elseif($leave->status === 'approved')
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300">
                                            Diluluskan
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300">
                                            Ditolak
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-right space-x-1.5" wire:click.stop>
                                    @if($leave->status === 'pending')
                                        <button
                                            type="button"
                                            wire:click="quickApprove({{ $leave->id }})"
                                            class="px-2.5 py-1 rounded-lg bg-emerald-100 hover:bg-emerald-200 text-emerald-800 font-bold text-[10px] transition shadow-2xs hover:scale-105 active:scale-95"
                                            title="Luluskan Serta-merta"
                                        >
                                            ✓ Lulus
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="openActionModal('leave', {{ $leave->id }}, 'reject')"
                                            class="px-2.5 py-1 rounded-lg bg-rose-100 hover:bg-rose-200 text-rose-800 font-bold text-[10px] transition shadow-2xs hover:scale-105 active:scale-95"
                                            title="Tolak Permohonan"
                                        >
                                            ✕ Tolak
                                        </button>
                                    @endif
                                    <button
                                        type="button"
                                        wire:click="openActionModal('leave', {{ $leave->id }}, '{{ $leave->status === 'pending' ? 'approve' : ($leave->status === 'approved' ? 'approve' : 'reject') }}')"
                                        class="p-1.5 rounded-lg bg-slate-100 hover:bg-blue-50 text-slate-600 hover:text-blue-600 dark:bg-slate-800 dark:text-slate-300 transition"
                                        title="Buka Borang Pengesahan"
                                    >
                                        <svg class="w-4 h-4 inline" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                        </svg>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="p-8 text-center text-slate-400 text-xs">
                                    Tiada rekod permohonan cuti ditemui bagi penapis semasa.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <!-- Table: Sijil Sakit (MC) -->
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800/50 text-slate-500 uppercase text-[11px] font-bold tracking-wider">
                        <tr>
                            <th class="px-5 py-3.5">Nama Staf</th>
                            <th class="px-5 py-3.5">Klinik / Hospital</th>
                            <th class="px-5 py-3.5">Tarikh</th>
                            <th class="px-4 py-3.5 text-center">Bil. Hari</th>
                            <th class="px-5 py-3.5">Dokumen</th>
                            <th class="px-5 py-3.5">Status</th>
                            <th class="px-5 py-3.5 text-right">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                        @forelse($mcs as $mc)
                            <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40 transition">
                                <td class="px-5 py-3.5">
                                    <div class="font-bold text-slate-900 dark:text-white">{{ $mc->user->name ?? 'Staf' }}</div>
                                    <span class="text-[10px] text-slate-400 font-mono">{{ $mc->user->staff_id ?? '-' }}</span>
                                </td>
                                <td class="px-5 py-3.5 font-semibold text-slate-700 dark:text-slate-300">
                                    {{ $mc->clinic_name }}
                                </td>
                                <td class="px-5 py-3.5 text-slate-600 dark:text-slate-300">
                                    {{ $mc->mc_date ? $mc->mc_date->format('d/m/Y') : '-' }}
                                    @if($mc->end_date && $mc->end_date != $mc->mc_date)
                                        – {{ $mc->end_date->format('d/m/Y') }}
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-center font-bold text-slate-800 dark:text-slate-200">
                                    {{ $mc->total_days }}
                                </td>
                                <td class="px-5 py-3.5">
                                    @if($mc->document_path)
                                        <a href="{{ Storage::url($mc->document_path) }}" target="_blank" class="text-blue-600 hover:underline font-bold">
                                            📄 Buka Fail
                                        </a>
                                    @else
                                        <span class="text-slate-400">Tiada</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5">
                                    @if($mc->status === 'pending')
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800">
                                            Menunggu
                                        </span>
                                    @elseif($mc->status === 'approved')
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800">
                                            Disahkan
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-rose-100 text-rose-800">
                                            Ditolak
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <button
                                        type="button"
                                        wire:click="openActionModal('mc', {{ $mc->id }}, 'approve')"
                                        class="p-2 rounded-lg bg-slate-100 hover:bg-blue-50 text-slate-600 hover:text-blue-600 transition"
                                    >
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                        </svg>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="p-8 text-center text-slate-400 text-xs">
                                    Tiada rekod Sijil Sakit (MC) ditemui.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Modal: Pengesahan Permohonan (matching Image 2 Panel 5) -->
    @if($showActionModal && $selectedItem)
        <div class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white dark:bg-slate-900 rounded-3xl max-w-xl w-full p-6 sm:p-7 shadow-2xl border border-slate-200 dark:border-slate-800 space-y-5">
                <!-- Modal Header -->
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

                <!-- Details List matching Image 2 Panel 5 -->
                <div class="bg-slate-50 dark:bg-slate-800/60 p-4 rounded-2xl border border-slate-100 dark:border-slate-800 text-xs space-y-2.5">
                    <div class="grid grid-cols-3 gap-2">
                        <span class="text-slate-400 font-semibold">Nama Staf:</span>
                        <span class="col-span-2 font-bold text-slate-900 dark:text-white">
                            {{ $selectedItem->user->name ?? 'Staf' }}
                        </span>
                    </div>

                    @if($selectedType === 'leave')
                        <div class="grid grid-cols-3 gap-2">
                            <span class="text-slate-400 font-semibold">Jenis Cuti:</span>
                            <span class="col-span-2 font-bold text-slate-800 dark:text-slate-200">
                                {{ $selectedItem->leave_type }}
                            </span>
                        </div>

                        <div class="grid grid-cols-3 gap-2">
                            <span class="text-slate-400 font-semibold">Tarikh Cuti:</span>
                            <span class="col-span-2 font-medium text-slate-700 dark:text-slate-300">
                                {{ $selectedItem->start_date ? $selectedItem->start_date->format('d/m/Y') : '-' }} 
                                @if($selectedItem->end_date && $selectedItem->end_date != $selectedItem->start_date)
                                    – {{ $selectedItem->end_date->format('d/m/Y') }}
                                @endif
                            </span>
                        </div>

                        <div class="grid grid-cols-3 gap-2">
                            <span class="text-slate-400 font-semibold">Jumlah Hari:</span>
                            <span class="col-span-2 font-bold text-emerald-700 dark:text-emerald-400">
                                {{ $selectedItem->total_days }} hari
                            </span>
                        </div>

                        <div class="grid grid-cols-3 gap-2">
                            <span class="text-slate-400 font-semibold">Sebab:</span>
                            <span class="col-span-2 text-slate-800 dark:text-slate-200">
                                {{ $selectedItem->reason }}
                            </span>
                        </div>

                        @if($selectedItem->document_path)
                            <div class="grid grid-cols-3 gap-2 pt-1 border-t border-slate-200/60 dark:border-slate-700">
                                <span class="text-slate-400 font-semibold">Dokumen:</span>
                                <span class="col-span-2">
                                    <a href="{{ Storage::url($selectedItem->document_path) }}" target="_blank" class="text-blue-600 hover:underline font-bold">
                                        📄 Buka Dokumen Sokongan
                                    </a>
                                </span>
                            </div>
                        @endif
                    @else
                        <div class="grid grid-cols-3 gap-2">
                            <span class="text-slate-400 font-semibold">Klinik:</span>
                            <span class="col-span-2 font-bold text-slate-800 dark:text-slate-200">
                                {{ $selectedItem->clinic_name }}
                            </span>
                        </div>
                        <div class="grid grid-cols-3 gap-2">
                            <span class="text-slate-400 font-semibold">Jumlah Hari:</span>
                            <span class="col-span-2 font-bold text-emerald-700 dark:text-emerald-400">
                                {{ $selectedItem->total_days }} hari
                            </span>
                        </div>
                    @endif
                </div>

                <!-- Form: Tindakan (Radio: Luluskan / Tolak) matching Image 2 Panel 5 -->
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

                    <!-- Catatan (jika perlu) -->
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

                <!-- Footer Buttons: Batal & Sahkan -->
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
