<?php

use App\Models\Complaint;
use App\Models\Unit;
use App\Models\User;
use App\Notifications\NewComplaintNotification;
use Illuminate\Support\Facades\Notification;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('components.layouts.staff-dashboard')] class extends Component {
    public string $title = '';
    public ?int $unit_id = null;
    public string $category = 'Fasiliti';
    public string $location = '';
    public string $priority = 'Medium';
    public string $description = '';

    public bool $showModal = false;
    public string $successMessage = '';
    public string $statusFilter = 'all';

    public function mount()
    {
        if (Unit::count() === 0) {
            $this->seedDefaultUnits();
        }
        $this->unit_id = Unit::first()?->id;
    }

    private function seedDefaultUnits()
    {
        $units = [
            ['name' => 'Unit Teknologi Maklumat & ICT', 'code' => 'IT', 'description' => 'Sokongan perkakasan, rangkaian & sistem pejabat'],
            ['name' => 'Unit Pengurusan Sumber Manusia', 'code' => 'HR', 'description' => 'Pengurusan perkhidmatan, cuti & kebajikan staff'],
            ['name' => 'Unit Pentadbiran & Fasiliti', 'code' => 'PENTADBIRAN', 'description' => 'Penyelenggaraan dewan, bilik mesyuarat & logistik'],
            ['name' => 'Unit Kewangan & Akaun', 'code' => 'KEWANGAN', 'description' => 'Pengurusan bajet, tuntutan & akaun'],
            ['name' => 'Unit Operasi & Perkhidmatan', 'code' => 'OPERASI', 'description' => 'Operasi harian & khidmat pelanggan internal'],
        ];

        foreach ($units as $u) {
            Unit::create($u);
        }
    }

    public function submitComplaint()
    {
        $this->validate([
            'title' => 'required|string|min:4|max:255',
            'unit_id' => 'required|exists:units,id',
            'category' => 'required|string',
            'location' => 'required|string|max:255',
            'priority' => 'required|in:Low,Medium,High,Urgent',
            'description' => 'required|string|min:10',
        ]);

        $ticketCount = Complaint::count() + 1;
        $ticketNumber = 'ADU-' . date('Y') . '-' . str_pad((string)$ticketCount, 4, '0', STR_PAD_LEFT);

        $complaint = Complaint::create([
            'ticket_number' => $ticketNumber,
            'user_id' => auth()->id(),
            'unit_id' => $this->unit_id,
            'title' => $this->title,
            'category' => $this->category,
            'location' => $this->location,
            'priority' => $this->priority,
            'description' => $this->description,
            'status' => 'pending',
        ]);

        // Notify Ketua Unit (Head of Unit) or Admins
        $unit = Unit::find($this->unit_id);
        $recipients = collect();

        if ($unit && $unit->headOfUnit) {
            $recipients->push($unit->headOfUnit);
        }

        // Also notify admins if no ketua unit or for visibility
        $admins = User::where('role', 'admin')->get();
        $recipients = $recipients->merge($admins)->unique('id');

        if ($recipients->isNotEmpty()) {
            Notification::send($recipients, new NewComplaintNotification($complaint));
        }

        $this->reset(['title', 'location', 'description', 'showModal']);
        $this->successMessage = "Aduan #{$ticketNumber} telah berjaya dihantar kepada {$unit->name}. Notifikasi e-mel telah diproses.";
    }

    public function with(): array
    {
        $query = Complaint::with('unit')->where('user_id', auth()->id());

        if ($this->statusFilter !== 'all') {
            $query->where('status', $this->statusFilter);
        }

        return [
            'units' => Unit::all(),
            'complaints' => $query->latest()->get(),
        ];
    }
}; ?>

