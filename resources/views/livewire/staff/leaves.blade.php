<?php

use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\User;
use App\Notifications\LeaveStatusChangedNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\Notification;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Volt\Component;
use Livewire\WithFileUploads;

new #[Layout('components.layouts.staff-dashboard')] class extends Component {
    use WithFileUploads;

    #[Url]
    public $activeTab = 'history'; // 'history', 'apply', 'balance'

    #[Url]
    public ?int $selectedYear = null;

    public $leave_type = '';
    public $leave_type_id = null;
    public $start_date = null;
    public $end_date = null;
    public $reason = '';
    public $document = null;
    public $status_filter = 'all';
    public $calculatedDays = null;

    public $showApplyModal = false;
    public $showDetailModal = false;
    public $selectedLeave = null;
    public $successMessage = '';

    protected function rules(): array
    {
        return [
            'leave_type' => 'required|string',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'required|string|min:5',
            'document' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ];
    }

    public function getAvailableYears(): array
    {
        $currentYear = (int) date('Y');
        $earliestRecord = LeaveRequest::where('user_id', auth()->id())->min('start_date');
        $earliest = $earliestRecord ? (int) substr($earliestRecord, 0, 4) : $currentYear - 2;
        $minYear = min($earliest, $currentYear - 2, 2024);
        $maxYear = $currentYear + 5;

        return range($minYear, $maxYear);
    }

    public function mount(): void
    {
        if (request()->has('activeTab')) {
            $this->activeTab = request('activeTab');
        }

        $currentYear = (int) date('Y');
        $availableYears = $this->getAvailableYears();
        if ($this->selectedYear === null || ! in_array($this->selectedYear, $availableYears, true)) {
            $this->selectedYear = $currentYear;
        }

        $this->calculateTotalDays();
    }

    public function updatedSelectedYear($val): void
    {
        $year = (int) $val;
        if (in_array($year, $this->getAvailableYears(), true)) {
            $this->selectedYear = $year;
        } else {
            $this->selectedYear = (int) date('Y');
        }
    }

    public function updatedStartDate(): void
    {
        if ($this->start_date && $this->end_date && $this->end_date < $this->start_date) {
            $this->end_date = null;
        }
        $this->calculateTotalDays();
    }

    public function updatedEndDate(): void
    {
        if ($this->start_date && $this->end_date && $this->end_date < $this->start_date) {
            $this->addError('end_date', 'Tarikh tamat tidak boleh lebih awal daripada tarikh mula.');
            $this->calculatedDays = null;
            return;
        }
        $this->resetErrorBag('end_date');
        $this->calculateTotalDays();
    }

    public function updatedLeaveTypeId($val): void
    {
        $type = LeaveType::find($val);
        if ($type) {
            $this->leave_type = $type->name;
        } else {
            $this->leave_type = '';
        }
    }

    public function calculateTotalDays(): ?int
    {
        try {
            if ($this->start_date && $this->end_date) {
                $start = Carbon::parse($this->start_date)->startOfDay();
                $end = Carbon::parse($this->end_date)->startOfDay();
                if ($end->greaterThanOrEqualTo($start)) {
                    $this->calculatedDays = (int) $start->diffInDays($end) + 1;
                    return $this->calculatedDays;
                }
            }
        } catch (\Exception $e) {
            // Ignore parse errors while typing
        }

        $this->calculatedDays = null;
        return null;
    }

    public function submitLeave(): void
    {
        // 1. Resolve leave type if not already resolved
        if ($this->leave_type_id && empty($this->leave_type)) {
            $type = LeaveType::find($this->leave_type_id);
            if ($type) {
                $this->leave_type = $type->name;
            }
        } elseif (! empty($this->leave_type) && ! $this->leave_type_id) {
            $type = LeaveType::where('name', $this->leave_type)->first();
            if ($type) {
                $this->leave_type_id = $type->id;
            }
        }

        $this->validate();

        $user = auth()->user();
        $days = $this->calculateTotalDays();

        if (! $days || $days <= 0) {
            $this->addError('end_date', 'Sila pastikan tarikh mula dan tarikh tamat adalah sah.');
            return;
        }

        $type = null;
        if ($this->leave_type_id) {
            $type = LeaveType::find($this->leave_type_id);
        }
        if (! $type && $this->leave_type) {
            $type = LeaveType::where('name', $this->leave_type)->first();
            if ($type) {
                $this->leave_type_id = $type->id;
            }
        }

        // 2. Validate document requirement if specified by leave type
        if ($type && $type->requires_document && ! $this->document) {
            $this->addError('document', "Jenis cuti '{$type->name}' mewajibkan muat naik dokumen sokongan rasmi (cth: Sijil Sakit / Surat Kuarantin / Surat Rasmi).");
            return;
        }

        // 3. Overlap checking (mencegah permohonan bertindih)
        $overlapping = LeaveRequest::where('user_id', $user->id)
            ->whereIn('status', ['pending', 'approved'])
            ->where(function ($q) {
                $q->whereBetween('start_date', [$this->start_date, $this->end_date])
                    ->orWhereBetween('end_date', [$this->start_date, $this->end_date])
                    ->orWhere(function ($sub) {
                        $sub->where('start_date', '<=', $this->start_date)
                            ->where('end_date', '>=', $this->end_date);
                    });
            })
            ->first();

        if ($overlapping) {
            $statusLabel = $overlapping->status === 'approved' ? 'Telah Diluluskan' : 'Sedang Menunggu Kelulusan';
            $this->addError('start_date', "Permohonan bertindih! Anda telah memohon cuti pada tarikh {$overlapping->start_date->format('d/m/Y')} hingga {$overlapping->end_date->format('d/m/Y')} ({$statusLabel}).");
            return;
        }

        // 4. Balance checking (menghalang permohonan melebihi baki yang dibenarkan)
        $availableDays = $user->getAvailableDaysForType($type ?: $this->leave_type);
        if ($days > $availableDays) {
            $typeName = $type ? $type->name : $this->leave_type;
            $this->addError('end_date', "Permohonan melebihi baki! Anda memohon {$days} hari, namun baki bagi '{$typeName}' hanya tinggal {$availableDays} hari mengikut rekod MDBB.");
            return;
        }

        // 5. Store document if attached
        $docPath = null;
        if ($this->document) {
            $docPath = $this->document->store('leave-documents', 'public');
        }

        // 6. Create leave request with 'pending' status (Pending does NOT deduct balance!)
        $leaveRequest = LeaveRequest::create([
            'user_id' => $user->id,
            'leave_type' => $this->leave_type,
            'leave_type_id' => $this->leave_type_id,
            'start_date' => $this->start_date,
            'end_date' => $this->end_date,
            'total_days' => $days,
            'reason' => $this->reason,
            'document_path' => $docPath,
            'status' => 'pending',
        ]);

        $user->notify(new LeaveStatusChangedNotification(
            title: __('Permohonan Cuti Dihantar'),
            message: __('Permohonan :type anda selama :days hari telah diterima untuk semakan.', [
                'type' => $this->leave_type,
                'days' => $days,
            ]),
            status: 'pending',
        ));

        $admins = User::where('role', 'admin')->where('is_active', true)->get();
        if ($admins->isNotEmpty()) {
            Notification::send($admins, new LeaveStatusChangedNotification(
                title: __('Permohonan Cuti Baharu'),
                message: __(':name telah menghantar permohonan :type (:days hari).', [
                    'name' => $user->name,
                    'type' => $this->leave_type,
                    'days' => $days,
                ]),
                status: 'pending',
                url: route('admin.leaves-mcs'),
            ));
        }

        $this->reset(['reason', 'document', 'start_date', 'end_date', 'leave_type_id', 'leave_type']);
        $this->calculatedDays = null;
        $this->showApplyModal = false;
        $this->activeTab = 'history';
        $this->successMessage = 'Permohonan cuti berjaya dihantar ke Pegawai Pelulus MDBB dengan status Menunggu (Pending). Baki belum ditolak sehingga diluluskan.';
        session()->flash('message', $this->successMessage);
    }

    public function viewDetails($id): void
    {
        $this->selectedLeave = LeaveRequest::with('approver')->where('user_id', auth()->id())->findOrFail($id);
        $this->showDetailModal = true;
    }

    public function applyForType($typeId): void
    {
        $type = LeaveType::find($typeId);
        if ($type) {
            $this->leave_type_id = $type->id;
            $this->leave_type = $type->name;
        }
        $this->activeTab = 'apply';
        $this->calculateTotalDays();
    }

    public function filterByStatus($status): void
    {
        $this->status_filter = $status;
        $this->activeTab = 'history';
    }

    public function cancelLeave($id): void
    {
        $leave = LeaveRequest::where('user_id', auth()->id())
            ->where('status', 'pending')
            ->findOrFail($id);

        $leave->delete();
        $this->showDetailModal = false;
        $this->selectedLeave = null;
        $this->successMessage = 'Permohonan cuti berjaya dibatalkan.';
    }

    public function with(): array
    {
        $user = auth()->user();
        if (! $user) {
            return [];
        }

        $year = $this->selectedYear ?? (int) date('Y');
        $currentYear = (int) date('Y');

        $query = LeaveRequest::where('user_id', $user->id)->latest();

        if ($this->status_filter !== 'all') {
            $query->where('status', $this->status_filter);
        }

        $leaveTypes = LeaveType::where('is_active', true)->get();

        $balances = LeaveBalance::with('leaveType')
            ->where('user_id', $user->id)
            ->where('year', $year)
            ->get();

        $usedLeaveDays = (int) LeaveRequest::where('user_id', $user->id)
            ->where('status', 'approved')
            ->whereYear('start_date', $year)
            ->sum('total_days');

        $pendingLeavesCount = (int) LeaveRequest::where('user_id', $user->id)
            ->where('status', 'pending')
            ->whereYear('start_date', $year)
            ->count();

        $pendingLeaveDays = (int) LeaveRequest::where('user_id', $user->id)
            ->where('status', 'pending')
            ->whereYear('start_date', $year)
            ->sum('total_days');

        // Build leave balance table data and compute exact sums
        $tableRows = [];
        $totalEntitlementSum = 0;
        $totalUsedSum = 0;
        $totalRemainingSum = 0;

        foreach ($leaveTypes as $type) {
            $bal = $balances->firstWhere('leave_type_id', $type->id);
            if ($bal) {
                $entitlement = (int) $bal->entitlement + (int) $bal->brought_forward;
                $used = (int) $bal->used;
                $remaining = $bal->remaining;
            } elseif ($year === $currentYear) {
                $entitlement = ($type->code === 'CR') ? (int) ($user->leave_balance ?? $type->days_allowed) : (int) $type->days_allowed;
                $used = (int) LeaveRequest::where('user_id', $user->id)
                    ->where(fn ($q) => $q->where('leave_type_id', $type->id)->orWhere('leave_type', $type->name))
                    ->where('status', 'approved')
                    ->whereYear('start_date', $year)
                    ->sum('total_days');
                $remaining = max(0, $entitlement - $used);
            } else {
                $entitlement = 0;
                $used = 0;
                $remaining = 0;
            }

            $percentage = $entitlement > 0 ? (int) round(($remaining / $entitlement) * 100) : 0;
            $percentage = min(100, max(0, $percentage));

            // Syarat & Dokumen requirement text label
            if ($type->code === 'CS') {
                $docRequirement = 'Wajib (MC)';
                $isDocRequired = true;
            } elseif ($type->requires_document) {
                $docRequirement = 'Wajib';
                $isDocRequired = true;
            } else {
                $docRequirement = 'Tidak wajib';
                $isDocRequired = false;
            }

            $totalEntitlementSum += $entitlement;
            $totalUsedSum += $used;
            $totalRemainingSum += $remaining;

            $tableRows[] = [
                'type' => $type,
                'entitlement' => $entitlement,
                'used' => $used,
                'remaining' => $remaining,
                'percentage' => $percentage,
                'docRequirement' => $docRequirement,
                'isDocRequired' => $isDocRequired,
            ];
        }

        return [
            'leaves' => $query->get(),
            'user' => $user,
            'leaveTypes' => $leaveTypes,
            'balances' => $balances,
            'currentYear' => $currentYear,
            'selectedYear' => $year,
            'availableYears' => $this->getAvailableYears(),
            'usedLeaveDays' => $usedLeaveDays,
            'pendingLeavesCount' => $pendingLeavesCount,
            'pendingLeaveDays' => $pendingLeaveDays,
            'availableAnnualLeave' => $user->getAvailableDaysForType('Cuti Rehat', $year),
            'tableRows' => $tableRows,
            'totalEntitlementSum' => $totalEntitlementSum,
            'totalUsedSum' => $totalUsedSum,
            'totalRemainingSum' => $totalRemainingSum,
        ];
    }
}; ?>

