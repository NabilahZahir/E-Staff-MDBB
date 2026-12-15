<?php

use App\Models\OfficeRequest;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('components.layouts.staff-dashboard')] class extends Component {
    public string $request_type = 'Bekalan Alat Tulis';
    public string $item_details = '';
    public string $reason = '';
    public string $priority = 'Normal';

    public bool $showModal = false;
    public string $successMessage = '';

    public function submitRequest()
    {
        $this->validate([
            'request_type' => 'required|string',
            'item_details' => 'required|string|min:5',
            'reason' => 'nullable|string',
            'priority' => 'required|in:Normal,High,Urgent',
        ]);

        $count = OfficeRequest::count() + 1;
        $reqNumber = 'REQ-' . date('Y') . '-' . str_pad((string)$count, 4, '0', STR_PAD_LEFT);

        OfficeRequest::create([
            'request_number' => $reqNumber,
            'user_id' => auth()->id(),
            'request_type' => $this->request_type,
            'item_details' => $this->item_details,
            'reason' => $this->reason,
            'priority' => $this->priority,
            'status' => 'pending',
        ]);

        $this->reset(['item_details', 'reason', 'showModal']);
        $this->successMessage = "Permohonan Pejabat #{$reqNumber} telah berjaya dihantar untuk pertimbangan Pentadbir.";
    }

    public function with(): array
    {
        return [
            'requests' => OfficeRequest::where('user_id', auth()->id())->latest()->get(),
        ];
    }
}; ?>

<div class="p-6 space-y-8">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-zinc-900 dark:text-white flex items-center gap-2">
                <span>📦</span> Permohonan Pejabat (Office Requests)
            </h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">
                Permohonan alat tulis, perabot pejabat, perkakasan IT, kenderaan rasmi, dan khidmat logistik internal.
            </p>
        </div>

        <button wire:click="$set('showModal', true)" class="px-5 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-600 text-white font-bold text-xs shadow transition-all flex items-center gap-2">
            <span>➕</span> Permohonan Pejabat Baharu
        </button>
    </div>

    @if($successMessage)
        <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-sm font-semibold flex justify-between items-center">
            <span>✅ {{ $successMessage }}</span>
            <button wire:click="$set('successMessage', '')" class="text-emerald-700 hover:underline text-xs">✕ Tutup</button>
        </div>
    @endif

    <div class="bg-white dark:bg-zinc-800 rounded-2xl border border-zinc-200/80 dark:border-zinc-700/80 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-zinc-100 dark:border-zinc-700/60">
            <h3 class="font-bold text-base text-zinc-900 dark:text-white flex items-center gap-2">
                <span>📋</span> Sejarah & Status Permohonan Pejabat Saya
            </h3>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-zinc-50 dark:bg-zinc-900/50 text-zinc-500 dark:text-zinc-400 uppercase text-[11px] font-semibold tracking-wider">
                    <tr>
                        <th class="px-6 py-3.5">No Permohonan</th>
                        <th class="px-6 py-3.5">Jenis Permohonan</th>
                        <th class="px-6 py-3.5">Butiran Item / Item Dipohon</th>
                        <th class="px-6 py-3.5">Keutamaan & Tarikh</th>
                        <th class="px-6 py-3.5">Status</th>
                        <th class="px-6 py-3.5">Catatan Pentadbir</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100 dark:divide-zinc-700/50">
                    @forelse($requests as $r)
                        <tr class="hover:bg-zinc-50/50 dark:hover:bg-zinc-700/20 transition-colors">
                            <td class="px-6 py-4 font-mono font-bold text-emerald-700 dark:text-emerald-400">
                                #{{ $r->request_number }}
                            </td>
                            <td class="px-6 py-4 font-bold text-zinc-900 dark:text-white">
                                {{ $r->request_type }}
                            </td>
                            <td class="px-6 py-4 text-zinc-700 dark:text-zinc-200 max-w-sm">
                                <p class="font-medium text-xs whitespace-pre-line">{{ $r->item_details }}</p>
                                @if($r->reason)
                                    <span class="block text-[11px] text-zinc-400 mt-1">Sebab: {{ $r->reason }}</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-xs text-zinc-600 dark:text-zinc-400">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase border {{ $r->priority === 'Urgent' ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-zinc-100 text-zinc-700 border-zinc-200' }}">
                                    {{ $r->priority }}
                                </span>
                                <span class="block text-[11px] text-zinc-400 mt-1">{{ $r->created_at->format('d/m/Y H:i') }}</span>
                            </td>
                            <td class="px-6 py-4">
                                @if($r->status === 'pending')
                                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300">⏳ Menunggu</span>
                                @elseif($r->status === 'approved')
                                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300">✅ Diluluskan</span>
                                @elseif($r->status === 'completed')
                                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300">🎉 Selesai Diserah</span>
                                @else
                                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300">❌ Ditolak</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-xs text-zinc-600 dark:text-zinc-300 max-w-xs">
                                {{ $r->admin_remarks ?: '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-zinc-400 text-sm">
                                Tiada rekod permohonan pejabat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Form -->
    @if($showModal)
        <div class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white dark:bg-zinc-800 rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-zinc-200 dark:border-zinc-700 space-y-5">
                <div class="flex justify-between items-center border-b border-zinc-100 dark:border-zinc-700 pb-3">
                    <h3 class="text-lg font-bold text-zinc-900 dark:text-white flex items-center gap-2">
                        <span>📦</span> Permohonan Pejabat Baharu
                    </h3>
                    <button wire:click="$set('showModal', false)" class="text-zinc-400 hover:text-zinc-600 font-bold">✕</button>
                </div>

                <form wire:submit.prevent="submitRequest" class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Jenis Permohonan</label>
                        <select wire:model="request_type" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                            <option value="Bekalan Alat Tulis">Bekalan Alat Tulis (Stationery)</option>
                            <option value="Perabot & Kelengkapan">Perabot & Kelengkapan Pejabat</option>
                            <option value="Sokongan IT & Aksesori">Sokongan IT & Perkakasan PC</option>
                            <option value="Kenderaan Pejabat / Transport">Kenderaan Pejabat / Transport</option>
                            <option value="Akses Kad / Servis Kunci">Akses Kad / Kunci / Keselamatan</option>
                            <option value="Lain-lain Permohonan">Lain-lain Permohonan</option>
                        </select>
                        @error('request_type') <span class="text-xs text-rose-500 font-semibold mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Butiran Item & Kuantiti Dipohon</label>
                        <textarea wire:model="item_details" rows="3" placeholder="cth: 2 ream Kertas A4 80gsm, 5 unit pen biru, 1 set Toner Printer HP..." class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500"></textarea>
                        @error('item_details') <span class="text-xs text-rose-500 font-semibold mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Tahap Keutamaan</label>
                        <select wire:model="priority" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                            <option value="Normal">Biasa (Normal)</option>
                            <option value="High">Tinggi (High)</option>
                            <option value="Urgent">Sangat Desak (Urgent)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Sebab / Tujuan Permohonan</label>
                        <input type="text" wire:model="reason" placeholder="cth: Stok pejabat kehabisan untuk kegunaan mesyuarat..." class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                    </div>

                    <div class="flex justify-end gap-3 pt-3 border-t border-zinc-100 dark:border-zinc-700">
                        <button type="button" wire:click="$set('showModal', false)" class="px-4 py-2 rounded-xl text-xs font-bold text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-700">
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold bg-emerald-700 hover:bg-emerald-600 text-white shadow">
                            Hantar Permohonan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