<div class="p-6 space-y-8">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-zinc-900 dark:text-white flex items-center gap-2">
                <span>⚠️</span> Modul Aduan Fasiliti & Pejabat
            </h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">
                Hantar aduan kerosakan fasiliti, masalah ICT, atau isu pentadbiran terus kepada Unit berkenaan.
            </p>
        </div>

        <button wire:click="$set('showModal', true)" class="px-5 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-600 text-white font-bold text-xs shadow transition-all flex items-center gap-2">
            <span>➕</span> Hantar Aduan Baharu
        </button>
    </div>

    @if($successMessage)
        <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-sm font-semibold flex justify-between items-center">
            <span>✅ {{ $successMessage }}</span>
            <button wire:click="$set('successMessage', '')" class="text-emerald-700 hover:underline text-xs">✕ Tutup</button>
        </div>
    @endif

    <!-- Status Filters -->
    <div class="flex items-center gap-2 overflow-x-auto pb-1 border-b border-zinc-200 dark:border-zinc-700">
        <button wire:click="$set('statusFilter', 'all')" class="px-4 py-2 text-xs font-bold rounded-xl transition-all {{ $statusFilter === 'all' ? 'bg-emerald-700 text-white shadow' : 'bg-white dark:bg-zinc-800 text-zinc-600 dark:text-zinc-300' }}">Semua Aduan</button>
        <button wire:click="$set('statusFilter', 'pending')" class="px-4 py-2 text-xs font-bold rounded-xl transition-all {{ $statusFilter === 'pending' ? 'bg-amber-600 text-white shadow' : 'bg-white dark:bg-zinc-800 text-zinc-600 dark:text-zinc-300' }}">⏳ Menunggu (Pending)</button>
        <button wire:click="$set('statusFilter', 'in_progress')" class="px-4 py-2 text-xs font-bold rounded-xl transition-all {{ $statusFilter === 'in_progress' ? 'bg-blue-600 text-white shadow' : 'bg-white dark:bg-zinc-800 text-zinc-600 dark:text-zinc-300' }}">🔄 Dalam Tindakan</button>
        <button wire:click="$set('statusFilter', 'resolved')" class="px-4 py-2 text-xs font-bold rounded-xl transition-all {{ $statusFilter === 'resolved' ? 'bg-emerald-600 text-white shadow' : 'bg-white dark:bg-zinc-800 text-zinc-600 dark:text-zinc-300' }}">✅ Selesai</button>
        <button wire:click="$set('statusFilter', 'rejected')" class="px-4 py-2 text-xs font-bold rounded-xl transition-all {{ $statusFilter === 'rejected' ? 'bg-rose-600 text-white shadow' : 'bg-white dark:bg-zinc-800 text-zinc-600 dark:text-zinc-300' }}">❌ Ditolak</button>
    </div>

    <!-- Complaints History Table -->
    <div class="bg-white dark:bg-zinc-800 rounded-2xl border border-zinc-200/80 dark:border-zinc-700/80 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-zinc-100 dark:border-zinc-700/60 flex justify-between items-center">
            <h3 class="font-bold text-base text-zinc-900 dark:text-white flex items-center gap-2">
                <span>📋</span> Sejarah & Status Aduan Saya
            </h3>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-zinc-50 dark:bg-zinc-900/50 text-zinc-500 dark:text-zinc-400 uppercase text-[11px] font-semibold tracking-wider">
                    <tr>
                        <th class="px-6 py-3.5">No Tiket & Tajuk</th>
                        <th class="px-6 py-3.5">Unit Bertanggungjawab</th>
                        <th class="px-6 py-3.5">Lokasi & Keutamaan</th>
                        <th class="px-6 py-3.5">Tarikh Hantar</th>
                        <th class="px-6 py-3.5">Status</th>
                        <th class="px-6 py-3.5">Maklum Balas Admin</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100 dark:divide-zinc-700/50">
                    @forelse($complaints as $c)
                        <tr class="hover:bg-zinc-50/50 dark:hover:bg-zinc-700/20 transition-colors">
                            <td class="px-6 py-4">
                                <span class="text-xs font-mono font-bold text-emerald-700 dark:text-emerald-400">#{{ $c->ticket_number }}</span>
                                <p class="font-bold text-zinc-900 dark:text-white mt-0.5">{{ $c->title }}</p>
                                <p class="text-xs text-zinc-500 line-clamp-1 mt-0.5">{{ $c->description }}</p>
                            </td>
                            <td class="px-6 py-4">
                                <span class="font-bold text-xs text-zinc-700 dark:text-zinc-200">{{ $c->unit->name ?? 'Unit' }}</span>
                                @if($c->unit && $c->unit->headOfUnit)
                                    <span class="block text-[11px] text-zinc-400">Ketua: {{ $c->unit->headOfUnit->name }}</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <span class="text-xs text-zinc-600 dark:text-zinc-300">📍 {{ $c->location }}</span>
                                <span class="block text-[10px] uppercase font-bold mt-1 {{ $c->priority === 'Urgent' ? 'text-rose-600' : ($c->priority === 'High' ? 'text-amber-600' : 'text-zinc-500') }}">
                                    ⚡ {{ $c->priority }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-xs text-zinc-600 dark:text-zinc-400">
                                {{ $c->created_at->format('d/m/Y H:i') }}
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
                            <td class="px-6 py-4 text-xs text-zinc-600 dark:text-zinc-300 max-w-xs">
                                {{ $c->admin_remarks ?: '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-zinc-400 text-sm">
                                Tiada rekod aduan dihantar.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Submit Complaint Modal -->
    @if($showModal)
        <div class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white dark:bg-zinc-800 rounded-2xl max-w-xl w-full p-6 shadow-2xl border border-zinc-200 dark:border-zinc-700 space-y-5">
                <div class="flex justify-between items-center border-b border-zinc-100 dark:border-zinc-700 pb-3">
                    <h3 class="text-lg font-bold text-zinc-900 dark:text-white flex items-center gap-2">
                        <span>⚠️</span> Hantar Aduan Fasiliti & Pejabat
                    </h3>
                    <button wire:click="$set('showModal', false)" class="text-zinc-400 hover:text-zinc-600 font-bold">✕</button>
                </div>

                <form wire:submit.prevent="submitComplaint" class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Tajuk Ringkas Aduan</label>
                        <input type="text" wire:model="title" placeholder="cth: Kerosakan Penghawa Dingin Bilik Latihan 2" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                        @error('title') <span class="text-xs text-rose-500 font-semibold mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Pilih Unit Sasaran</label>
                            <select wire:model="unit_id" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                                @foreach($units as $u)
                                    <option value="{{ $u->id }}">{{ $u->name }}</option>
                                @endforeach
                            </select>
                            @error('unit_id') <span class="text-xs text-rose-500 font-semibold mt-1">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Kategori Aduan</label>
                            <select wire:model="category" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                                <option value="Fasiliti">Fasiliti & Bangunan</option>
                                <option value="IT & Rangkaian">IT & Rangkaian / PC</option>
                                <option value="Peralatan Pejabat">Peralatan / Perabot Pejabat</option>
                                <option value="Penyelenggaraan">Penyelenggaraan & Kebersihan</option>
                                <option value="Lain-lain">Lain-lain</option>
                            </select>
                            @error('category') <span class="text-xs text-rose-500 font-semibold mt-1">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Lokasi Kerosakan / Masalah</label>
                            <input type="text" wire:model="location" placeholder="cth: Aras 2, Bilik Mesyuarat Utama" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                            @error('location') <span class="text-xs text-rose-500 font-semibold mt-1">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Tahap Keutamaan</label>
                            <select wire:model="priority" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                                <option value="Low">Sederhana Rendah (Low)</option>
                                <option value="Medium">Biasa (Medium)</option>
                                <option value="High">Tinggi (High)</option>
                                <option value="Urgent">Sangat Desak (Urgent)</option>
                            </select>
                            @error('priority') <span class="text-xs text-rose-500 font-semibold mt-1">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Keterangan Terperinci Aduan</label>
                        <textarea wire:model="description" rows="4" placeholder="Jelaskan masalah secara terperinci untuk memudahkan tindakan Unit..." class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500"></textarea>
                        @error('description') <span class="text-xs text-rose-500 font-semibold mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div class="flex justify-end gap-3 pt-3 border-t border-zinc-100 dark:border-zinc-700">
                        <button type="button" wire:click="$set('showModal', false)" class="px-4 py-2 rounded-xl text-xs font-bold text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-700">
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold bg-emerald-700 hover:bg-emerald-600 text-white shadow">
                            Hantar Aduan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
