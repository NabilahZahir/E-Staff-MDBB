<?php

use App\Models\Unit;
use App\Models\User;
use Livewire\Volt\Component;

new class extends Component {
    public string $name = '';
    public string $code = '';
    public string $description = '';
    public ?int $head_of_unit_id = null;

    public ?int $editingUnitId = null;
    public bool $showModal = false;
    public string $successMessage = '';

    public function openCreateModal()
    {
        $this->reset(['name', 'code', 'description', 'head_of_unit_id', 'editingUnitId']);
        $this->showModal = true;
    }

    public function openEditModal(int $unitId)
    {
        $unit = Unit::findOrFail($unitId);
        $this->editingUnitId = $unit->id;
        $this->name = $unit->name;
        $this->code = $unit->code;
        $this->description = $unit->description ?? '';
        $this->head_of_unit_id = $unit->head_of_unit_id;
        $this->showModal = true;
    }

    public function saveUnit()
    {
        $rules = [
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:20|unique:units,code,' . ($this->editingUnitId ?? 'NULL'),
            'description' => 'nullable|string',
            'head_of_unit_id' => 'nullable|exists:users,id',
        ];

        $this->validate($rules);

        if ($this->editingUnitId) {
            $unit = Unit::findOrFail($this->editingUnitId);
            $unit->update([
                'name' => $this->name,
                'code' => strtoupper($this->code),
                'description' => $this->description,
                'head_of_unit_id' => $this->head_of_unit_id ?: null,
            ]);

            // Assign unit_id to the designated ketua unit if selected
            if ($this->head_of_unit_id) {
                User::where('id', $this->head_of_unit_id)->update(['unit_id' => $unit->id]);
            }

            $this->successMessage = "Maklumat Unit '{$unit->name}' dan pelantikan Ketua Unit telah berjaya dikemas kini.";
        } else {
            $unit = Unit::create([
                'name' => $this->name,
                'code' => strtoupper($this->code),
                'description' => $this->description,
                'head_of_unit_id' => $this->head_of_unit_id ?: null,
            ]);

            if ($this->head_of_unit_id) {
                User::where('id', $this->head_of_unit_id)->update(['unit_id' => $unit->id]);
            }

            $this->successMessage = "Unit baharu '{$unit->name}' telah berjaya ditambah.";
        }

        $this->showModal = false;
        $this->reset(['name', 'code', 'description', 'head_of_unit_id', 'editingUnitId']);
    }

    public function deleteUnit(int $unitId)
    {
        $unit = Unit::findOrFail($unitId);
        $unit->delete();
        $this->successMessage = "Unit telah dipadam.";
    }

    public function with(): array
    {
        return [
            'units' => Unit::with(['headOfUnit', 'staff'])->get(),
            'allUsers' => User::orderBy('name')->get(),
        ];
    }
}; ?>

