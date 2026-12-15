<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\WithFileUploads;
use App\Models\MedicalCertificate;
use Carbon\Carbon;

new #[Layout('components.layouts.staff-dashboard')] class extends Component {
    use WithFileUploads;

    public $mc_date;
    public $end_date;
    public $clinic_name = '';
    public $notes = '';
    public $document;

    public $showSubmitModal = false;
    public $successMessage = '';

    protected $rules = [
        'mc_date' => 'required|date',
        'end_date' => 'required|date|after_or_equal:mc_date',
        'clinic_name' => 'required|string|min:3',
        'notes' => 'nullable|string',
        'document' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
    ];

    public function mount()
    {
        $this->mc_date = now()->format('Y-m-d');
        $this->end_date = now()->format('Y-m-d');
    }

    public function submitMc()
    {
        $this->validate();

        $user = auth()->user();

        $start = Carbon::parse($this->mc_date);
        $end = Carbon::parse($this->end_date);
        $days = $start->diffInDays($end) + 1;

        $docPath = $this->document->store('mc-documents', 'public');

        MedicalCertificate::create([
            'user_id' => $user->id,
            'mc_date' => $this->mc_date,
            'end_date' => $this->end_date,
            'total_days' => $days,
            'clinic_name' => $this->clinic_name,
            'notes' => $this->notes,
            'document_path' => $docPath,
            'status' => 'pending',
        ]);

        $this->reset(['clinic_name', 'notes', 'document']);
        $this->mc_date = now()->format('Y-m-d');
        $this->end_date = now()->format('Y-m-d');
        $this->showSubmitModal = false;
        $this->successMessage = 'Rekod Sijil Sakit (MC) berjaya dihantar untuk disahkan oleh Pentadbir HR.';
    }

    public function with(): array
    {
        $user = auth()->user();

        return [
            'mcs' => MedicalCertificate::where('user_id', $user->id)->latest()->get(),
            'totalMcDays' => MedicalCertificate::where('user_id', $user->id)->where('status', 'approved')->sum('total_days'),
        ];
    }
}; ?>

