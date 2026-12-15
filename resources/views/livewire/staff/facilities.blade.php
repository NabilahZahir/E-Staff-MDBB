<?php

use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

use App\Models\Facility;
use App\Models\FacilityBooking;
use Carbon\Carbon;

new #[Layout('components.layouts.staff-dashboard')] class extends Component {
    public $category_filter = 'all';
    public $selected_facility = null;
    public $booking_date;
    public $start_time = '09:00';
    public $end_time = '11:00';
    public $purpose = '';
    public $attendees_count = 10;

    public $showBookingModal = false;
    public $successMessage = '';
    public $errorMessage = '';

    protected $rules = [
        'booking_date' => 'required|date|after_or_equal:today',
        'start_time' => 'required|string',
        'end_time' => 'required|string',
        'purpose' => 'required|string|min:5',
        'attendees_count' => 'required|integer|min:1',
    ];

    public function mount()
    {
        $this->booking_date = now()->format('Y-m-d');
    }

    public function openBookingModal($facilityId)
    {
        $this->selected_facility = Facility::findOrFail($facilityId);
        $this->attendees_count = min(10, $this->selected_facility->capacity);
        $this->errorMessage = '';
        $this->showBookingModal = true;
    }

    public function submitBooking()
    {
        $this->validate();

        if (!$this->selected_facility || $this->selected_facility->status !== 'available') {
            $this->errorMessage = 'Fasiliti ini tidak tersedia untuk tempahan.';
            return;
        }

        // Check for double booking (overlap validation)
        $existingOverlap = FacilityBooking::where('facility_id', $this->selected_facility->id)
            ->whereDate('booking_date', $this->booking_date)
            ->whereNotIn('status', ['rejected', 'cancelled'])
            ->where('start_time', '<', $this->end_time)
            ->where('end_time', '>', $this->start_time)
            ->first();

        if ($existingOverlap) {
            $this->errorMessage = 'Terdapat pertindihan masa tempahan pada tarikh dan waktu yang dipilih. Sila pilih waktu lain.';
            return;
        }

        FacilityBooking::create([
            'user_id' => auth()->id(),
            'facility_id' => $this->selected_facility->id,
            'booking_date' => $this->booking_date,
            'start_time' => $this->start_time,
            'end_time' => $this->end_time,
            'purpose' => $this->purpose,
            'attendees_count' => $this->attendees_count,
            'status' => 'pending',
        ]);

        $this->reset(['purpose', 'selected_facility']);
        $this->showBookingModal = false;
        $this->successMessage = 'Permohonan tempahan fasiliti telah berjaya dihantar untuk pengesahan Pentadbir.';
    }

    public function cancelBooking($bookingId)
    {
        $booking = FacilityBooking::where('id', $bookingId)->where('user_id', auth()->id())->firstOrFail();
        $booking->update(['status' => 'cancelled']);
        $this->successMessage = 'Tempahan fasiliti telah dibatalkan.';
    }

    public function with(): array
    {
        $facilityQuery = Facility::query();

        if ($this->category_filter !== 'all') {
            $facilityQuery->where('category', $this->category_filter);
        }

        return [
            'facilities' => $facilityQuery->get(),
            'myBookings' => FacilityBooking::with('facility')->where('user_id', auth()->id())->latest()->get(),
        ];
    }
}; ?>

