<?php

use App\Models\Complaint;
use App\Models\Unit;
use App\Notifications\RequestStatusChangedNotification;
use Livewire\Volt\Component;

new class extends Component {
    public ?int $selectedUnitId = null;
    public string $statusFilter = 'all';

    public ?Complaint $selectedComplaint = null;
    public string $newStatus = 'in_progress';
    public string $adminRemarks = '';
    public bool $showResponseModal = false;
    public string $successMessage = '';

    public function openResponseModal(int $complaintId)
    {
        $this->selectedComplaint = Complaint::with(['user', 'unit'])->findOrFail($complaintId);
        $this->newStatus = $this->selectedComplaint->status;
        $this->adminRemarks = $this->selectedComplaint->admin_remarks ?? '';
        $this->showResponseModal = true;
    }

    public function updateStatus()
    {
        if (!$this->selectedComplaint) return;

        $this->validate([
            'newStatus' => 'required|in:pending,in_progress,resolved,rejected',
            'adminRemarks' => 'nullable|string|max:1000',
        ]);

        $oldStatus = $this->selectedComplaint->status;

        $this->selectedComplaint->update([
            'status' => $this->newStatus,
            'admin_remarks' => $this->adminRemarks,
            'resolved_at' => $this->newStatus === 'resolved' ? now() : $this->selectedComplaint->resolved_at,
        ]);

        // Send Notification to Complainant Staff
        $complainant = $this->selectedComplaint->user;
        if ($complainant) {
            $statusText = match($this->newStatus) {
                'in_progress' => 'Dalam Tindakan Unit',
                'resolved' => 'Selesai Tindakan',
                'rejected' => 'Ditolak / Dibatalkan',
                default => 'Menunggu',
            };

            $complainant->notify(new RequestStatusChangedNotification(
                title: "Aduan #{$this->selectedComplaint->ticket_number} Dikemaskini",
                message: "Status aduan anda '{$this->selectedComplaint->title}' telah dikemaskini kepada {$statusText}. Catatan Admin: " . ($this->adminRemarks ?: 'Tiada catatan.'),
                url: route('staff.complaints'),
                status: $this->newStatus
            ));
        }

        $this->showResponseModal = false;
        $this->successMessage = "Status aduan #{$this->selectedComplaint->ticket_number} telah dikemaskini dan notifikasi telah dihantar kepada staff.";
    }

    public function with(): array
    {
        $query = Complaint::with(['user', 'unit']);

        if ($this->selectedUnitId) {
            $query->where('unit_id', $this->selectedUnitId);
        }

        if ($this->statusFilter !== 'all') {
            $query->where('status', $this->statusFilter);
        }

        return [
            'units' => Unit::all(),
            'complaints' => $query->latest()->get(),
            'pendingCount' => Complaint::where('status', 'pending')->count(),
            'inProgressCount' => Complaint::where('status', 'in_progress')->count(),
            'resolvedCount' => Complaint::where('status', 'resolved')->count(),
        ];
    }
}; ?>