<div class="flex-1 flex flex-col bg-[#f8fafc] dark:bg-slate-950 text-slate-900 dark:text-slate-100 transition-colors duration-200">
    <!-- Top Header Bar with Breadcrumb, Year Selector, Notifications & User Profile -->
    <header class="bg-white dark:bg-[#0e1b33] border-b border-slate-200/80 dark:border-[#233558] h-16 px-6 md:px-8 flex items-center justify-between sticky top-0 z-30 shadow-2xs transition-colors duration-200">
        <!-- Left: Hamburger toggle (mobile) + Breadcrumbs -->
        <div class="flex items-center gap-3">
            <button 
                @click="mobileSidebarOpen = true" 
                type="button" 
                class="lg:hidden p-2 rounded-lg text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-white/10 transition"
                aria-label="{{ __('Buka Menu') }}"
            >
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                </svg>
            </button>
            
            <nav class="flex items-center gap-2 text-xs md:text-sm font-medium">
                <a href="{{ route('staff.dashboard') }}" wire:navigate class="text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white transition">{{ __('Utama') }}</a>
                <span class="text-slate-400">/</span>
                <span class="text-slate-900 dark:text-white font-bold">
                    {{ $activeTab === 'apply' ? __('Mohon Cuti') : ($activeTab === 'balance' ? __('Baki Cuti') : __('Sejarah Cuti')) }}
                </span>
            </nav>
        </div>

        <!-- Right: Year Selector (Baki Cuti) + Notification Bell + User Profile -->
        <div class="flex items-center gap-3 sm:gap-4">
            @if($activeTab === 'balance')
                <!-- Year Selector Dropdown matching Reference Screenshot -->
                <div class="relative flex items-center bg-white dark:bg-[#13233f] border border-slate-200 dark:border-[#2c426b] rounded-xl px-3 py-1.5 shadow-2xs hover:border-slate-300 transition">
                    <select 
                        wire:model.live="selectedYear" 
                        class="bg-transparent border-none text-xs sm:text-[13px] font-bold text-slate-800 dark:text-slate-100 pr-5 py-0 focus:ring-0 focus:outline-hidden cursor-pointer"
                        aria-label="{{ __('Pilih Tahun') }}"
                    >
                        @foreach($availableYears as $yr)
                            <option value="{{ $yr }}" class="dark:bg-[#0e1b33]">{{ __('Tahun') }} {{ $yr }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            <!-- Notification Bell Icon with Badge -->
            <a 
                href="{{ route('notifications.index') }}" 
                wire:navigate
                class="relative p-2 rounded-xl text-slate-600 dark:text-slate-300 hover:text-blue-600 dark:hover:text-blue-400 hover:bg-slate-100 dark:hover:bg-white/10 transition"
                title="{{ __('Pusat Notifikasi') }}"
            >
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                </svg>
                <span class="absolute top-1.5 right-1.5 w-2.5 h-2.5 rounded-full bg-rose-500 ring-2 ring-white dark:ring-[#0e1b33]"></span>
            </a>

            <!-- Authenticated User Profile Summary -->
            <a 
                href="{{ route('settings.profile') }}" 
                wire:navigate
                class="flex items-center gap-2.5 pl-2 hover:opacity-85 transition"
            >
                @if($user->profile_photo_url)
                    <img src="{{ $user->profile_photo_url }}" alt="{{ $user->name }}" class="w-8 h-8 rounded-full object-cover ring-1 ring-slate-200 dark:ring-[#2c426b] shrink-0" />
                @endif
                <div class="hidden sm:flex flex-col leading-tight text-right">
                    <span class="font-extrabold text-[12.5px] text-slate-900 dark:text-white">{{ $user->name }}</span>
                    <span class="text-[11px] text-slate-500 dark:text-slate-400 font-medium">{{ $user->designation ?? ($user->role === 'admin' ? 'Pegawai Pentadbiran' : 'Staf MDBB') }}</span>
                </div>
                <svg class="w-3.5 h-3.5 text-slate-400 hidden sm:block" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                </svg>
            </a>
        </div>
    </header>

    <!-- Main Content Body -->
    <main class="w-full max-w-[1440px] mx-auto px-6 md:px-8 py-5 md:py-6 space-y-6">
        @if(session()->has('message'))
            <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm font-semibold flex justify-between items-center shadow-2xs">
                <div class="flex items-center gap-2">
                    <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                    <span>{{ session('message') }}</span>
                </div>
                <button type="button" wire:click="$refresh" class="text-emerald-700 hover:text-emerald-900 font-bold text-xs">Tutup</button>
            </div>
        @endif

        @if($successMessage && !session()->has('message'))
            <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm font-semibold flex justify-between items-center shadow-2xs">
                <div class="flex items-center gap-2">
                    <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                    <span>{{ $successMessage }}</span>
                </div>
                <button type="button" wire:click="$set('successMessage', '')" class="text-emerald-700 hover:text-emerald-900 font-bold text-xs">Tutup</button>
            </div>
        @endif

        {{-- ========================================================================= --}}
        {{-- TAB: MOHON CUTI (Approved Visual Design matching Reference Screenshot)   --}}
        {{-- ========================================================================= --}}
        @if($activeTab === 'apply')
            <!-- Decorative MDBB Hero Banner -->
            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-[#0d1b2a] via-[#0f2d4e] to-[#047857] text-white w-full min-h-[130px] md:min-h-[145px] p-6 md:px-8 md:py-6 shadow-sm border border-slate-200/50 flex flex-col md:flex-row items-start md:items-center justify-between gap-5">
                <div class="relative z-10 flex items-center gap-4 max-w-xl">
                    <div>
                        <h1 class="text-2xl md:text-[28px] font-extrabold tracking-tight text-white leading-tight">
                            {{ __('Permohonan Cuti') }}
                        </h1>
                        <p class="text-xs md:text-sm text-slate-200/90 mt-1 font-medium leading-relaxed">
                            {{ __('Hantar permohonan cuti anda untuk kelulusan pegawai.') }}
                        </p>
                    </div>
                </div>

                <!-- MDBB Building Graphic on Right -->
                <div class="hidden sm:block absolute right-0 top-0 bottom-0 w-[45%] md:w-[38%] pointer-events-none overflow-hidden">
                </div>
            </div>

            <!-- ONE Primary Form Card: Borang Permohonan Cuti (Full Width) -->
            <div class="w-full bg-white dark:bg-[#0e1b33] rounded-2xl md:rounded-3xl p-6 md:p-8 shadow-xs border border-slate-200/80 dark:border-[#233558] space-y-6">
                <!-- Header with Document Icon -->
                <div class="border-b border-slate-100 dark:border-[#223454] pb-4">
                    <h2 class="text-lg md:text-xl font-bold text-slate-800 dark:text-white">{{ __('Borang Permohonan Cuti') }}</h2>
                    <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">{{ __('Hantar permohonan cuti anda untuk kelulusan pegawai pelulus.') }}</p>
                </div>

                <form 
                    wire:submit.prevent="submitLeave" 
                    class="space-y-6"
                    x-data="{
                        startDate: '{{ $start_date ?? '' }}',
                        endDate: '{{ $end_date ?? '' }}',
                        calculateDays() {
                            if (!this.startDate || !this.endDate) return null;
                            const s = new Date(this.startDate + 'T00:00:00');
                            const e = new Date(this.endDate + 'T00:00:00');
                            if (isNaN(s.getTime()) || isNaN(e.getTime())) return null;
                            if (e < s) return null;
                            const diff = Math.round((e - s) / (1000 * 60 * 60 * 24)) + 1;
                            return diff > 0 ? diff : null;
                        },
                        get daysText() {
                            const d = this.calculateDays();
                            if (d !== null) return d + ' Hari';
                            if (this.startDate && this.endDate && this.endDate < this.startDate) {
                                return 'Tarikh tamat tidak sah';
                            }
                            return 'Sila pilih tarikh mula & tamat';
                        }
                    }"
                    x-init="
                        $watch('$wire.start_date', val => { startDate = val; });
                        $watch('$wire.end_date', val => { endDate = val; });
                    "
                >
                    <!-- Field 1: Jenis Cuti * -->
                    <div>
                        <label for="leave_type_id" class="block text-sm font-bold text-slate-800 dark:text-slate-200 mb-2">
                            {{ __('Jenis Cuti') }} <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                                <svg class="w-5 h-5 text-slate-700 dark:text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.429 9.75 2.25 12l4.179 2.25m0-4.5 5.571 3 5.571-3m-11.142 0L2.25 7.5 12 2.25l9.75 5.25-4.179 2.25m0 0L21.75 12l-4.179 2.25m0 0 4.179 2.25L12 21.75 2.25 16.5l4.179-2.25m11.142 0-5.571 3-5.571-3" />
                                </svg>
                            </div>
                            <select 
                                id="leave_type_id" 
                                wire:model.live="leave_type_id"
                                class="w-full appearance-none rounded-xl border {{ $errors->has('leave_type') || $errors->has('leave_type_id') ? 'border-rose-400' : 'border-slate-300 dark:border-[#304770]' }} bg-white dark:bg-[#13233f] pl-11 pr-10 py-3 text-sm text-slate-800 dark:text-white font-medium focus:border-blue-600 focus:ring-1 focus:ring-blue-600 focus:outline-hidden transition shadow-2xs"
                            >
                                <option value="">{{ __('Pilih jenis cuti') }}</option>
                                @foreach($leaveTypes as $lt)
                                    <option value="{{ $lt->id }}">{{ $lt->name }}</option>
                                @endforeach
                            </select>
                            <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none">
                                <svg class="w-4 h-4 text-slate-600 dark:text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                </svg>
                            </div>
                        </div>
                        @error('leave_type') <p class="text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1.5">{{ $message }}</p> @enderror
                        @error('leave_type_id') <p class="text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1.5">{{ $message }}</p> @enderror
                    </div>

                    <!-- Field 2 & 3: Tarikh Mula * & Tarikh Tamat * (Grid 2 cols on Desktop, Stacked on Mobile) -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5 md:gap-6">
                        <!-- Tarikh Mula -->
                        <div>
                            <label for="start_date" class="block text-sm font-bold text-slate-800 dark:text-slate-200 mb-2">
                                {{ __('Tarikh Mula') }} <span class="text-rose-500">*</span>
                            </label>
                            <div 
                                class="relative cursor-pointer"
                                @click="$refs.startDateInput.showPicker ? $refs.startDateInput.showPicker() : $refs.startDateInput.focus()"
                            >
                                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                                    <svg class="w-5 h-5 text-slate-700 dark:text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                                    </svg>
                                </div>
                                <input 
                                    type="date" 
                                    id="start_date"
                                    x-ref="startDateInput"
                                    wire:model.live="start_date"
                                    @input="startDate = $el.value; if (endDate && endDate < startDate) { endDate = ''; }"
                                    @change="startDate = $el.value; if (endDate && endDate < startDate) { endDate = ''; }"
                                    onclick="try { this.showPicker(); } catch(e) {}"
                                    placeholder="dd/mm/yyyy"
                                    class="w-full rounded-xl border {{ $errors->has('start_date') ? 'border-rose-400' : 'border-slate-300 dark:border-[#304770]' }} bg-white dark:bg-[#13233f] pl-11 pr-4 py-3 text-sm text-slate-800 dark:text-white font-medium focus:border-blue-600 focus:ring-1 focus:ring-blue-600 focus:outline-hidden transition shadow-2xs cursor-pointer"
                                />
                            </div>
                            @error('start_date') <p class="text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1.5">{{ $message }}</p> @enderror
                        </div>

                        <!-- Tarikh Tamat -->
                        <div>
                            <label for="end_date" class="block text-sm font-bold text-slate-800 dark:text-slate-200 mb-2">
                                {{ __('Tarikh Tamat') }} <span class="text-rose-500">*</span>
                            </label>
                            <div 
                                class="relative cursor-pointer"
                                @click="$refs.endDateInput.showPicker ? $refs.endDateInput.showPicker() : $refs.endDateInput.focus()"
                            >
                                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                                    <svg class="w-5 h-5 text-slate-700 dark:text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                                    </svg>
                                </div>
                                <input 
                                    type="date" 
                                    id="end_date"
                                    x-ref="endDateInput"
                                    wire:model.live="end_date"
                                    x-bind:min="startDate"
                                    min="{{ $start_date ?: '' }}"
                                    @input="endDate = $el.value"
                                    @change="endDate = $el.value"
                                    onclick="try { this.showPicker(); } catch(e) {}"
                                    placeholder="dd/mm/yyyy"
                                    class="w-full rounded-xl border {{ $errors->has('end_date') ? 'border-rose-400' : 'border-slate-300 dark:border-[#304770]' }} bg-white dark:bg-[#13233f] pl-11 pr-4 py-3 text-sm text-slate-800 dark:text-white font-medium focus:border-blue-600 focus:ring-1 focus:ring-blue-600 focus:outline-hidden transition shadow-2xs cursor-pointer"
                                />
                            </div>
                            @error('end_date') <p class="text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1.5">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <!-- Field 4: Bilangan Hari (Read-Only) -->
                    <div>
                        <label class="block text-sm font-bold text-slate-800 dark:text-slate-200 mb-2">
                            {{ __('Bilangan Hari') }}
                        </label>
                        <div class="w-full rounded-xl border border-slate-200 dark:border-[#2c426b] bg-[#f1f5f9] dark:bg-[#13233f] px-3.5 py-3 flex items-center justify-between text-sm text-slate-700 dark:text-slate-200 font-medium">
                            <div class="flex items-center gap-3">
                                <svg class="w-5 h-5 text-slate-600 dark:text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                                </svg>
                                <span 
                                    class="font-bold text-slate-800 dark:text-white"
                                    x-text="daysText"
                                >
                                    {{ $calculatedDays ? $calculatedDays . ' ' . __('Hari') : __('Sila pilih tarikh mula & tamat') }}
                                </span>
                            </div>
                            <span class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 font-normal">
                                {{ __('Dikira secara automatik') }}
                            </span>
                        </div>
                    </div>

                    <!-- Field 5: Sebab / Tujuan Cuti * -->
                    <div>
                        <label for="reason" class="block text-sm font-bold text-slate-800 dark:text-slate-200 mb-2">
                            {{ __('Sebab / Tujuan Cuti') }} <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <div class="absolute top-3.5 left-3.5 pointer-events-none">
                                <svg class="w-5 h-5 text-slate-600 dark:text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L6.832 19.82a4.5 4.5 0 0 1-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 0 1 1.13-1.897L16.863 4.487Zm0 0L19.5 7.125" />
                                </svg>
                            </div>
                            <textarea 
                                id="reason" 
                                wire:model="reason" 
                                rows="3"
                                placeholder="{{ __('Nyatakan sebab atau tujuan permohonan cuti') }}"
                                class="w-full rounded-xl border {{ $errors->has('reason') ? 'border-rose-400' : 'border-slate-300 dark:border-[#304770]' }} bg-white dark:bg-[#13233f] pl-11 pr-4 py-3 text-sm text-slate-800 dark:text-white placeholder:text-slate-400 focus:border-blue-600 focus:ring-1 focus:ring-blue-600 focus:outline-hidden transition shadow-2xs resize-y"
                            ></textarea>
                        </div>
                        @error('reason') <p class="text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1.5">{{ $message }}</p> @enderror
                    </div>

                    <!-- Field 6: Dokumen Sokongan (Pilihan) -->
                    <div>
                        <label class="block text-sm font-bold text-slate-800 dark:text-slate-200 mb-2">
                            {{ __('Dokumen Sokongan') }} <span class="text-slate-500 dark:text-slate-400 font-normal">({{ __('Pilihan') }})</span>
                        </label>
                        <div class="w-full rounded-xl border {{ $errors->has('document') ? 'border-rose-400' : 'border-slate-300 dark:border-[#304770]' }} bg-white dark:bg-[#13233f] px-3 py-2 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-2xs" x-data="{ fileName: '' }">
                            <div class="flex items-center gap-3">
                                <label class="cursor-pointer inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#f1f5f9] dark:bg-[#192b4c] hover:bg-slate-200 dark:hover:bg-[#223964] border border-slate-300 dark:border-[#324a74] text-xs font-bold text-slate-800 dark:text-slate-100 transition">
                                    <svg class="w-4 h-4 text-slate-700 dark:text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m18.375 12.739-7.693 7.693a4.5 4.5 0 0 1-6.364-6.364l10.94-10.94A3 3 0 1 1 19.5 7.372L8.552 18.32m.009-.01-.01.01m5.657-8.486-8.486 8.486a1.5 1.5 0 0 0 2.122 2.122l7.778-7.778a1.5 1.5 0 0 0-2.122-2.122Z" />
                                    </svg>
                                    <span>{{ __('Pilih Fail') }}</span>
                                    <input 
                                        type="file" 
                                        wire:model="document" 
                                        class="hidden" 
                                        accept=".pdf,.jpg,.jpeg,.png"
                                        @change="fileName = $event.target.files.length ? $event.target.files[0].name : ''"
                                    >
                                </label>
                                <span class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 truncate max-w-xs" x-text="fileName || ($wire.document ? @js(__('Fail dipilih')) : @js(__('Tiada fail dipilih')))">
                                    {{ __('Tiada fail dipilih') }}
                                </span>
                            </div>
                            <div class="text-xs text-slate-400 font-normal">
                                {{ __('Format: PDF, JPG, PNG (Maksimum 5 MB)') }}
                            </div>
                        </div>
                        @error('document') <p class="text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1.5">{{ $message }}</p> @enderror
                    </div>

                    <!-- Form Actions: Batal & Hantar Permohonan (Bottom Right) -->
                    <div class="flex items-center justify-end gap-3 pt-4">
                        <!-- Batal Button -->
                        <a 
                            href="{{ route('staff.dashboard') }}" 
                            wire:navigate
                            class="px-5 py-2.5 rounded-xl border border-slate-300 dark:border-[#324a74] bg-white dark:bg-[#14233e] hover:bg-slate-50 dark:hover:bg-[#1c3054] text-slate-800 dark:text-slate-100 font-bold text-xs sm:text-sm transition flex items-center gap-2 shadow-2xs"
                        >
                            <svg class="w-4 h-4 text-slate-700 dark:text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                            </svg>
                            <span>{{ __('Batal') }}</span>
                        </a>

                        <!-- Hantar Permohonan Button -->
                        <button 
                            type="submit" 
                            class="px-6 py-2.5 rounded-xl bg-[#2563eb] hover:bg-blue-700 text-white font-bold text-xs sm:text-sm shadow-xs transition flex items-center gap-2 cursor-pointer"
                        >
                            <svg class="w-4 h-4 fill-white" viewBox="0 0 24 24">
                                <path d="M3.478 2.404a.75.75 0 0 0-.926.941l2.432 7.905H13.5a.75.75 0 0 1 0 1.5H4.984l-2.432 7.905a.75.75 0 0 0 .926.94 60.519 60.519 0 0 0 18.445-8.986.75.75 0 0 0 0-1.218A60.517 60.517 0 0 0 3.478 2.404Z" />
                            </svg>
                            <span>{{ __('Hantar Permohonan') }}</span>
                        </button>
                    </div>
                </form>
            </div>
        @endif

        {{-- ========================================================================= --}}
        {{-- TAB: SEJARAH CUTI (Preserved functionality, clean professional style)     --}}
        {{-- ========================================================================= --}}
        @if($activeTab === 'history')
            <div class="space-y-6">
                <!-- Sejarah Cuti Hero Header Banner (Matching Mohon Cuti) -->
                <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-[#0d1b2a] via-[#0f2d4e] to-[#047857] text-white w-full min-h-[130px] md:min-h-[145px] p-6 md:px-8 md:py-6 shadow-sm border border-slate-200/50 flex flex-col md:flex-row items-start md:items-center justify-between gap-5">
                    <div class="relative z-10 flex items-center gap-4 max-w-xl">
                        <div>
                            <h1 class="text-2xl md:text-[28px] font-extrabold tracking-tight text-white leading-tight">
                                {{ __('Sejarah Cuti') }}
                            </h1>
                            <p class="text-xs md:text-sm text-slate-200/90 mt-1 font-medium leading-relaxed">
                                {{ __('Rekod dan semak status permohonan cuti anda dengan mudah.') }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="bg-white dark:bg-[#0e1b33] rounded-2xl border border-slate-200/80 dark:border-[#233558] shadow-xs overflow-hidden space-y-0">
                <div class="p-5 border-b border-slate-100 dark:border-[#223454] flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                            <h3 class="font-bold text-base text-slate-900 dark:text-white">
                            <span>{{ __('Sejarah Permohonan Cuti') }}</span>
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ __('Rekod permohonan cuti anda.') }}</p>
                    </div>

                    <div class="flex items-center gap-3">
                        <button 
                            type="button" 
                            wire:click="$set('activeTab', 'apply')" 
                            class="px-4 py-2 rounded-xl bg-[#2563eb] hover:bg-blue-700 text-white font-bold text-xs shadow-2xs transition flex items-center gap-1.5"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                            </svg>
                            <span>{{ __('Mohon Cuti') }}</span>
                        </button>

                        <!-- Filter Tabs -->
                        <div class="flex items-center gap-1 bg-slate-100 dark:bg-[#13233f] p-1 rounded-xl">
                            <button wire:click="$set('status_filter', 'all')" class="px-3 py-1.5 text-xs font-bold rounded-lg transition-all {{ $status_filter === 'all' ? 'bg-white dark:bg-[#1d345c] text-blue-700 dark:text-blue-300 shadow-2xs' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white' }}">{{ __('Semua') }}</button>
                            <button wire:click="$set('status_filter', 'pending')" class="px-3 py-1.5 text-xs font-bold rounded-lg transition-all {{ $status_filter === 'pending' ? 'bg-white dark:bg-[#1d345c] text-amber-700 dark:text-amber-300 shadow-2xs' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white' }}">{{ __('Menunggu (Pending)') }}</button>
                            <button wire:click="$set('status_filter', 'approved')" class="px-3 py-1.5 text-xs font-bold rounded-lg transition-all {{ $status_filter === 'approved' ? 'bg-white dark:bg-[#1d345c] text-emerald-700 dark:text-emerald-300 shadow-2xs' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white' }}">{{ __('Diluluskan') }}</button>
                            <button wire:click="$set('status_filter', 'rejected')" class="px-3 py-1.5 text-xs font-bold rounded-lg transition-all {{ $status_filter === 'rejected' ? 'bg-white dark:bg-[#1d345c] text-rose-700 dark:text-rose-300 shadow-2xs' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white' }}">{{ __('Ditolak') }}</button>
                        </div>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 dark:bg-[#13233f] text-slate-500 dark:text-slate-300 uppercase text-[11px] font-bold tracking-wider border-b border-slate-100 dark:border-[#223454]">
                            <tr>
                                <th class="px-6 py-3.5">{{ __('Jenis Cuti') }}</th>
                                <th class="px-6 py-3.5">{{ __('Tarikh Permohonan') }}</th>
                                <th class="px-6 py-3.5">{{ __('Jumlah Hari') }}</th>
                                <th class="px-6 py-3.5">{{ __('Sebab Cuti') }}</th>
                                <th class="px-6 py-3.5">{{ __('Dokumen') }}</th>
                                <th class="px-6 py-3.5">{{ __('Keputusan / Status') }}</th>
                                <th class="px-6 py-3.5">{{ __('Catatan / Sebab Penolakan') }}</th>
                                <th class="px-6 py-3.5 text-right">{{ __('Tindakan') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-[#223454]">
                            @forelse($leaves as $leave)
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-white/5 transition-colors">
                                    <td class="px-6 py-4">
                                        <span class="font-bold text-slate-900 dark:text-white block">{{ $leave->leave_type }}</span>
                                        <span class="text-[11px] text-slate-400">{{ __('Dimohon pada') }} {{ $leave->created_at->format('d/m/Y') }}</span>
                                    </td>
                                    <td class="px-6 py-4 text-xs font-medium text-slate-700 dark:text-slate-300">
                                        <div class="flex items-center gap-1.5">
                                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                                            </svg>
                                            <span>{{ $leave->start_date->format('d/m/Y') }} – {{ $leave->end_date->format('d/m/Y') }}</span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="px-2.5 py-1 rounded-md text-xs font-bold bg-slate-100 dark:bg-[#192b4c] text-slate-800 dark:text-slate-100">
                                            {{ $leave->total_days }} {{ __('Hari') }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-xs text-slate-600 dark:text-slate-300 max-w-xs truncate" title="{{ $leave->reason }}">
                                        {{ $leave->reason }}
                                    </td>
                                    <td class="px-6 py-4">
                                        @if($leave->document_path)
                                            <a href="{{ route('staff.leaves.document', $leave->id) }}" target="_blank" class="inline-flex items-center gap-1 text-xs font-bold text-blue-600 dark:text-blue-400 hover:underline bg-blue-50 dark:bg-blue-950/60 px-2 py-1 rounded">
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                                </svg>
                                                <span>{{ __('Lihat Fail') }}</span>
                                            </a>
                                        @else
                                            <span class="text-xs text-slate-400">{{ __('Tiada') }}</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4">
                                        @if($leave->status === 'pending')
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-600 animate-pulse"></span>
                                                <span>{{ __('Menunggu Keputusan') }}</span>
                                            </span>
                                        @elseif($leave->status === 'approved')
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                                <svg class="w-3.5 h-3.5 text-emerald-700" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                                </svg>
                                                <span>{{ __('Diluluskan') }}</span>
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800 border border-rose-200">
                                                <svg class="w-3.5 h-3.5 text-rose-700" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                                                </svg>
                                                <span>{{ __('Ditolak') }}</span>
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-xs">
                                        @if($leave->status === 'rejected')
                                            <div class="p-2 rounded-lg bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200">
                                                <span class="font-extrabold uppercase text-[10px] block text-rose-600 dark:text-rose-300">{{ __('Sebab Penolakan') }}:</span>
                                                <span>{{ $leave->effective_rejection_reason ?: __('Permohonan ditolak oleh Pegawai Pelulus.') }}</span>
                                            </div>
                                        @elseif($leave->status === 'approved')
                                            <span class="text-slate-600 dark:text-slate-300">
                                                {{ $leave->admin_remarks ?: __('Diluluskan tanpa catatan khas.') }}
                                            </span>
                                        @else
                                            <span class="text-slate-400 italic">{{ __('Belum diputuskan oleh pegawai pelulus') }}</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <button wire:click="viewDetails({{ $leave->id }})" class="px-2.5 py-1.5 rounded-lg bg-slate-100 dark:bg-[#192b4c] hover:bg-slate-200 dark:hover:bg-[#223964] text-slate-800 dark:text-slate-100 text-xs font-bold transition-all">
                                            {{ __('Perincian') }}
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-6 py-12 text-center text-slate-400 text-sm">
                                        {{ __('Tiada rekod permohonan cuti dijumpai bagi penapis ini.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @endif

        {{-- ========================================================================= --}}
        {{-- TAB: BAKI CUTI (Redesigned matching Reference Screenshot)                 --}}
        {{-- ========================================================================= --}}
        @if($activeTab === 'balance')
            <div class="space-y-6">
                <!-- 1. Page Header: Corporate Dark Navy Banner -->
                <div class="rounded-2xl bg-[#0d1726] text-white p-6 md:px-7 md:py-6 shadow-sm border border-slate-800 flex items-center justify-between">
                    <div class="py-0.5">
                        <h1 class="text-2xl md:text-[26px] font-extrabold tracking-tight text-white leading-tight">
                            {{ __('Baki Cuti') }}
                        </h1>
                        <p class="text-xs md:text-sm text-slate-300/90 mt-1 font-medium">
                            {{ __('Ringkasan kelayakan, penggunaan dan baki cuti rasmi anda.') }}
                        </p>
                    </div>
                </div>

                <!-- 2. Four Summary Cards -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 md:gap-5">
                    <!-- Card 1: Jumlah Kelayakan -->
                    <div class="bg-white dark:bg-[#0e1b33] rounded-2xl p-5 border border-slate-200/80 dark:border-[#233558] shadow-xs flex flex-col justify-between">
                        <span class="text-xs md:text-[13px] font-bold text-slate-700 dark:text-slate-300">{{ __('Jumlah Kelayakan') }}</span>
                        <div class="my-3">
                            <span class="text-2xl md:text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight">{{ $totalEntitlementSum }} {{ __('hari') }}</span>
                        </div>
                        <span class="text-xs text-slate-400 font-medium">{{ __('Keseluruhan semua jenis cuti') }}</span>
                    </div>

                    <!-- Card 2: Baki Semasa (Highlighted soft gold/cream background) -->
                    <div class="bg-[#fefce8] dark:bg-amber-950/35 rounded-2xl p-5 border border-amber-200/60 dark:border-amber-700/50 shadow-xs flex flex-col justify-between">
                        <span class="text-xs md:text-[13px] font-bold text-slate-800 dark:text-amber-200">{{ __('Baki Semasa') }}</span>
                        <div class="my-3">
                            <span class="text-2xl md:text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight">{{ $totalRemainingSum }} {{ __('hari') }}</span>
                        </div>
                        <span class="text-xs text-slate-500 dark:text-amber-300/80 font-medium">{{ __('Baki yang boleh digunakan') }}</span>
                    </div>

                    <!-- Card 3: Cuti Diluluskan -->
                    <div class="bg-white dark:bg-[#0e1b33] rounded-2xl p-5 border border-slate-200/80 dark:border-[#233558] shadow-xs flex flex-col justify-between">
                        <span class="text-xs md:text-[13px] font-bold text-slate-700 dark:text-slate-300">{{ __('Cuti Diluluskan') }}</span>
                        <div class="my-3">
                            <span class="text-2xl md:text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight">{{ $totalUsedSum }} {{ __('hari') }}</span>
                        </div>
                        <span class="text-xs text-slate-400 font-medium">{{ __('Telah digunakan') }}</span>
                    </div>

                    <!-- Card 4: Menunggu Kelulusan -->
                    <div class="bg-white dark:bg-[#0e1b33] rounded-2xl p-5 border border-slate-200/80 dark:border-[#233558] shadow-xs flex flex-col justify-between">
                        <span class="text-xs md:text-[13px] font-bold text-slate-700 dark:text-slate-300">{{ __('Menunggu Kelulusan') }}</span>
                        <div class="my-3">
                            <span class="text-2xl md:text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight">{{ $pendingLeaveDays }} {{ __('hari') }}</span>
                        </div>
                        <span class="text-xs text-slate-400 font-medium">{{ __('Dalam proses kelulusan') }}</span>
                    </div>
                </div>

                <!-- 3. Leave Balance Table Card -->
                <div class="bg-white dark:bg-[#0e1b33] rounded-2xl border border-slate-200/80 dark:border-[#233558] shadow-xs overflow-hidden">
                    <!-- Table Section Header with Title & ONE Single Mohon Cuti button -->
                    <div class="p-5 md:px-6 border-b border-slate-100 dark:border-[#223454] flex items-center justify-between gap-4">
                        <h2 class="text-base md:text-lg font-extrabold text-slate-900 dark:text-white tracking-tight">
                            {{ __('Butiran Baki Cuti Mengikut Jenis') }}
                        </h2>
                        <a 
                            href="{{ route('staff.leaves', ['activeTab' => 'apply']) }}" 
                            wire:navigate
                            class="px-4 py-2 rounded-xl bg-[#0d1726] dark:bg-blue-600 hover:bg-slate-800 dark:hover:bg-blue-700 text-white font-bold text-xs shadow-2xs transition flex items-center gap-1.5 shrink-0"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                            </svg>
                            <span>{{ __('Mohon Cuti') }}</span>
                        </a>
                    </div>

                    <!-- Exact 7 Columns Table (NO Tindakan Column) -->
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-slate-50/80 dark:bg-[#13233f] text-slate-700 dark:text-slate-300 uppercase text-[11px] font-bold tracking-wider border-b border-slate-100 dark:border-[#223454]">
                                <tr>
                                    <th class="px-6 py-3.5">{{ __('Jenis Cuti') }}</th>
                                    <th class="px-6 py-3.5 text-center">{{ __('Kod') }}</th>
                                    <th class="px-6 py-3.5 text-center">{{ __('Kelayakan') }} ({{ __('Tahun') }} {{ $selectedYear }})</th>
                                    <th class="px-6 py-3.5 text-center">{{ __('Cuti Diluluskan (Digunakan)') }}</th>
                                    <th class="px-6 py-3.5 text-center">{{ __('Baki Semasa (Boleh Digunakan)') }}</th>
                                    <th class="px-6 py-3.5">{{ __('Peratus Penggunaan') }}</th>
                                    <th class="px-6 py-3.5 text-center">{!! __('Syarat & Dokumen') !!}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-[#223454]">
                                @forelse($tableRows as $row)
                                    <tr class="hover:bg-slate-50/60 dark:hover:bg-white/5 transition-colors">
                                        <td class="px-6 py-4 font-bold text-slate-900 dark:text-white text-[13px]">
                                            {{ $row['type']->name }}
                                        </td>
                                        <td class="px-6 py-4 text-center font-mono font-bold text-xs text-slate-700 dark:text-slate-300">
                                            {{ $row['type']->code }}
                                        </td>
                                        <td class="px-6 py-4 text-center font-semibold text-slate-800 dark:text-slate-200 text-[13px]">
                                            {{ $row['entitlement'] }} {{ __('hari') }}
                                        </td>
                                        <td class="px-6 py-4 text-center font-semibold text-slate-800 dark:text-slate-200 text-[13px]">
                                            {{ $row['used'] }} {{ __('hari') }}
                                        </td>
                                        <td class="px-6 py-4 text-center font-bold text-slate-900 dark:text-white text-[13px]">
                                            {{ $row['remaining'] }} {{ __('hari') }}
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="flex items-center gap-3 max-w-xs">
                                                <div class="flex-1 bg-slate-200/80 dark:bg-[#192b4c] h-2 rounded-full overflow-hidden">
                                                    <div 
                                                        class="{{ $row['percentage'] <= 20 ? 'bg-amber-400' : 'bg-emerald-500' }} h-full rounded-full transition-all duration-300"
                                                        style="width: {{ $row['percentage'] }}%"
                                                    ></div>
                                                </div>
                                                <span class="text-xs font-bold text-slate-800 dark:text-slate-200 min-w-[38px] text-right">
                                                    {{ $row['percentage'] }}%
                                                </span>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 text-center text-xs">
                                            @if($row['isDocRequired'])
                                                <span class="inline-block px-3 py-1 rounded-md text-xs font-semibold bg-amber-50 dark:bg-amber-950/60 text-amber-900 dark:text-amber-200 border border-amber-200/70 dark:border-amber-700/60">
                                                    {{ __($row['docRequirement']) }}
                                                </span>
                                            @else
                                                <span class="text-slate-600 dark:text-slate-300 font-medium">
                                                    {{ __($row['docRequirement']) }}
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="px-6 py-12 text-center text-slate-400">
                                            {{ __('Tiada kategori jenis cuti didaftarkan.') }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif

        <!-- Leave Detail Modal -->
        @if($showDetailModal && $selectedLeave)
            <div class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
                <div class="bg-white dark:bg-[#0e1b33] rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 dark:border-[#2b3f66] space-y-4">
                    <div class="flex justify-between items-center border-b border-slate-100 dark:border-[#223454] pb-3">
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white flex items-center gap-2">
                            <svg class="w-5 h-5 text-slate-700 dark:text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                            </svg>
                            <span>{{ __('Perincian Permohonan Cuti') }}</span>
                        </h3>
                        <button wire:click="$set('showDetailModal', false)" class="text-slate-400 hover:text-slate-600 dark:hover:text-white font-bold">✕</button>
                    </div>

                    <div class="space-y-3 text-xs">
                        <div class="flex justify-between py-1 border-b border-slate-100 dark:border-[#223454]">
                            <span class="text-slate-500 dark:text-slate-400">{{ __('Jenis Cuti') }}:</span>
                            <span class="font-bold text-slate-900 dark:text-white">{{ $selectedLeave->leave_type }}</span>
                        </div>

                        <div class="flex justify-between py-1 border-b border-slate-100 dark:border-[#223454]">
                            <span class="text-slate-500 dark:text-slate-400">{{ __('Tarikh') }}:</span>
                            <span class="font-bold text-slate-900 dark:text-white">{{ $selectedLeave->start_date->format('d/m/Y') }} – {{ $selectedLeave->end_date->format('d/m/Y') }}</span>
                        </div>

                        <div class="flex justify-between py-1 border-b border-slate-100 dark:border-[#223454]">
                            <span class="text-slate-500 dark:text-slate-400">{{ __('Tempoh') }}:</span>
                            <span class="font-bold text-slate-900 dark:text-white">{{ $selectedLeave->total_days }} {{ __('Hari') }}</span>
                        </div>

                        <div class="flex justify-between py-1 border-b border-slate-100 dark:border-[#223454]">
                            <span class="text-slate-500 dark:text-slate-400">{{ __('Status Keputusan') }}:</span>
                            <span class="font-bold uppercase {{ $selectedLeave->status === 'approved' ? 'text-emerald-600 dark:text-emerald-400' : ($selectedLeave->status === 'rejected' ? 'text-rose-600 dark:text-rose-400' : 'text-amber-600 dark:text-amber-400') }}">
                                {{ $selectedLeave->status }}
                            </span>
                        </div>

                        <div>
                            <span class="text-slate-500 dark:text-slate-400 block mb-0.5">{{ __('Sebab Dipohon') }}:</span>
                            <div class="p-2.5 rounded-lg bg-slate-50 dark:bg-[#13233f] text-slate-800 dark:text-slate-200">
                                {{ $selectedLeave->reason }}
                            </div>
                        </div>

                        @if($selectedLeave->status === 'rejected')
                            <div>
                                <span class="text-rose-600 dark:text-rose-400 font-bold block mb-0.5">{{ __('Sebab Penolakan Pegawai Pelulus') }}:</span>
                                <div class="p-2.5 rounded-lg bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200 font-semibold">
                                    {{ $selectedLeave->effective_rejection_reason ?: __('Permohonan ditolak oleh pentadbir.') }}
                                </div>
                            </div>
                        @endif

                        @if($selectedLeave->admin_remarks && $selectedLeave->status !== 'rejected')
                            <div>
                                <span class="text-slate-500 dark:text-slate-400 block mb-0.5">{{ __('Catatan Pentadbir') }}:</span>
                                <div class="p-2.5 rounded-lg bg-slate-50 dark:bg-[#13233f] text-slate-800 dark:text-slate-200">
                                    {{ $selectedLeave->admin_remarks }}
                                </div>
                            </div>
                        @endif

                        @if($selectedLeave->document_path)
                            <div class="py-2 border-t border-slate-100 dark:border-[#223454]">
                                <span class="text-slate-500 dark:text-slate-400 block mb-1.5">{{ __('Dokumen Sokongan Dilampirkan') }}:</span>
                                <div class="flex items-center gap-2">
                                    <a 
                                        href="{{ route('staff.leaves.document', $selectedLeave->id) }}" 
                                        target="_blank" 
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-blue-50 dark:bg-blue-950/60 hover:bg-blue-100 text-blue-700 dark:text-blue-300 font-bold text-xs border border-blue-200 dark:border-blue-800 transition"
                                    >
                                        <svg class="w-4 h-4 text-blue-600 dark:text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                        </svg>
                                        <span>{{ __('Buka / Pratonton Fail') }}</span>
                                    </a>
                                    <a 
                                        href="{{ route('staff.leaves.document', ['leaveRequest' => $selectedLeave->id, 'download' => 1]) }}" 
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-100 dark:bg-[#192b4c] hover:bg-slate-200 dark:hover:bg-[#223964] text-slate-700 dark:text-slate-200 font-bold text-xs border border-slate-200 dark:border-[#324a74] transition"
                                    >
                                        <svg class="w-4 h-4 text-slate-600 dark:text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                        </svg>
                                        <span>{{ __('Muat Turun') }}</span>
                                    </a>
                                </div>
                            </div>
                        @endif

                        @if($selectedLeave->approver)
                            <div class="flex justify-between py-1 text-slate-400 text-[11px]">
                                <span>{{ __('Diproses oleh') }}:</span>
                                <span>{{ $selectedLeave->approver->name }} ({{ $selectedLeave->approved_at?->format('d/m/Y H:i') }})</span>
                            </div>
                        @endif
                    </div>

                    <div class="flex justify-end pt-3 border-t border-slate-100 dark:border-[#223454]">
                        <button wire:click="$set('showDetailModal', false)" class="px-4 py-2 rounded-xl text-xs font-bold bg-slate-100 dark:bg-[#192b4c] hover:bg-slate-200 dark:hover:bg-[#223964] text-slate-800 dark:text-slate-100">
                            {{ __('Tutup') }}
                        </button>
                    </div>
                </div>
            </div>
        @endif
    </main>
</div>
