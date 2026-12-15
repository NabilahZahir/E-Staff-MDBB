<?php

use App\Models\Announcement;
use App\Models\Unit;
use App\Models\User;
use App\Notifications\NewAnnouncementNotification;
use Illuminate\Support\Facades\Notification;
use Livewire\Volt\Component;

new class extends Component {
    public string $title = '';
    public string $content = '';
    public string $type = 'info';
    public ?int $unit_id = null;
    public bool $is_pinned = false;

    public bool $showModal = false;
    public string $successMessage = '';

    public function createAnnouncement()
    {
        $this->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string|min:5',
            'type' => 'required|in:info,warning,urgent,event',
            'unit_id' => 'nullable|exists:units,id',
            'is_pinned' => 'boolean',
        ]);

        $announcement = Announcement::create([
            'title' => $this->title,
            'content' => $this->content,
            'type' => $this->type,
            'user_id' => auth()->id(),
            'unit_id' => $this->unit_id ?: null,
            'is_pinned' => $this->is_pinned,
        ]);

        $recipients = User::query()
            ->where('is_active', true)
            ->when($announcement->unit_id, fn ($q) => $q->where('unit_id', $announcement->unit_id))
            ->get();

        if ($recipients->isNotEmpty()) {
            Notification::send($recipients, new NewAnnouncementNotification($announcement));
        }

        $this->reset(['title', 'content', 'type', 'unit_id', 'is_pinned', 'showModal']);
        $this->successMessage = "Pengumuman baharu telah berjaya diterbitkan.";
    }

    public function togglePin(int $id)
    {
        $ann = Announcement::findOrFail($id);
        $ann->update(['is_pinned' => !$ann->is_pinned]);
        $this->successMessage = "Status sematan (pin) telah dikemaskini.";
    }

    public function deleteAnnouncement(int $id)
    {
        $ann = Announcement::findOrFail($id);
        $ann->delete();
        $this->successMessage = "Pengumuman telah dipadam.";
    }

    public function with(): array
    {
        return [
            'announcements' => Announcement::with(['user', 'unit'])->latest()->get(),
            'units' => Unit::all(),
        ];
    }
}; ?>

<div class="p-6 space-y-8">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-zinc-900 dark:text-white flex items-center gap-2">
                <span>📢</span> Pengurusan Pengumuman Rasmi
            </h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">
                Terbitkan makluman rasmi, pekeliling, atau arahan pentadbiran untuk paparan semua staff.
            </p>
        </div>

        <button wire:click="$set('showModal', true)" class="px-5 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-600 text-white font-bold text-xs shadow transition-all flex items-center gap-2">
            <span>➕</span> Terbitkan Pengumuman Baharu
        </button>
    </div>

    @if($successMessage)
        <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-sm font-semibold flex justify-between items-center">
            <span>✅ {{ $successMessage }}</span>
            <button wire:click="$set('successMessage', '')" class="text-emerald-700 hover:underline text-xs">✕ Tutup</button>
        </div>
    @endif

    <div class="space-y-4">
        @forelse($announcements as $ann)
            <div class="p-6 rounded-2xl bg-white dark:bg-zinc-800 border border-zinc-200/80 dark:border-zinc-700/80 shadow-sm flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                <div class="space-y-2 flex-1">
                    <div class="flex items-center gap-2">
                        @if($ann->is_pinned)
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-100 text-amber-900 border border-amber-300">📌 Pinned</span>
                        @endif
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase {{ $ann->type === 'urgent' ? 'bg-rose-100 text-rose-800' : 'bg-emerald-100 text-emerald-800' }}">
                            {{ $ann->type }}
                        </span>
                        @if($ann->unit)
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-zinc-100 text-zinc-600 dark:bg-zinc-700 dark:text-zinc-300">
                                Sasaran: {{ $ann->unit->name }}
                            </span>
                        @endif
                    </div>

                    <h3 class="font-bold text-lg text-zinc-900 dark:text-white">{{ $ann->title }}</h3>
                    <p class="text-sm text-zinc-600 dark:text-zinc-300 whitespace-pre-line leading-relaxed">{{ $ann->content }}</p>
                    <span class="text-[11px] text-zinc-400 block">Diterbitkan: {{ $ann->created_at->format('d/m/Y H:i') }} oleh {{ $ann->user->name ?? 'Admin' }}</span>
                </div>

                <div class="flex items-center gap-2 shrink-0 self-end md:self-center">
                    <button wire:click="togglePin({{ $ann->id }})" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-zinc-100 dark:bg-zinc-700 text-zinc-700 dark:text-zinc-200 hover:bg-zinc-200">
                        {{ $ann->is_pinned ? '📌 Unpin' : '📌 Semat (Pin)' }}
                    </button>
                    <button wire:confirm="Adakah anda pasti untuk memadam pengumuman ini?" wire:click="deleteAnnouncement({{ $ann->id }})" class="px-3 py-1.5 rounded-lg text-xs font-bold text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950">
                        🗑️ Padam
                    </button>
                </div>
            </div>
        @empty
            <div class="p-12 text-center text-zinc-400 bg-white dark:bg-zinc-800 rounded-2xl border border-zinc-200 dark:border-zinc-700">
                Tiada pengumuman rasmi diterbitkan.
            </div>
        @endforelse
    </div>

    <!-- Modal -->
    @if($showModal)
        <div class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white dark:bg-zinc-800 rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-zinc-200 dark:border-zinc-700 space-y-5">
                <div class="flex justify-between items-center border-b border-zinc-100 dark:border-zinc-700 pb-3">
                    <h3 class="text-lg font-bold text-zinc-900 dark:text-white flex items-center gap-2">
                        <span>📢</span> Terbitkan Pengumuman Rasmi
                    </h3>
                    <button wire:click="$set('showModal', false)" class="text-zinc-400 hover:text-zinc-600 font-bold">✕</button>
                </div>

                <form wire:submit.prevent="createAnnouncement" class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Tajuk Pengumuman</label>
                        <input type="text" wire:model="title" placeholder="cth: Pekeliling Cuti Kebangsaan & Waktu Operasi Pejabat" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                        @error('title') <span class="text-xs text-rose-500 font-semibold mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Jenis Makluman</label>
                            <select wire:model="type" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                                <option value="info">Makluman Am (Info)</option>
                                <option value="warning">Peringatan Penting (Warning)</option>
                                <option value="urgent">Sangat Desak (Urgent)</option>
                                <option value="event">Program / Event Pejabat</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Sasaran Unit (Pilihan)</label>
                            <select wire:model="unit_id" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                                <option value="">Semua Staff & Unit</option>
                                @foreach($units as $u)
                                    <option value="{{ $u->id }}">{{ $u->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Kandungan Pengumuman</label>
                        <textarea wire:model="content" rows="4" placeholder="Tulis perenggan kandungan makluman..." class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500"></textarea>
                        @error('content') <span class="text-xs text-rose-500 font-semibold mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div class="flex items-center gap-2">
                        <input type="checkbox" wire:model="is_pinned" id="is_pinned" class="rounded text-emerald-600 focus:ring-emerald-500">
                        <label for="is_pinned" class="text-xs font-bold text-zinc-700 dark:text-zinc-300">Sematkan di bahagian atas (Pin to Top)</label>
                    </div>

                    <div class="flex justify-end gap-3 pt-3 border-t border-zinc-100 dark:border-zinc-700">
                        <button type="button" wire:click="$set('showModal', false)" class="px-4 py-2 rounded-xl text-xs font-bold text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-700">
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold bg-emerald-700 hover:bg-emerald-600 text-white shadow">
                            Terbitkan Sekarang
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
