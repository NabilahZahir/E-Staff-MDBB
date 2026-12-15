<?php

use App\Models\LeaveType;
use function Livewire\Volt\layout;
use Livewire\Volt\Component;

layout('components.layouts.app');

new class extends Component {
    public $search = '';

    // Form fields
    public $editing_id = null;
    public $name = '';
    public $code = '';
    public $days_allowed = 25;
    public $requires_document = false;
    public $is_paid = true;
    public $is_active = true;
    public $description = '';

    public $showTypeModal = false;
    public $successMessage = '';

    protected function rules(): array
    {
        return [
            'name' => 'required|string|min:3',
            'code' => 'required|string|max:10|unique:leave_types,code,' . ($this->editing_id ?? 'NULL'),
            'days_allowed' => 'required|integer|min:0',
            'requires_document' => 'boolean',
            'is_paid' => 'boolean',
            'is_active' => 'boolean',
            'description' => 'nullable|string|max:500',
        ];
    }

    public function openCreateModal()
    {
        $this->reset(['editing_id', 'name', 'code', 'description']);
        $this->days_allowed = 25;
        $this->requires_document = false;
        $this->is_paid = true;
        $this->is_active = true;
        $this->showTypeModal = true;
    }

    public function editType($id)
    {
        $type = LeaveType::findOrFail($id);
        $this->editing_id = $type->id;
        $this->name = $type->name;
        $this->code = $type->code;
        $this->days_allowed = $type->days_allowed;
        $this->requires_document = (bool) $type->requires_document;
        $this->is_paid = (bool) $type->is_paid;
        $this->is_active = (bool) $type->is_active;
        $this->description = $type->description ?? '';

        $this->showTypeModal = true;
    }

    public function toggleActiveStatus($id)
    {
        $type = LeaveType::findOrFail($id);
        $type->is_active = ! $type->is_active;
        $type->save();

        $statusStr = $type->is_active ? 'diaktifkan' : 'dinyahaktifkan';
        $this->successMessage = "Jenis cuti '{$type->name}' telah {$statusStr}.";
    }

    public function saveType()
    {
        $this->validate();

        $data = [
            'name' => $this->name,
            'code' => strtoupper($this->code),
            'days_allowed' => $this->days_allowed,
            'requires_document' => $this->requires_document,
            'is_paid' => $this->is_paid,
            'is_active' => $this->is_active,
            'description' => $this->description,
        ];

        if ($this->editing_id) {
            $type = LeaveType::findOrFail($this->editing_id);
            $type->update($data);
            $this->successMessage = "Jenis cuti '{$type->name}' berjaya dikemaskini.";
        } else {
            LeaveType::create($data);
            $this->successMessage = "Kategori cuti baharu '{$this->name}' berjaya ditambah.";
        }

        $this->showTypeModal = false;
    }

    public function with(): array
    {
        $query = LeaveType::query();

        if ($this->search) {
            $query->where('name', 'like', '%' . $this->search . '%')
                  ->orWhere('code', 'like', '%' . $this->search . '%')
                  ->orWhere('description', 'like', '%' . $this->search . '%');
        }

        return [
            'types' => $query->orderBy('name')->get(),
            'totalTypesCount' => LeaveType::count(),
            'activeTypesCount' => LeaveType::where('is_active', true)->count(),
        ];
    }
}; ?>

