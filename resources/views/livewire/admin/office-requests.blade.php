<?php

use App\Models\OfficeRequest;
use App\Notifications\RequestStatusChangedNotification;
use Livewire\Volt\Component;

new class extends Component {
    public ?OfficeRequest $selectedRequest = null;
    public string $newStatus = 'approved';
    public string $adminRemarks = '';

    public bool $showModal = false;
    public string $successMessage = '';

    public function openActionModal(int $requestId)
    {
        $this->selectedRequest = OfficeRequest::with('user')->findOrFail($requestId);
        $this->newStatus = $this->selectedRequest->status;
        $this->adminRemarks = $this->selectedRequest->admin_remarks ?? '';
        $this->showModal = true;
    }

    public function updateStatus()
    {
        if (!$this->selectedRequest) return;

        $this->validate([
            'newStatus' => 'required|in:pending,approved,completed,rejected',
            'adminRemarks' => 'nullable|string',
        ]);

        $this->selectedRequest->update([
            'status' => $this->newStatus,
            'admin_remarks' => $this->adminRemarks,
        ]);

        // Notify Staff
        if ($this->selectedRequest->user) {
            $statusText = match($this->newStatus) {
                'approved' => 'Diluluskan',
                'completed' => 'Selesai Diserahkan',
                'rejected' => 'Ditolak',
                default => 'Menunggu',
            };

            $this->selectedRequest->user->notify(new RequestStatusChangedNotification(
                title: "Permohonan Pejabat #{$this->selectedRequest->request_number} Dikemaskini",
                message: "Permohonan '{$this->selectedRequest->request_type}' anda telah dikemaskini kepada status {$statusText}.",
                url: route('staff.office-requests'),
                status: $this->newStatus
            ));
        }

        $this->showModal = false;
        $this->successMessage = "Status permohonan #{$this->selectedRequest->request_number} telah dikemaskini.";
    }

    public function with(): array
    {
        return [
            'requests' => OfficeRequest::with('user')->latest()->get(),
        ];
    }
}; ?>

<div class="p-6 space-y-8">
    <div>
        <h1 class="text-2xl font-bold text-zinc-900 dark:text-white flex items-center gap-2">
            <span>📦</span> Pengurusan Permohonan Pejabat (Office Requests)
        </h1>
        <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">
            Semak dan pertimbangkan permohonan alat tulis, kelengkapan perabot & sokongan IT daripada staff.
        </p>
    </div>

    @if($successMessage)
        <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-sm font-semibold flex justify-between items-center">
            <span>✅ {{ $successMessage }}</span>
            <button wire:click="$set('successMessage', '')" class="text-emerald-700 hover:underline text-xs">✕ Tutup</button>
        </div>
    @endif

    <div class="bg-white dark:bg-zinc-800 rounded-2xl border border-zinc-200/80 dark:border-zinc-700/80 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-zinc-50 dark:bg-zinc-900/50 text-zinc-500 dark:text-zinc-400 uppercase text-[11px] font-semibold tracking-wider">
                    <tr>
                        <th class="px-6 py-3.5">No Permohonan & Staff</th>
                        <th class="px-6 py-3.5">Jenis Permohonan</th>
                        <th class="px-6 py-3.5">Butiran Item & Sebab</th>
                        <th class="px-6 py-3.5">Status</th>
                        <th class="px-6 py-3.5">Tindakan Admin</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100 dark:divide-zinc-700/50">
                    @forelse($requests as $r)
                        <tr class="hover:bg-zinc-50/50 dark:hover:bg-zinc-700/20 transition-colors">
                            <td class="px-6 py-4">
                                <span class="text-xs font-mono font-bold text-emerald-700 dark:text-emerald-400">#{{ $r->request_number }}</span>
                                <p class="font-bold text-zinc-900 dark:text-white mt-0.5">{{ $r->user->name ?? 'Staff' }}</p>
                                <span class="text-[11px] text-zinc-400 block">{{ $r->user->department ?? '-' }}</span>
                            </td>
                            <td class="px-6 py-4 font-bold text-zinc-800 dark:text-zinc-200">
                                {{ $r->request_type }}
                            </td>
                            <td class="px-6 py-4 max-w-xs">
                                <p class="font-medium text-xs whitespace-pre-line text-zinc-900 dark:text-white">{{ $r->item_details }}</p>
                                @if($r->reason)
                                    <span class="block text-[11px] text-zinc-400 mt-1">Sebab: {{ $r->reason }}</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                @if($r->status === 'pending')
                                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300">⏳ Menunggu</span>
                                @elseif($r->status === 'approved')
                                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">✅ Diluluskan</span>
                                @elseif($r->status === 'completed')
                                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300">🎉 Selesai</span>
                                @else
                                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300">❌ Ditolak</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <button wire:click="openActionModal({{ $r->id }})" class="px-3.5 py-1.5 rounded-lg text-xs font-bold bg-emerald-700 hover:bg-emerald-600 text-white shadow">
                                    ⚙️ Urus Permohonan
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-zinc-400 text-sm">
                                Tiada permohonan pejabat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal -->
    @if($showModal && $selectedRequest)
        <div class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white dark:bg-zinc-800 rounded-2xl max-w-md w-full p-6 shadow-2xl border border-zinc-200 dark:border-zinc-700 space-y-5">
                <div class="flex justify-between items-center border-b border-zinc-100 dark:border-zinc-700 pb-3">
                    <h3 class="text-lg font-bold text-zinc-900 dark:text-white flex items-center gap-2">
                        <span>📦</span> Permohonan #{{ $selectedRequest->request_number }}
                    </h3>
                    <button wire:click="$set('showModal', false)" class="text-zinc-400 hover:text-zinc-600 font-bold">✕</button>
                </div>

                <form wire:submit.prevent="updateStatus" class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Status Kelulusan</label>
                        <select wire:model="newStatus" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                            <option value="pending">⏳ Menunggu (Pending)</option>
                            <option value="approved">✅ Diluluskan (Approved)</option>
                            <option value="completed">🎉 Selesai Diserah (Completed)</option>
                            <option value="rejected">❌ Ditolak (Rejected)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Catatan Pentadbir</label>
                        <textarea wire:model="adminRemarks" rows="3" placeholder="Maklum balas tindakan..." class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500"></textarea>
                    </div>

                    <div class="flex justify-end gap-3 pt-3 border-t border-zinc-100 dark:border-zinc-700">
                        <button type="button" wire:click="$set('showModal', false)" class="px-4 py-2 rounded-xl text-xs font-bold text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-700">
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold bg-emerald-700 hover:bg-emerald-600 text-white shadow">
                            Simpan & Maklumkan Staff
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