<div class="p-6 space-y-8">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-zinc-900 dark:text-white flex items-center gap-2">
                <span>⚡</span> Pengurusan & Tindakan Aduan Staff
            </h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">
                Semak aduan mengikut Unit sasaran, ambil tindakan pelarasan, dan hantar kemaskini status secara automatik.
            </p>
        </div>
    </div>

    @if($successMessage)
        <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-sm font-semibold flex justify-between items-center">
            <span>✅ {{ $successMessage }}</span>
            <button wire:click="$set('successMessage', '')" class="text-emerald-700 hover:underline text-xs">✕ Tutup</button>
        </div>
    @endif

    <!-- Summary Stats Bar -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 flex items-center justify-between">
            <div>
                <span class="text-xs font-bold text-amber-800 dark:text-amber-300">⏳ Aduan Menunggu</span>
                <p class="text-2xl font-black text-amber-900 dark:text-amber-100 mt-1">{{ $pendingCount }}</p>
            </div>
            <span class="text-3xl">⏳</span>
        </div>

        <div class="p-4 rounded-2xl bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800/60 flex items-center justify-between">
            <div>
                <span class="text-xs font-bold text-blue-800 dark:text-blue-300">🔄 Dalam Tindakan</span>
                <p class="text-2xl font-black text-blue-900 dark:text-blue-100 mt-1">{{ $inProgressCount }}</p>
            </div>
            <span class="text-3xl">🛠️</span>
        </div>

        <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 flex items-center justify-between">
            <div>
                <span class="text-xs font-bold text-emerald-800 dark:text-emerald-300">✅ Aduan Selesai</span>
                <p class="text-2xl font-black text-emerald-900 dark:text-emerald-100 mt-1">{{ $resolvedCount }}</p>
            </div>
            <span class="text-3xl">🎉</span>
        </div>
    </div>

    <!-- Filters Bar -->
    <div class="flex flex-col md:flex-row gap-4 items-center justify-between bg-white dark:bg-zinc-800 p-4 rounded-2xl border border-zinc-200 dark:border-zinc-700">
        <div class="flex items-center gap-2 overflow-x-auto w-full md:w-auto">
            <button wire:click="$set('statusFilter', 'all')" class="px-3 py-1.5 text-xs font-bold rounded-lg transition-all {{ $statusFilter === 'all' ? 'bg-emerald-700 text-white shadow' : 'bg-zinc-100 dark:bg-zinc-700 text-zinc-600 dark:text-zinc-300' }}">Semua Status</button>
            <button wire:click="$set('statusFilter', 'pending')" class="px-3 py-1.5 text-xs font-bold rounded-lg transition-all {{ $statusFilter === 'pending' ? 'bg-amber-600 text-white shadow' : 'bg-zinc-100 dark:bg-zinc-700 text-zinc-600 dark:text-zinc-300' }}">Menunggu</button>
            <button wire:click="$set('statusFilter', 'in_progress')" class="px-3 py-1.5 text-xs font-bold rounded-lg transition-all {{ $statusFilter === 'in_progress' ? 'bg-blue-600 text-white shadow' : 'bg-zinc-100 dark:bg-zinc-700 text-zinc-600 dark:text-zinc-300' }}">Dalam Tindakan</button>
            <button wire:click="$set('statusFilter', 'resolved')" class="px-3 py-1.5 text-xs font-bold rounded-lg transition-all {{ $statusFilter === 'resolved' ? 'bg-emerald-600 text-white shadow' : 'bg-zinc-100 dark:bg-zinc-700 text-zinc-600 dark:text-zinc-300' }}">Selesai</button>
        </div>

        <div class="flex items-center gap-2 w-full md:w-auto">
            <label class="text-xs font-bold text-zinc-500 shrink-0">Tapis Unit:</label>
            <select wire:model.live="selectedUnitId" class="w-full md:w-48 rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3 py-1.5 text-xs focus:ring-2 focus:ring-emerald-500">
                <option value="">Semua Unit</option>
                @foreach($units as $u)
                    <option value="{{ $u->id }}">{{ $u->name }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <!-- Complaints Table -->
    <div class="bg-white dark:bg-zinc-800 rounded-2xl border border-zinc-200/80 dark:border-zinc-700/80 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-zinc-50 dark:bg-zinc-900/50 text-zinc-500 dark:text-zinc-400 uppercase text-[11px] font-semibold tracking-wider">
                    <tr>
                        <th class="px-6 py-3.5">No Tiket & Pengadu</th>
                        <th class="px-6 py-3.5">Unit Sasaran & Ketua</th>
                        <th class="px-6 py-3.5">Aduan & Lokasi</th>
                        <th class="px-6 py-3.5">Keutamaan</th>
                        <th class="px-6 py-3.5">Status</th>
                        <th class="px-6 py-3.5">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100 dark:divide-zinc-700/50">
                    @forelse($complaints as $c)
                        <tr class="hover:bg-zinc-50/50 dark:hover:bg-zinc-700/20 transition-colors">
                            <td class="px-6 py-4">
                                <span class="text-xs font-mono font-bold text-emerald-700 dark:text-emerald-400">#{{ $c->ticket_number }}</span>
                                <p class="font-bold text-zinc-900 dark:text-white mt-0.5">{{ $c->user->name ?? 'Staff' }}</p>
                                <span class="text-[11px] text-zinc-400 block">{{ $c->user->email ?? '-' }}</span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="font-bold text-xs text-zinc-800 dark:text-zinc-200">{{ $c->unit->name ?? 'Unit' }}</span>
                                <span class="block text-[11px] text-zinc-400">Ketua: {{ $c->unit->headOfUnit->name ?? 'Belum dilantik' }}</span>
                            </td>
                            <td class="px-6 py-4 max-w-xs">
                                <p class="font-bold text-xs text-zinc-900 dark:text-white">{{ $c->title }}</p>
                                <p class="text-xs text-zinc-500 line-clamp-2 mt-0.5">{{ $c->description }}</p>
                                <span class="text-[11px] text-zinc-400 block mt-1">📍 {{ $c->location }}</span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-2.5 py-1 rounded-full text-[10px] uppercase font-bold {{ $c->priority === 'Urgent' ? 'bg-rose-100 text-rose-800' : ($c->priority === 'High' ? 'bg-amber-100 text-amber-800' : 'bg-zinc-100 text-zinc-700') }}">
                                    ⚡ {{ $c->priority }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                @if($c->status === 'pending')
                                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300">⏳ Menunggu</span>
                                @elseif($c->status === 'in_progress')
                                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300">🔄 Dalam Tindakan</span>
                                @elseif($c->status === 'resolved')
                                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300">✅ Selesai</span>
                                @else
                                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300">❌ Ditolak</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <button wire:click="openResponseModal({{ $c->id }})" class="px-3.5 py-1.5 rounded-lg text-xs font-bold bg-emerald-700 hover:bg-emerald-600 text-white shadow transition-all">
                                    ⚙️ Tindakan / Kemaskini
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-zinc-400 text-sm">
                                Tiada aduan ditemui.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Action Modal -->
    @if($showResponseModal && $selectedComplaint)
        <div class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white dark:bg-zinc-800 rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-zinc-200 dark:border-zinc-700 space-y-5">
                <div class="flex justify-between items-center border-b border-zinc-100 dark:border-zinc-700 pb-3">
                    <div>
                        <h3 class="text-lg font-bold text-zinc-900 dark:text-white flex items-center gap-2">
                            <span>⚙️</span> Tindakan Aduan #{{ $selectedComplaint->ticket_number }}
                        </h3>
                        <p class="text-xs text-zinc-500">Pengadu: {{ $selectedComplaint->user->name }} • Unit: {{ $selectedComplaint->unit->name }}</p>
                    </div>
                    <button wire:click="$set('showResponseModal', false)" class="text-zinc-400 hover:text-zinc-600 font-bold">✕</button>
                </div>

                <div class="p-3 bg-zinc-50 dark:bg-zinc-900/60 rounded-xl space-y-1 text-xs">
                    <p class="font-bold text-zinc-900 dark:text-white">{{ $selectedComplaint->title }}</p>
                    <p class="text-zinc-600 dark:text-zinc-300">{{ $selectedComplaint->description }}</p>
                    <p class="text-zinc-400 font-mono">📍 {{ $selectedComplaint->location }}</p>
                </div>

                <form wire:submit.prevent="updateStatus" class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Status Terkini</label>
                        <select wire:model="newStatus" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                            <option value="pending">⏳ Menunggu (Pending)</option>
                            <option value="in_progress">🔄 Dalam Tindakan Unit (In Progress)</option>
                            <option value="resolved">✅ Selesai Dibaiki / Diselesaikan (Resolved)</option>
                            <option value="rejected">❌ Ditolak / Dibatalkan (Rejected)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Catatan & Ulasan Admin / Ketua Unit</label>
                        <textarea wire:model="adminRemarks" rows="3" placeholder="Maklum balas atau catatan tindakan yang diambil..." class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500"></textarea>
                    </div>

                    <div class="p-3 rounded-xl bg-blue-50 dark:bg-blue-950/40 text-blue-800 dark:text-blue-200 text-xs font-medium">
                        📧 Kemaskini ini akan dihantar secara automatik sebagai notifikasi & e-mel kepada pengadu ({{ $selectedComplaint->user->email }}).
                    </div>

                    <div class="flex justify-end gap-3 pt-3 border-t border-zinc-100 dark:border-zinc-700">
                        <button type="button" wire:click="$set('showResponseModal', false)" class="px-4 py-2 rounded-xl text-xs font-bold text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-700">
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold bg-emerald-700 hover:bg-emerald-600 text-white shadow">
                            Kemaskini Status & Hantar Notifikasi
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