<div class="p-6 space-y-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-100 dark:bg-emerald-950/60 border border-emerald-300 dark:border-emerald-800 text-xs font-bold text-emerald-800 dark:text-emerald-300 mb-2">
                🏛️ Pentadbiran Polisi Cuti MDBB
            </div>
            <h1 class="text-2xl font-black text-zinc-900 dark:text-white flex items-center gap-2">
                <span>📋</span> Pengurusan Kategori & Jenis Cuti
            </h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-0.5">
                Konfigurasikan jenis cuti, kelayakan hari tahunan, syarat dokumen sokongan dan status pengaktifan.
            </p>
        </div>

        <button wire:click="openCreateModal" class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-emerald-700 to-teal-700 hover:from-emerald-600 hover:to-teal-600 text-white font-bold text-sm shadow-md transition-all flex items-center gap-2">
            <span>➕</span> Tambah Jenis Cuti
        </button>
    </div>

    @if($successMessage)
        <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-sm font-semibold flex justify-between items-center shadow-sm">
            <span class="flex items-center gap-2">
                <span>✅</span> {{ $successMessage }}
            </span>
            <button wire:click="$set('successMessage', '')" class="text-emerald-700 hover:underline font-bold text-xs">✕ Tutup</button>
        </div>
    @endif

    <!-- Search Box -->
    <div class="bg-white dark:bg-zinc-800 p-4 rounded-2xl border border-zinc-200/80 dark:border-zinc-700/80 shadow-sm flex items-center justify-between">
        <div class="w-full md:w-96 relative">
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari nama atau kod jenis cuti..." class="w-full pl-9 pr-4 py-2 rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 text-sm focus:ring-2 focus:ring-emerald-500 text-zinc-900 dark:text-white">
            <span class="absolute left-3 top-2.5 text-zinc-400 text-sm">🔍</span>
        </div>
        <div class="text-xs text-zinc-500 font-bold">
            Jumlah Kategori: {{ $totalTypesCount }} (Aktif: {{ $activeTypesCount }})
        </div>
    </div>

    <!-- Table -->
    <div class="bg-white dark:bg-zinc-800 rounded-2xl border border-zinc-200/80 dark:border-zinc-700/80 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-zinc-50 dark:bg-zinc-900/50 text-zinc-500 dark:text-zinc-400 uppercase text-[11px] font-semibold tracking-wider">
                    <tr>
                        <th class="px-6 py-3.5">Nama Jenis Cuti</th>
                        <th class="px-6 py-3.5">Kod</th>
                        <th class="px-6 py-3.5 text-center">Kelayakan Asal</th>
                        <th class="px-6 py-3.5 text-center">Imbuhan Gaji</th>
                        <th class="px-6 py-3.5 text-center">Dokumen Sokongan</th>
                        <th class="px-6 py-3.5 text-center">Status</th>
                        <th class="px-6 py-3.5 text-right">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100 dark:divide-zinc-700/50">
                    @forelse($types as $type)
                        <tr class="hover:bg-zinc-50/50 dark:hover:bg-zinc-700/20 transition-colors {{ !$type->is_active ? 'opacity-60 bg-zinc-50/50 dark:bg-zinc-900/30' : '' }}">
                            <td class="px-6 py-4">
                                <span class="font-bold text-zinc-900 dark:text-white block">{{ $type->name }}</span>
                                <span class="text-xs text-zinc-400">{{ $type->description ?: 'Tiada keterangan khas' }}</span>
                            </td>
                            <td class="px-6 py-4 font-mono font-bold text-emerald-700 dark:text-emerald-400 text-xs">
                                {{ $type->code }}
                            </td>
                            <td class="px-6 py-4 text-center font-bold text-zinc-800 dark:text-zinc-200">
                                {{ $type->days_allowed }} Hari / Tahun
                            </td>
                            <td class="px-6 py-4 text-center">
                                @if($type->is_paid)
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">Bergaji</span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300">Tanpa Gaji</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center">
                                @if($type->requires_document)
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300">Wajib Sijil</span>
                                @else
                                    <span class="text-xs text-zinc-400">Tidak wajib</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center">
                                @if($type->is_active)
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">🟢 Aktif</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-300">🔴 Tidak Aktif</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right space-x-2 shrink-0">
                                <button wire:click="editType({{ $type->id }})" class="px-3 py-1.5 rounded-lg bg-emerald-700 hover:bg-emerald-600 text-white text-xs font-bold transition-all shadow-xs">
                                    ✏️ Edit
                                </button>
                                <button wire:click="toggleActiveStatus({{ $type->id }})" class="px-2.5 py-1.5 rounded-lg text-xs font-bold transition-all border {{ $type->is_active ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200' }}">
                                    {{ $type->is_active ? 'Nyahaktif' : 'Aktifkan' }}
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-zinc-400 text-sm">
                                Tiada kategori jenis cuti dijumpai.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Form Add / Edit Leave Type -->
    @if($showTypeModal)
        <div class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white dark:bg-zinc-800 rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-zinc-200 dark:border-zinc-700 space-y-5">
                <div class="flex justify-between items-center border-b border-zinc-100 dark:border-zinc-700 pb-3">
                    <h3 class="text-lg font-bold text-zinc-900 dark:text-white flex items-center gap-2">
                        <span>📋</span> {{ $editing_id ? 'Kemaskini Kategori Cuti' : 'Daftar Kategori Cuti Baharu' }}
                    </h3>
                    <button wire:click="$set('showTypeModal', false)" class="text-zinc-400 hover:text-zinc-600 font-bold">✕</button>
                </div>

                <form wire:submit.prevent="saveType" class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Nama Jenis Cuti</label>
                        <input type="text" wire:model="name" placeholder="Contoh: Cuti Bersalin" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                        @error('name') <span class="text-xs text-rose-500 font-bold block mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Kod Singkatan</label>
                            <input type="text" wire:model="code" placeholder="CB" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500 uppercase">
                            @error('code') <span class="text-xs text-rose-500 font-bold block mt-1">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Kelayakan Asal (Hari/Tahun)</label>
                            <input type="number" wire:model="days_allowed" min="0" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                            @error('days_allowed') <span class="text-xs text-rose-500 font-bold block mt-1">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4 pt-2">
                        <label class="flex items-center gap-2 cursor-pointer text-xs font-bold text-zinc-700 dark:text-zinc-300">
                            <input type="checkbox" wire:model="requires_document" class="rounded border-zinc-300 text-emerald-600 focus:ring-emerald-500">
                            Wajib Dokumen / Sijil Sakit
                        </label>

                        <label class="flex items-center gap-2 cursor-pointer text-xs font-bold text-zinc-700 dark:text-zinc-300">
                            <input type="checkbox" wire:model="is_paid" class="rounded border-zinc-300 text-emerald-600 focus:ring-emerald-500">
                            Cuti Bergaji Penuh
                        </label>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Keterangan & Polisi</label>
                        <textarea wire:model="description" rows="2" placeholder="Sila masukkan syarat kelayakan atau polisi MDBB..." class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500"></textarea>
                        @error('description') <span class="text-xs text-rose-500 font-bold block mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div class="flex justify-end gap-3 pt-3 border-t border-zinc-100 dark:border-zinc-700">
                        <button type="button" wire:click="$set('showTypeModal', false)" class="px-4 py-2 rounded-xl text-xs font-bold text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-700">
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold bg-emerald-700 hover:bg-emerald-600 text-white shadow">
                            Simpan Jenis Cuti
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