<div class="p-6 space-y-8">
    <!-- Header -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-zinc-900 dark:text-white flex items-center gap-2">
                <span>🏛️</span> Tempahan Kemudahan Pejabat Digital
            </h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-0.5">
                Semak ketersediaan bilik mesyuarat, dewan rasmi, dan bilik latihan pejabat serta buat tempahan serta-merta.
            </p>
        </div>
    </div>

    @if($successMessage)
        <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-sm font-medium flex justify-between items-center">
            <span>✅ {{ $successMessage }}</span>
            <button wire:click="$set('successMessage', '')" class="text-emerald-600 hover:text-emerald-800 font-bold text-xs">✕ Tutup</button>
        </div>
    @endif

    <!-- Category Filter Tabs -->
    <div class="flex items-center gap-2 overflow-x-auto pb-1 border-b border-zinc-200 dark:border-zinc-700">
        <button wire:click="$set('category_filter', 'all')" class="px-4 py-2 text-xs font-bold rounded-xl transition-all {{ $category_filter === 'all' ? 'bg-emerald-700 text-white shadow-md' : 'bg-white dark:bg-zinc-800 text-zinc-600 dark:text-zinc-300 hover:bg-zinc-100' }}">Semua Fasiliti</button>
        <button wire:click="$set('category_filter', 'Bilik Mesyuarat')" class="px-4 py-2 text-xs font-bold rounded-xl transition-all {{ $category_filter === 'Bilik Mesyuarat' ? 'bg-emerald-700 text-white shadow-md' : 'bg-white dark:bg-zinc-800 text-zinc-600 dark:text-zinc-300 hover:bg-zinc-100' }}">Bilik Mesyuarat</button>
        <button wire:click="$set('category_filter', 'Dewan')" class="px-4 py-2 text-xs font-bold rounded-xl transition-all {{ $category_filter === 'Dewan' ? 'bg-emerald-700 text-white shadow-md' : 'bg-white dark:bg-zinc-800 text-zinc-600 dark:text-zinc-300 hover:bg-zinc-100' }}">Dewan Utama</button>
        <button wire:click="$set('category_filter', 'Bilik Latihan')" class="px-4 py-2 text-xs font-bold rounded-xl transition-all {{ $category_filter === 'Bilik Latihan' ? 'bg-emerald-700 text-white shadow-md' : 'bg-white dark:bg-zinc-800 text-zinc-600 dark:text-zinc-300 hover:bg-zinc-100' }}">Bilik Latihan / Makmal</button>
        <button wire:click="$set('category_filter', 'Auditorium')" class="px-4 py-2 text-xs font-bold rounded-xl transition-all {{ $category_filter === 'Auditorium' ? 'bg-emerald-700 text-white shadow-md' : 'bg-white dark:bg-zinc-800 text-zinc-600 dark:text-zinc-300 hover:bg-zinc-100' }}">Auditorium</button>
    </div>

    <!-- Facilities Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse($facilities as $facility)
            <div class="bg-white dark:bg-zinc-800 rounded-2xl border border-zinc-200/80 dark:border-zinc-700/80 shadow-sm overflow-hidden flex flex-col justify-between hover:shadow-lg transition-all">
                <div class="p-6 space-y-4">
                    <div class="flex justify-between items-start">
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                            {{ $facility->category }}
                        </span>
                        @if($facility->status === 'available')
                            <span class="flex items-center gap-1.5 text-xs font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-100/60 dark:bg-emerald-900/40 px-2.5 py-1 rounded-full">
                                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span> Sedia Digunakan
                            </span>
                        @else
                            <span class="flex items-center gap-1.5 text-xs font-bold text-amber-600 dark:text-amber-400 bg-amber-100/60 dark:bg-amber-900/40 px-2.5 py-1 rounded-full">
                                🛠️ Penyelenggaraan
                            </span>
                        @endif
                    </div>

                    <div>
                        <h3 class="font-bold text-lg text-zinc-900 dark:text-white">{{ $facility->name }}</h3>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1 flex items-center gap-1">
                            📍 {{ $facility->location }} • 👥 Kapasiti: <span class="font-bold text-zinc-700 dark:text-zinc-200">{{ $facility->capacity }} Orang</span>
                        </p>
                    </div>

                    <p class="text-xs text-zinc-600 dark:text-zinc-300 line-clamp-2">
                        {{ $facility->description ?? 'Tiada penerangan khas.' }}
                    </p>

                    @if($facility->equipment)
                        <div class="pt-2 border-t border-zinc-100 dark:border-zinc-700/50">
                            <span class="text-[11px] font-bold uppercase text-zinc-400">Kemudahan Disediakan:</span>
                            <p class="text-xs font-medium text-zinc-700 dark:text-zinc-300 mt-0.5">
                                🔌 {{ $facility->equipment }}
                            </p>
                        </div>
                    @endif
                </div>

                <div class="p-4 bg-zinc-50 dark:bg-zinc-900/50 border-t border-zinc-100 dark:border-zinc-700/60 flex justify-end">
                    @if($facility->status === 'available')
                        <button wire:click="openBookingModal({{ $facility->id }})" class="w-full py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-600 text-white font-bold text-xs shadow transition-all flex items-center justify-center gap-2">
                            📅 Tempah Sekarang
                        </button>
                    @else
                        <button disabled class="w-full py-2.5 rounded-xl bg-zinc-200 dark:bg-zinc-700 text-zinc-400 font-bold text-xs cursor-not-allowed">
                            🚫 Tidak Tersedia
                        </button>
                    @endif
                </div>
            </div>
        @empty
            <div class="col-span-full p-12 text-center text-zinc-400 bg-white dark:bg-zinc-800 rounded-2xl border border-zinc-200 dark:border-zinc-700">
                Tiada fasiliti dalam kategori ini.
            </div>
        @endforelse
    </div>

    <!-- My Booking History Table -->
    <div class="bg-white dark:bg-zinc-800 rounded-2xl border border-zinc-200/80 dark:border-zinc-700/80 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-zinc-100 dark:border-zinc-700/60">
            <h3 class="font-bold text-base text-zinc-900 dark:text-white flex items-center gap-2">
                <span>📋</span> Sejarah Tempahan Fasiliti Saya
            </h3>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-zinc-50 dark:bg-zinc-900/50 text-zinc-500 dark:text-zinc-400 uppercase text-[11px] font-semibold tracking-wider">
                    <tr>
                        <th class="px-6 py-3.5">Fasiliti</th>
                        <th class="px-6 py-3.5">Tarikh</th>
                        <th class="px-6 py-3.5">Masa</th>
                        <th class="px-6 py-3.5">Tujuan Penggunaan</th>
                        <th class="px-6 py-3.5">Status</th>
                        <th class="px-6 py-3.5">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100 dark:divide-zinc-700/50">
                    @forelse($myBookings as $booking)
                        <tr class="hover:bg-zinc-50/50 dark:hover:bg-zinc-700/20 transition-colors">
                            <td class="px-6 py-4 font-bold text-zinc-900 dark:text-white">
                                {{ $booking->facility->name ?? 'Fasiliti' }}
                                <span class="block text-xs font-normal text-zinc-500">📍 {{ $booking->facility->location ?? '-' }}</span>
                            </td>
                            <td class="px-6 py-4 text-zinc-600 dark:text-zinc-300">
                                {{ $booking->booking_date->format('d/m/Y') }}
                            </td>
                            <td class="px-6 py-4 text-zinc-600 dark:text-zinc-300 font-mono text-xs">
                                {{ $booking->start_time }} - {{ $booking->end_time }}
                            </td>
                            <td class="px-6 py-4 text-zinc-600 dark:text-zinc-300 max-w-xs truncate" title="{{ $booking->purpose }}">
                                {{ $booking->purpose }}
                            </td>
                            <td class="px-6 py-4">
                                @if($booking->status === 'pending')
                                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300">⏳ Menunggu Kelulusan</span>
                                @elseif($booking->status === 'approved')
                                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300">✅ Disahkan</span>
                                @elseif($booking->status === 'cancelled')
                                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-zinc-100 text-zinc-700 dark:bg-zinc-700 dark:text-zinc-300">🚫 Dibatalkan</span>
                                @else
                                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300">❌ Ditolak</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                @if($booking->status === 'pending')
                                    <button wire:click="cancelBooking({{ $booking->id }})" class="text-xs font-bold text-rose-600 hover:underline">
                                        Batalkan
                                    </button>
                                @else
                                    <span class="text-xs text-zinc-400">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-zinc-400 text-sm">
                                Tiada rekod tempahan fasiliti.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Booking Modal -->
    @if($showBookingModal && $selected_facility)
        <div class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white dark:bg-zinc-800 rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-zinc-200 dark:border-zinc-700 space-y-5">
                <div class="flex justify-between items-center border-b border-zinc-100 dark:border-zinc-700 pb-3">
                    <div>
                        <h3 class="text-lg font-bold text-zinc-900 dark:text-white flex items-center gap-2">
                            <span>🏛️</span> Tempah {{ $selected_facility->name }}
                        </h3>
                        <p class="text-xs text-zinc-500">📍 {{ $selected_facility->location }} • Kapasiti Maksimum: {{ $selected_facility->capacity }} Orang</p>
                    </div>
                    <button wire:click="$set('showBookingModal', false)" class="text-zinc-400 hover:text-zinc-600 font-bold">✕</button>
                </div>

                @if($errorMessage)
                    <div class="p-3 rounded-xl bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200 text-xs font-semibold">
                        ⚠️ {{ $errorMessage }}
                    </div>
                @endif

                <form wire:submit.prevent="submitBooking" class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Tarikh Tempahan</label>
                        <input type="date" wire:model="booking_date" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                        @error('booking_date') <span class="text-xs text-rose-500 font-semibold mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Masa Mula</label>
                            <input type="time" wire:model="start_time" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                            @error('start_time') <span class="text-xs text-rose-500 font-semibold mt-1">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Masa Tamat</label>
                            <input type="time" wire:model="end_time" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                            @error('end_time') <span class="text-xs text-rose-500 font-semibold mt-1">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Anggaran Kehadiran (Orang)</label>
                        <input type="number" wire:model="attendees_count" min="1" max="{{ $selected_facility->capacity }}" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                        @error('attendees_count') <span class="text-xs text-rose-500 font-semibold mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Tujuan Penggunaan / Nama Program</label>
                        <textarea wire:model="purpose" rows="3" placeholder="cth. Mesyuarat Penyelarasan Projek e-Gov..." class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500"></textarea>
                        @error('purpose') <span class="text-xs text-rose-500 font-semibold mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div class="flex justify-end gap-3 pt-3 border-t border-zinc-100 dark:border-zinc-700">
                        <button type="button" wire:click="$set('showBookingModal', false)" class="px-4 py-2 rounded-xl text-xs font-bold text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-700">
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold bg-emerald-700 hover:bg-emerald-600 text-white shadow">
                            Hantar Tempahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
