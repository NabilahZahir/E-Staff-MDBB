<?php

use function Livewire\Volt\layout;
use Livewire\Volt\Component;

layout('components.layouts.app');
use App\Models\Facility;
use App\Models\FacilityBooking;

new class extends Component {
    public $activeTab = 'facilities'; // 'facilities' or 'bookings'

    // Form fields for Facility
    public $editing_facility_id = null;
    public $name = '';
    public $category = 'Bilik Mesyuarat';
    public $location = '';
    public $capacity = 20;
    public $description = '';
    public $equipment = '';
    public $status = 'available';

    // Booking approval modal fields
    public $selectedBooking = null;
    public $actionType = 'approve'; // 'approve' or 'reject'
    public $admin_remarks = '';

    public $showFacilityModal = false;
    public $showBookingModal = false;
    public $successMessage = '';
    public $errorMessage = '';

    protected $rules = [
        'name' => 'required|string|min:3',
        'category' => 'required|string',
        'location' => 'required|string',
        'capacity' => 'required|integer|min:1',
        'description' => 'nullable|string',
        'equipment' => 'nullable|string',
        'status' => 'required|in:available,maintenance',
    ];

    public function openCreateFacilityModal()
    {
        $this->reset(['editing_facility_id', 'name', 'location', 'description', 'equipment']);
        $this->category = 'Bilik Mesyuarat';
        $this->capacity = 20;
        $this->status = 'available';
        $this->showFacilityModal = true;
    }

    public function editFacility($id)
    {
        $fac = Facility::findOrFail($id);
        $this->editing_facility_id = $fac->id;
        $this->name = $fac->name;
        $this->category = $fac->category;
        $this->location = $fac->location;
        $this->capacity = $fac->capacity;
        $this->description = $fac->description;
        $this->equipment = $fac->equipment;
        $this->status = $fac->status;
        $this->showFacilityModal = true;
    }

    public function saveFacility()
    {
        $this->validate();

        $data = [
            'name' => $this->name,
            'category' => $this->category,
            'location' => $this->location,
            'capacity' => $this->capacity,
            'description' => $this->description,
            'equipment' => $this->equipment,
            'status' => $this->status,
        ];

        if ($this->editing_facility_id) {
            $fac = Facility::findOrFail($this->editing_facility_id);
            $fac->update($data);
            $this->successMessage = 'Maklumat fasiliti berjaya dikemaskini.';
        } else {
            Facility::create($data);
            $this->successMessage = 'Fasiliti baru berjaya ditambah.';
        }

        $this->showFacilityModal = false;
    }

    public function deleteFacility($id)
    {
        $fac = Facility::findOrFail($id);
        $fac->delete();
        $this->successMessage = 'Fasiliti telah dipadam daripada sistem.';
    }

    public function toggleFacilityStatus($id)
    {
        $fac = Facility::findOrFail($id);
        $fac->status = $fac->status === 'available' ? 'maintenance' : 'available';
        $fac->save();
        $this->successMessage = 'Status ketersediaan fasiliti telah dikemaskini.';
    }

    public function openBookingActionModal($id, $action)
    {
        $this->selectedBooking = FacilityBooking::with(['user', 'facility'])->findOrFail($id);
        $this->actionType = $action;
        $this->admin_remarks = '';
        $this->errorMessage = '';
        $this->showBookingModal = true;
    }

    public function processBookingAction()
    {
        if (!$this->selectedBooking) return;

        $newStatus = $this->actionType === 'approve' ? 'approved' : 'rejected';

        // Overlap validation check on approval
        if ($newStatus === 'approved') {
            $overlap = FacilityBooking::where('facility_id', $this->selectedBooking->facility_id)
                ->where('booking_date', $this->selectedBooking->booking_date)
                ->where('id', '!=', $this->selectedBooking->id)
                ->where('status', 'approved')
                ->where(function ($query) {
                    $query->whereBetween('start_time', [$this->selectedBooking->start_time, $this->selectedBooking->end_time])
                          ->orWhereBetween('end_time', [$this->selectedBooking->start_time, $this->selectedBooking->end_time])
                          ->orWhere(function ($q) {
                              $q->where('start_time', '<=', $this->selectedBooking->start_time)
                                ->where('end_time', '>=', $this->selectedBooking->end_time);
                          });
                })
                ->first();

            if ($overlap) {
                $this->errorMessage = 'Pertindihan jadual dikesan! Terdapat tempahan lain yang telah diluluskan pada waktu ini.';
                return;
            }
        }

        $this->selectedBooking->update([
            'status' => $newStatus,
            'admin_remarks' => $this->admin_remarks,
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        $this->successMessage = 'Status tempahan fasiliti telah berjaya dikemaskini kepada ' . strtoupper($newStatus) . '.';
        $this->showBookingModal = false;
    }

    public function with(): array
    {
        return [
            'facilities' => Facility::withCount(['bookings' => function($q) {
                $q->where('status', 'approved');
            }])->get(),
            'bookings' => FacilityBooking::with(['user', 'facility'])->latest()->get(),
            'pendingBookingsCount' => FacilityBooking::where('status', 'pending')->count(),
        ];
    }
}; ?>

<div class="p-6 space-y-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-zinc-900 dark:text-white flex items-center gap-2">
                <span>🏢</span> Pengurusan Fasiliti & Tempahan Dewan / Bilik
            </h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-0.5">
                Urus fasiliti pejabat, selenggara senarai ruang, dan luluskan tempahan program staff.
            </p>
        </div>
        <button wire:click="openCreateFacilityModal" class="px-5 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-600 text-white font-bold text-sm shadow-md transition-all flex items-center gap-2">
            ➕ Tambah Fasiliti Baru
        </button>
    </div>

    @if($successMessage)
        <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-sm font-medium flex justify-between items-center">
            <span>✅ {{ $successMessage }}</span>
            <button wire:click="$set('successMessage', '')" class="text-emerald-600 hover:text-emerald-800 font-bold text-xs">✕ Tutup</button>
        </div>
    @endif

    <!-- Main Navigation Bar -->
    <div class="flex items-center gap-2 border-b border-zinc-200 dark:border-zinc-700 pb-2">
        <button wire:click="$set('activeTab', 'facilities')" class="px-4 py-2 rounded-xl text-xs font-bold transition-all {{ $activeTab === 'facilities' ? 'bg-emerald-700 text-white shadow-md' : 'bg-white dark:bg-zinc-800 text-zinc-700 dark:text-zinc-300' }}">
            🏢 Senarai Fasiliti
        </button>
        <button wire:click="$set('activeTab', 'bookings')" class="px-4 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-2 {{ $activeTab === 'bookings' ? 'bg-emerald-700 text-white shadow-md' : 'bg-white dark:bg-zinc-800 text-zinc-700 dark:text-zinc-300' }}">
            <span>📋 Permohonan Tempahan</span>
            @if($pendingBookingsCount > 0)
                <span class="px-2 py-0.5 rounded-full text-[10px] bg-amber-400 text-amber-950 font-black">{{ $pendingBookingsCount }}</span>
            @endif
        </button>
    </div>

    <!-- Facilities List Tab -->
    @if($activeTab === 'facilities')
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @forelse($facilities as $facility)
                <div class="bg-white dark:bg-zinc-800 rounded-2xl border border-zinc-200/80 dark:border-zinc-700/80 shadow-sm overflow-hidden flex flex-col justify-between">
                    <div class="p-6 space-y-4">
                        <div class="flex justify-between items-start">
                            <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                                {{ $facility->category }}
                            </span>
                            <button wire:click="toggleFacilityStatus({{ $facility->id }})" class="text-xs font-bold px-2.5 py-1 rounded-full transition-all {{ $facility->status === 'available' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300' }}">
                                {{ $facility->status === 'available' ? '✅ Available' : '🛠️ Maintenance' }}
                            </button>
                        </div>

                        <div>
                            <h3 class="font-bold text-lg text-zinc-900 dark:text-white">{{ $facility->name }}</h3>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1 flex items-center gap-1">
                                📍 {{ $facility->location }} • 👥 Kapasiti: <span class="font-bold text-zinc-700 dark:text-zinc-200">{{ $facility->capacity }} Orang</span>
                            </p>
                        </div>

                        <p class="text-xs text-zinc-600 dark:text-zinc-300 line-clamp-2">
                            {{ $facility->description ?? 'Tiada penerangan.' }}
                        </p>

                        @if($facility->equipment)
                            <div class="pt-2 border-t border-zinc-100 dark:border-zinc-700/50 text-xs">
                                <span class="font-bold text-zinc-400">Peralatan:</span>
                                <p class="text-zinc-700 dark:text-zinc-300 font-medium">{{ $facility->equipment }}</p>
                            </div>
                        @endif
                    </div>

                    <div class="p-4 bg-zinc-50 dark:bg-zinc-900/50 border-t border-zinc-100 dark:border-zinc-700/60 flex justify-between items-center">
                        <span class="text-xs text-zinc-500 font-semibold">
                            Tempahan Aktif: <span class="font-bold text-emerald-700 dark:text-emerald-400">{{ $facility->bookings_count }}</span>
                        </span>
                        <div class="flex items-center gap-2">
                            <button wire:click="editFacility({{ $facility->id }})" class="px-3 py-1 rounded-lg bg-emerald-700 hover:bg-emerald-600 text-white text-xs font-bold">
                                Edit
                            </button>
                            <button wire:click="deleteFacility({{ $facility->id }})" onclick="return confirm('Adakah anda pasti untuk memadam fasiliti ini?')" class="px-3 py-1 rounded-lg bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold">
                                Padam
                            </button>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-span-full p-12 text-center text-zinc-400 bg-white dark:bg-zinc-800 rounded-2xl border border-zinc-200 dark:border-zinc-700">
                    Tiada fasiliti dijumpai. Sila tambah fasiliti baru.
                </div>
            @endforelse
        </div>
    @endif

    <!-- Bookings List Tab -->
    @if($activeTab === 'bookings')
        <div class="bg-white dark:bg-zinc-800 rounded-2xl border border-zinc-200/80 dark:border-zinc-700/80 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-zinc-50 dark:bg-zinc-900/50 text-zinc-500 dark:text-zinc-400 uppercase text-[11px] font-semibold tracking-wider">
                        <tr>
                            <th class="px-6 py-3.5">Fasiliti</th>
                            <th class="px-6 py-3.5">Pemohon</th>
                            <th class="px-6 py-3.5">Tarikh & Masa</th>
                            <th class="px-6 py-3.5">Tujuan & Kehadiran</th>
                            <th class="px-6 py-3.5">Status</th>
                            <th class="px-6 py-3.5 text-right">Tindakan Pentadbir</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-700/50">
                        @forelse($bookings as $booking)
                            <tr class="hover:bg-zinc-50/50 dark:hover:bg-zinc-700/20 transition-colors">
                                <td class="px-6 py-4 font-bold text-zinc-900 dark:text-white">
                                    {{ $booking->facility->name ?? 'Fasiliti' }}
                                    <span class="block text-xs font-normal text-zinc-500">📍 {{ $booking->facility->location ?? '-' }}</span>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="font-bold text-zinc-900 dark:text-white">{{ $booking->user->name ?? 'Staff' }}</div>
                                    <div class="text-xs text-zinc-500">{{ $booking->user->department ?? '-' }}</div>
                                </td>
                                <td class="px-6 py-4 text-zinc-600 dark:text-zinc-300 text-xs">
                                    📅 {{ $booking->booking_date->format('d/m/Y') }}
                                    <span class="block font-mono text-emerald-700 dark:text-emerald-400 font-bold">⏰ {{ $booking->start_time }} - {{ $booking->end_time }}</span>
                                </td>
                                <td class="px-6 py-4 text-zinc-600 dark:text-zinc-300 max-w-xs truncate" title="{{ $booking->purpose }}">
                                    {{ $booking->purpose }}
                                    <span class="block text-xs text-zinc-400">👥 {{ $booking->attendees_count }} Peserta</span>
                                </td>
                                <td class="px-6 py-4">
                                    @if($booking->status === 'pending')
                                        <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300">⏳ Menunggu</span>
                                    @elseif($booking->status === 'approved')
                                        <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300">✅ Disahkan</span>
                                    @elseif($booking->status === 'cancelled')
                                        <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-zinc-100 text-zinc-700 dark:bg-zinc-700 dark:text-zinc-300">🚫 Dibatalkan</span>
                                    @else
                                        <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300">❌ Ditolak</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-right space-x-2">
                                    @if($booking->status === 'pending')
                                        <button wire:click="openBookingActionModal({{ $booking->id }}, 'approve')" class="px-3 py-1 rounded-lg bg-emerald-700 hover:bg-emerald-600 text-white text-xs font-bold">
                                            Luluskan
                                        </button>
                                        <button wire:click="openBookingActionModal({{ $booking->id }}, 'reject')" class="px-3 py-1 rounded-lg bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold">
                                            Tolak
                                        </button>
                                    @else
                                        <span class="text-xs text-zinc-400">Telah Diproses</span>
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
    @endif

    <!-- Add/Edit Facility Modal -->
    @if($showFacilityModal)
        <div class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white dark:bg-zinc-800 rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-zinc-200 dark:border-zinc-700 space-y-5">
                <div class="flex justify-between items-center border-b border-zinc-100 dark:border-zinc-700 pb-3">
                    <h3 class="text-lg font-bold text-zinc-900 dark:text-white flex items-center gap-2">
                        <span>🏢</span> {{ $editing_facility_id ? 'Kemaskini Fasiliti' : 'Tambah Fasiliti Baru' }}
                    </h3>
                    <button wire:click="$set('showFacilityModal', false)" class="text-zinc-400 hover:text-zinc-600 font-bold">✕</button>
                </div>

                <form wire:submit.prevent="saveFacility" class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Nama Fasiliti</label>
                        <input type="text" wire:model="name" placeholder="cth. Bilik Mesyuarat Seri Gemilang" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                        @error('name') <span class="text-xs text-rose-500 font-semibold mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Kategori</label>
                            <select wire:model="category" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                                <option value="Bilik Mesyuarat">Bilik Mesyuarat</option>
                                <option value="Dewan">Dewan Utama</option>
                                <option value="Bilik Latihan">Bilik Latihan</option>
                                <option value="Auditorium">Auditorium</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Kapasiti (Orang)</label>
                            <input type="number" wire:model="capacity" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Lokasi / Tingkat / Blok</label>
                        <input type="text" wire:model="location" placeholder="cth. Aras 4, Blok Utama" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                        @error('location') <span class="text-xs text-rose-500 font-semibold mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Peralatan / Kemudahan Disediakan</label>
                        <input type="text" wire:model="equipment" placeholder="cth. Projektor 4K, Smartboard, PA System" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Penerangan Khas</label>
                        <textarea wire:model="description" rows="2" placeholder="Maklumat lanjut fasiliti..." class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500"></textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Status Ketersediaan</label>
                        <select wire:model="status" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                            <option value="available">Boleh Digunakan (Available)</option>
                            <option value="maintenance">Dalam Penyelenggaraan (Maintenance)</option>
                        </select>
                    </div>

                    <div class="flex justify-end gap-3 pt-3 border-t border-zinc-100 dark:border-zinc-700">
                        <button type="button" wire:click="$set('showFacilityModal', false)" class="px-4 py-2 rounded-xl text-xs font-bold text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-700">
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold bg-emerald-700 hover:bg-emerald-600 text-white shadow">
                            Simpan Fasiliti
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Booking Approval Modal -->
    @if($showBookingModal && $selectedBooking)
        <div class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white dark:bg-zinc-800 rounded-2xl max-w-md w-full p-6 shadow-2xl border border-zinc-200 dark:border-zinc-700 space-y-5">
                <div class="flex justify-between items-center border-b border-zinc-100 dark:border-zinc-700 pb-3">
                    <h3 class="text-lg font-bold text-zinc-900 dark:text-white">
                        {{ $actionType === 'approve' ? 'Kelulusan Tempahan Fasiliti' : 'Penolakan Tempahan' }}
                    </h3>
                    <button wire:click="$set('showBookingModal', false)" class="text-zinc-400 hover:text-zinc-600 font-bold">✕</button>
                </div>

                @if($errorMessage)
                    <div class="p-3 rounded-xl bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200 text-xs font-semibold">
                        ⚠️ {{ $errorMessage }}
                    </div>
                @endif

                <div class="p-3 bg-zinc-50 dark:bg-zinc-900 rounded-xl text-xs space-y-1">
                    <div class="font-bold text-zinc-900 dark:text-white">Fasiliti: {{ $selectedBooking->facility->name ?? '-' }}</div>
                    <div class="text-zinc-600 dark:text-zinc-400">Pemohon: {{ $selectedBooking->user->name ?? 'Staff' }}</div>
                    <div class="text-zinc-600 dark:text-zinc-400">Tarikh: {{ $selectedBooking->booking_date->format('d/m/Y') }} ({{ $selectedBooking->start_time }} - {{ $selectedBooking->end_time }})</div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Catatan Pentadbir (Opsional)</label>
                    <textarea wire:model="admin_remarks" rows="3" placeholder="Sila masukkan catatan kelulusan atau sebab penolakan..." class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500"></textarea>
                </div>

                <div class="flex justify-end gap-3 pt-3 border-t border-zinc-100 dark:border-zinc-700">
                    <button type="button" wire:click="$set('showBookingModal', false)" class="px-4 py-2 rounded-xl text-xs font-bold text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-700">
                        Batal
                    </button>
                    <button type="button" wire:click="processBookingAction" class="px-5 py-2 rounded-xl text-xs font-bold text-white shadow {{ $actionType === 'approve' ? 'bg-emerald-700 hover:bg-emerald-600' : 'bg-rose-600 hover:bg-rose-500' }}">
                        {{ $actionType === 'approve' ? 'Luluskan Tempahan' : 'Tolak Tempahan' }}
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