<div class="p-6 space-y-8">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-zinc-900 dark:text-white flex items-center gap-2">
                <span>🏛️</span> Pengurusan Unit & Pelantikan Ketua Unit
            </h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">
                Urus maklumat unit/jabatan dan tetapkan Ketua Unit untuk menerima notifikasi aduan terus via e-mel.
            </p>
        </div>

        <button wire:click="openCreateModal" class="px-5 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-600 text-white font-bold text-xs shadow transition-all flex items-center gap-2">
            <span>➕</span> Tambah Unit Baharu
        </button>
    </div>

    @if($successMessage)
        <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-sm font-semibold flex justify-between items-center">
            <span>✅ {{ $successMessage }}</span>
            <button wire:click="$set('successMessage', '')" class="text-emerald-700 hover:underline text-xs">✕ Tutup</button>
        </div>
    @endif

    <!-- Unit Cards Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse($units as $unit)
            <div class="bg-white dark:bg-zinc-800 rounded-2xl border border-zinc-200/80 dark:border-zinc-700/80 shadow-sm overflow-hidden flex flex-col justify-between hover:shadow-md transition-all">
                <div class="p-6 space-y-4">
                    <div class="flex justify-between items-start">
                        <span class="px-3 py-1 rounded-full text-xs font-mono font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">
                            {{ $unit->code }}
                        </span>
                        <span class="text-xs text-zinc-400 font-semibold">
                            👥 {{ $unit->staff->count() }} Staff
                        </span>
                    </div>

                    <div>
                        <h3 class="font-bold text-lg text-zinc-900 dark:text-white">{{ $unit->name }}</h3>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1">{{ $unit->description ?: 'Tiada keterangan khas.' }}</p>
                    </div>

                    <!-- Ketua Unit Badge -->
                    <div class="p-3.5 rounded-xl bg-zinc-50 dark:bg-zinc-900/60 border border-zinc-200/60 dark:border-zinc-700/60">
                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-emerald-700 dark:text-emerald-400 block">Ketua Unit (Penerima Aduan):</span>
                        @if($unit->headOfUnit)
                            <div class="flex items-center gap-2 mt-1.5">
                                <div class="w-7 h-7 rounded-lg bg-emerald-600 text-white font-bold text-xs flex items-center justify-center">
                                    {{ $unit->headOfUnit->initials() }}
                                </div>
                                <div>
                                    <p class="font-bold text-xs text-zinc-900 dark:text-white">{{ $unit->headOfUnit->name }}</p>
                                    <p class="text-[10px] text-zinc-400">{{ $unit->headOfUnit->email }}</p>
                                </div>
                            </div>
                        @else
                            <p class="text-xs text-rose-500 font-semibold mt-1">⚠️ Belum ditetapkan. (Aduan akan dihantar ke Admin)</p>
                        @endif
                    </div>
                </div>

                <div class="p-4 bg-zinc-50 dark:bg-zinc-900/50 border-t border-zinc-100 dark:border-zinc-700/60 flex justify-between items-center">
                    <button wire:click="openEditModal({{ $unit->id }})" class="px-3.5 py-1.5 rounded-lg text-xs font-bold bg-white dark:bg-zinc-800 border border-zinc-300 dark:border-zinc-600 text-zinc-700 dark:text-zinc-200 hover:border-emerald-500">
                        ✏️ Tetapkan Ketua / Edit
                    </button>
                    <button wire:confirm="Adakah anda pasti untuk memadam unit ini?" wire:click="deleteUnit({{ $unit->id }})" class="text-xs font-bold text-rose-600 hover:underline">
                        Padam
                    </button>
                </div>
            </div>
        @empty
            <div class="col-span-full p-12 text-center text-zinc-400 bg-white dark:bg-zinc-800 rounded-2xl border border-zinc-200 dark:border-zinc-700">
                Tiada unit berdaftar. Sila tambah unit baharu.
            </div>
        @endforelse
    </div>

    <!-- Modal Form -->
    @if($showModal)
        <div class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white dark:bg-zinc-800 rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-zinc-200 dark:border-zinc-700 space-y-5">
                <div class="flex justify-between items-center border-b border-zinc-100 dark:border-zinc-700 pb-3">
                    <h3 class="text-lg font-bold text-zinc-900 dark:text-white flex items-center gap-2">
                        <span>🏛️</span> {{ $editingUnitId ? 'Kemaskini Unit & Tetapkan Ketua Unit' : 'Tambah Unit Baharu' }}
                    </h3>
                    <button wire:click="$set('showModal', false)" class="text-zinc-400 hover:text-zinc-600 font-bold">✕</button>
                </div>

                <form wire:submit.prevent="saveUnit" class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Nama Unit / Jabatan</label>
                        <input type="text" wire:model="name" placeholder="cth: Unit Teknologi Maklumat & ICT" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                        @error('name') <span class="text-xs text-rose-500 font-semibold mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Kod Unit (Short Code)</label>
                        <input type="text" wire:model="code" placeholder="cth: IT / HR / PENTADBIRAN" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500 uppercase">
                        @error('code') <span class="text-xs text-rose-500 font-semibold mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Ketua Unit (Menerima Notifikasi Aduan via E-mel)</label>
                        <select wire:model="head_of_unit_id" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                            <option value="">-- Pilih Ketua Unit --</option>
                            @foreach($allUsers as $u)
                                <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }}) - {{ $u->role }}</option>
                            @endforeach
                        </select>
                        <span class="text-[11px] text-zinc-400 mt-1 block">Apabila staff membuat aduan sasaran ke unit ini, e-mel notifikasi akan dihantar secara automatik kepada Ketua Unit ini.</span>
                        @error('head_of_unit_id') <span class="text-xs text-rose-500 font-semibold mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Keterangan / Skop Tugas Unit</label>
                        <textarea wire:model="description" rows="3" placeholder="Penerangan ringkas fungsi unit..." class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500"></textarea>
                    </div>

                    <div class="flex justify-end gap-3 pt-3 border-t border-zinc-100 dark:border-zinc-700">
                        <button type="button" wire:click="$set('showModal', false)" class="px-4 py-2 rounded-xl text-xs font-bold text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-700">
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold bg-emerald-700 hover:bg-emerald-600 text-white shadow">
                            Simpan Maklumat Unit
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