<div class="p-6 space-y-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-zinc-900 dark:text-white flex items-center gap-2">
                <span>🏥</span> Rekod Sijil Sakit (MC)
            </h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-0.5">
                Hantar dan simpan rekod perubatan digital / MC rasmi klinik & hospital untuk rekod ketidakhadiran pejabat.
            </p>
        </div>
        <button wire:click="$set('showSubmitModal', true)" class="px-5 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-600 text-white font-bold text-sm shadow-md transition-all flex items-center gap-2">
            ➕ Hantar Sijil Sakit (MC)
        </button>
    </div>

    @if($successMessage)
        <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-sm font-medium flex justify-between items-center">
            <span>✅ {{ $successMessage }}</span>
            <button wire:click="$set('successMessage', '')" class="text-emerald-600 hover:text-emerald-800 font-bold text-xs">✕ Tutup</button>
        </div>
    @endif

    <!-- Summary Card -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <div class="bg-white dark:bg-zinc-800 p-6 rounded-2xl border border-zinc-200/80 dark:border-zinc-700/80 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-teal-100 dark:bg-teal-950/60 text-teal-600 dark:text-teal-400 flex items-center justify-center text-2xl font-bold">
                🏥
            </div>
            <div>
                <span class="text-xs font-medium text-zinc-500 dark:text-zinc-400 uppercase tracking-wider">Jumlah Hari MC Terkumpul</span>
                <div class="text-2xl font-black text-zinc-900 dark:text-white mt-0.5">
                    {{ $totalMcDays }} <span class="text-xs font-normal text-zinc-500">Hari (Diluluskan)</span>
                </div>
            </div>
        </div>

        <div class="bg-white dark:bg-zinc-800 p-6 rounded-2xl border border-zinc-200/80 dark:border-zinc-700/80 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-emerald-100 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center text-2xl font-bold">
                📄
            </div>
            <div>
                <span class="text-xs font-medium text-zinc-500 dark:text-zinc-400 uppercase tracking-wider">Status Dokumen MC</span>
                <div class="text-base font-bold text-emerald-700 dark:text-emerald-400 mt-0.5">
                    Digital & Berdokumen Rasmi
                </div>
            </div>
        </div>
    </div>

    <!-- MC History Table -->
    <div class="bg-white dark:bg-zinc-800 rounded-2xl border border-zinc-200/80 dark:border-zinc-700/80 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-zinc-100 dark:border-zinc-700/60">
            <h3 class="font-bold text-base text-zinc-900 dark:text-white flex items-center gap-2">
                <span>📑</span> Sejarah Penyerahan Sijil Sakit
            </h3>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-zinc-50 dark:bg-zinc-900/50 text-zinc-500 dark:text-zinc-400 uppercase text-[11px] font-semibold tracking-wider">
                    <tr>
                        <th class="px-6 py-3.5">Nama Klinik / Hospital</th>
                        <th class="px-6 py-3.5">Tarikh MC</th>
                        <th class="px-6 py-3.5">Jumlah Hari</th>
                        <th class="px-6 py-3.5">Catatan/Diagnosis</th>
                        <th class="px-6 py-3.5">Salinan Dokumen</th>
                        <th class="px-6 py-3.5">Status Pengesahan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100 dark:divide-zinc-700/50">
                    @forelse($mcs as $mc)
                        <tr class="hover:bg-zinc-50/50 dark:hover:bg-zinc-700/20 transition-colors">
                            <td class="px-6 py-4 font-bold text-zinc-900 dark:text-white">
                                {{ $mc->clinic_name }}
                            </td>
                            <td class="px-6 py-4 text-zinc-600 dark:text-zinc-300">
                                {{ $mc->mc_date->format('d/m/Y') }} - {{ $mc->end_date->format('d/m/Y') }}
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-2.5 py-1 rounded-md text-xs font-semibold bg-zinc-100 dark:bg-zinc-700 text-zinc-700 dark:text-zinc-300">
                                    {{ $mc->total_days }} Hari
                                </span>
                            </td>
                            <td class="px-6 py-4 text-zinc-600 dark:text-zinc-300 max-w-xs truncate" title="{{ $mc->notes }}">
                                {{ $mc->notes ?? 'Tiada catatan' }}
                            </td>
                            <td class="px-6 py-4">
                                @if($mc->document_path)
                                    <a href="{{ Storage::url($mc->document_path) }}" target="_blank" class="text-xs font-bold text-emerald-600 hover:underline flex items-center gap-1">
                                        📄 Lihat Dokumen MC
                                    </a>
                                @else
                                    <span class="text-xs text-zinc-400">Tiada</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                @if($mc->status === 'pending')
                                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300">⏳ Menunggu Pengesahan</span>
                                @elseif($mc->status === 'approved')
                                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300">✅ Disahkan</span>
                                @else
                                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300">❌ Ditolak</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-zinc-400 text-sm">
                                Tiada rekod MC dijumpai.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Submit MC Modal -->
    @if($showSubmitModal)
        <div class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white dark:bg-zinc-800 rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-zinc-200 dark:border-zinc-700 space-y-5">
                <div class="flex justify-between items-center border-b border-zinc-100 dark:border-zinc-700 pb-3">
                    <h3 class="text-lg font-bold text-zinc-900 dark:text-white flex items-center gap-2">
                        <span>🏥</span> Hantar Sijil Sakit (MC) Digital
                    </h3>
                    <button wire:click="$set('showSubmitModal', false)" class="text-zinc-400 hover:text-zinc-600 font-bold">✕</button>
                </div>

                <form wire:submit.prevent="submitMc" class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Nama Klinik / Hospital / Pusat Perubatan</label>
                        <input type="text" wire:model="clinic_name" placeholder="cth. Klinik Kesihatan Putrajaya Presint 9" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                        @error('clinic_name') <span class="text-xs text-rose-500 font-semibold mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Tarikh Mula MC</label>
                            <input type="date" wire:model="mc_date" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                            @error('mc_date') <span class="text-xs text-rose-500 font-semibold mt-1">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Tarikh Tamat MC</label>
                            <input type="date" wire:model="end_date" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                            @error('end_date') <span class="text-xs text-rose-500 font-semibold mt-1">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Catatan / Gejala (Opsional)</label>
                        <textarea wire:model="notes" rows="2" placeholder="Sila berikan maklumat tambahan jika ada..." class="w-full rounded-xl border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500"></textarea>
                        @error('notes') <span class="text-xs text-rose-500 font-semibold mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Muat Naik Gambar / PDF MC (Diwajibkan)</label>
                        <input type="file" wire:model="document" class="w-full text-xs text-zinc-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100">
                        @error('document') <span class="text-xs text-rose-500 font-semibold mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div class="flex justify-end gap-3 pt-3 border-t border-zinc-100 dark:border-zinc-700">
                        <button type="button" wire:click="$set('showSubmitModal', false)" class="px-4 py-2 rounded-xl text-xs font-bold text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-700">
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold bg-emerald-700 hover:bg-emerald-600 text-white shadow">
                            Hantar MC
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
