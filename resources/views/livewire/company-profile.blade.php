<?php

use App\Models\User;
use App\Models\Unit;
use App\Models\Gallery;
use App\Models\CompanySetting;
use Livewire\Volt\Component;
use Livewire\WithFileUploads;

new class extends Component {
    use WithFileUploads;

    // Company Settings Edit State
    public bool $showEditInfoModal = false;
    public string $motto = '';
    public string $vision = '';
    public string $mission = '';

    // Gallery Modal State
    public bool $showGalleryModal = false;
    public ?int $editingGalleryId = null;
    public string $galleryTitle = '';
    public string $galleryCategory = 'Aktiviti';
    public string $galleryImageUrl = '';
    public mixed $galleryPhoto = null;
    public string $galleryDescription = '';

    public function mount(): void
    {
        $this->motto = CompanySetting::get('motto', 'Perkhidmatan Telus, Integriti Pemangkin Kemajuan');
        $this->vision = CompanySetting::get('vision', 'Menjadi peneraju perkhidmatan pentadbiran berintegriti, dinamik dan digital menjelang tahun 2030.');
        $this->mission = CompanySetting::get('mission', 'Memperkasa kecekapan penyampaian perkhidmatan menerusi tadbir urus terbaik, inovasi berterusan dan kebajikan kakitangan.');
    }

    public function openEditInfoModal(): void
    {
        if (! auth()->user()->isAdmin()) {
            return;
        }

        $this->motto = CompanySetting::get('motto', 'Perkhidmatan Telus, Integriti Pemangkin Kemajuan');
        $this->vision = CompanySetting::get('vision', 'Menjadi peneraju perkhidmatan pentadbiran berintegriti, dinamik dan digital menjelang tahun 2030.');
        $this->mission = CompanySetting::get('mission', 'Memperkasa kecekapan penyampaian perkhidmatan menerusi tadbir urus terbaik, inovasi berterusan dan kebajikan kakitangan.');
        $this->showEditInfoModal = true;
    }

    public function saveCompanySettings(): void
    {
        if (! auth()->user()->isAdmin()) {
            return;
        }

        $this->validate([
            'motto' => 'required|string|max:255',
            'vision' => 'required|string|max:1000',
            'mission' => 'required|string|max:1000',
        ]);

        CompanySetting::set('motto', $this->motto);
        CompanySetting::set('vision', $this->vision);
        CompanySetting::set('mission', $this->mission);

        $this->showEditInfoModal = false;
        session()->flash('message', 'Maklumat organisasi berjaya dikemaskini!');
    }

    public function openAddGalleryModal(): void
    {
        if (! auth()->user()->isAdmin()) {
            return;
        }

        $this->reset(['editingGalleryId', 'galleryTitle', 'galleryCategory', 'galleryImageUrl', 'galleryPhoto', 'galleryDescription']);
        $this->galleryCategory = 'Aktiviti';
        $this->showGalleryModal = true;
    }

    public function editGallery(int $id): void
    {
        if (! auth()->user()->isAdmin()) {
            return;
        }

        $gallery = Gallery::findOrFail($id);
        $this->editingGalleryId = $gallery->id;
        $this->galleryTitle = $gallery->title;
        $this->galleryCategory = $gallery->category;
        $this->galleryImageUrl = $gallery->image_path;
        $this->galleryDescription = $gallery->description ?? '';
        $this->galleryPhoto = null;
        $this->showGalleryModal = true;
    }

    public function saveGallery(): void
    {
        if (! auth()->user()->isAdmin()) {
            return;
        }

        $this->validate([
            'galleryTitle' => 'required|string|max:255',
            'galleryCategory' => 'required|string|max:100',
            'galleryDescription' => 'nullable|string|max:1000',
            'galleryImageUrl' => 'nullable|string',
            'galleryPhoto' => 'nullable|image|max:5120',
        ]);

        $imagePath = $this->galleryImageUrl;

        if ($this->galleryPhoto) {
            $storedPath = $this->galleryPhoto->store('galleries', 'public');
            $imagePath = '/storage/' . $storedPath;
        }

        if (empty($imagePath)) {
            $imagePath = '/images/building.jpg';
        }

        if ($this->editingGalleryId) {
            $gallery = Gallery::findOrFail($this->editingGalleryId);
            $gallery->update([
                'title' => $this->galleryTitle,
                'category' => $this->galleryCategory,
                'image_path' => $imagePath,
                'description' => $this->galleryDescription,
            ]);
            session()->flash('message', 'Gambar galeri berjaya dikemaskini!');
        } else {
            Gallery::create([
                'title' => $this->galleryTitle,
                'category' => $this->galleryCategory,
                'image_path' => $imagePath,
                'description' => $this->galleryDescription,
            ]);
            session()->flash('message', 'Gambar galeri baharu berjaya ditambah!');
        }

        $this->showGalleryModal = false;
        $this->reset(['editingGalleryId', 'galleryTitle', 'galleryCategory', 'galleryImageUrl', 'galleryPhoto', 'galleryDescription']);
    }

    public function deleteGallery(int $id): void
    {
        if (! auth()->user()->isAdmin()) {
            return;
        }

        Gallery::findOrFail($id)->delete();
        session()->flash('message', 'Gambar galeri telah dipadam.');
    }

    public function with(): array
    {
        return [
            'totalStaff' => User::count(),
            'adminCount' => User::where('role', 'admin')->count(),
            'units' => Unit::with(['headOfUnit', 'staff'])->get(),
            'unitsCount' => Unit::count(),
            'galleries' => Gallery::latest()->get(),
        ];
    }
}; ?>

<div class="p-6 space-y-10 max-w-7xl mx-auto">
    <!-- Session Flash Message -->
    @if (session()->has('message'))
        <div class="p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-800 dark:text-emerald-300 text-sm font-bold flex items-center justify-between shadow-sm">
            <span class="flex items-center gap-2">✅ {{ session('message') }}</span>
            <button type="button" wire:click="$set('showEditInfoModal', false)" class="text-xs text-emerald-600 dark:text-emerald-400 hover:underline">Tutup</button>
        </div>
    @endif

    <!-- Hero Banner & Moto -->
    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-emerald-950 via-teal-900 to-slate-900 text-white p-8 md:p-12 shadow-2xl border border-emerald-800/40">
        <div class="absolute -right-10 -bottom-10 opacity-10 text-9xl select-none">🏛️</div>
        <div class="relative z-10 space-y-4 max-w-3xl">
            <div class="flex items-center justify-between gap-4 flex-wrap">
                <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-emerald-800/60 border border-emerald-500/30 text-xs font-bold text-emerald-200">
                    <span>🏛️ Portal Pentadbiran Rasmi Organisasi</span>
                </div>

                @if(auth()->user()->isAdmin())
                    <button wire:click="openEditInfoModal" class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-black text-xs shadow-lg transition flex items-center gap-1.5">
                        <span>⚙️ Edit Maklumat Organisasi</span>
                    </button>
                @endif
            </div>

            <h1 class="text-3xl md:text-5xl font-black tracking-tight leading-tight">
                Pejabat Pentadbiran & Perkhidmatan Awam
            </h1>
            <p class="text-emerald-100 text-base md:text-lg font-light leading-relaxed">
                Menerajui kecemerlangan tadbir urus digital, perkhidmatan berintegriti, dan pengurusan kakitangan berimpak tinggi.
            </p>
            <div class="pt-3 flex flex-wrap gap-4">
                <div class="px-5 py-3 rounded-2xl bg-white/10 backdrop-blur-md border border-white/20">
                    <span class="text-[11px] uppercase tracking-wider font-extrabold text-emerald-300 block">Moto Organisasi</span>
                    <span class="font-extrabold text-base text-white">"{{ $motto }}"</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Visi & Misi Section -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <!-- Visi -->
        <div class="p-8 rounded-3xl bg-gradient-to-br from-emerald-900/10 via-white to-emerald-50/50 dark:from-zinc-800 dark:to-zinc-900 border border-emerald-200/80 dark:border-emerald-800/60 shadow-sm space-y-3 relative overflow-hidden">
            <div class="w-12 h-12 rounded-2xl bg-emerald-600 text-white flex items-center justify-center text-2xl font-bold shadow-md">
                👁️
            </div>
            <h3 class="text-xl font-black text-zinc-900 dark:text-white">Visi Organisasi</h3>
            <p class="text-sm text-zinc-600 dark:text-zinc-300 leading-relaxed font-medium">
                {{ $vision }}
            </p>
        </div>

        <!-- Misi -->
        <div class="p-8 rounded-3xl bg-gradient-to-br from-teal-900/10 via-white to-teal-50/50 dark:from-zinc-800 dark:to-zinc-900 border border-teal-200/80 dark:border-teal-800/60 shadow-sm space-y-3 relative overflow-hidden">
            <div class="w-12 h-12 rounded-2xl bg-teal-600 text-white flex items-center justify-center text-2xl font-bold shadow-md">
                🎯
            </div>
            <h3 class="text-xl font-black text-zinc-900 dark:text-white">Misi Organisasi</h3>
            <p class="text-sm text-zinc-600 dark:text-zinc-300 leading-relaxed font-medium">
                {{ $mission }}
            </p>
        </div>
    </div>

    <!-- Live Counter Statistics (Jumlah Kakitangan) -->
    <div class="space-y-4">
        <h2 class="text-xl font-extrabold text-zinc-900 dark:text-white flex items-center gap-2">
            <span>📊</span> Statistik & Jumlah Kakitangan Semasa
        </h2>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-5">
            <div class="p-6 rounded-2xl bg-white dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 shadow-sm">
                <span class="text-xs font-extrabold uppercase text-zinc-500">Jumlah Kakitangan</span>
                <p class="text-4xl font-black text-emerald-600 dark:text-emerald-400 mt-2">{{ $totalStaff }}</p>
                <span class="text-[11px] text-zinc-400 font-semibold block mt-1">Orang Berdaftar</span>
            </div>

            <div class="p-6 rounded-2xl bg-white dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 shadow-sm">
                <span class="text-xs font-extrabold uppercase text-zinc-500">Jumlah Unit / Jabatan</span>
                <p class="text-4xl font-black text-teal-600 dark:text-teal-400 mt-2">{{ $unitsCount }}</p>
                <span class="text-[11px] text-zinc-400 font-semibold block mt-1">Bahagian Operasi</span>
            </div>

            <div class="p-6 rounded-2xl bg-white dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 shadow-sm">
                <span class="text-xs font-extrabold uppercase text-zinc-500">Pegawai Pentadbir</span>
                <p class="text-4xl font-black text-purple-600 dark:text-purple-400 mt-2">{{ $adminCount }}</p>
                <span class="text-[11px] text-zinc-400 font-semibold block mt-1">Admin / HR</span>
            </div>

            <div class="p-6 rounded-2xl bg-white dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 shadow-sm">
                <span class="text-xs font-extrabold uppercase text-zinc-500">Ketua Unit Dilantik</span>
                <p class="text-4xl font-black text-amber-600 dark:text-amber-400 mt-2">
                    {{ $units->filter(fn($u) => !is_null($u->head_of_unit_id))->count() }}
                </p>
                <span class="text-[11px] text-zinc-400 font-semibold block mt-1">Pengurus Unit</span>
            </div>
        </div>
    </div>

    <!-- Carta Organisasi (Organizational Hierarchy Chart) -->
    <div class="p-8 rounded-3xl bg-white dark:bg-zinc-800 border border-zinc-200/80 dark:border-zinc-700/80 shadow-sm space-y-8">
        <div>
            <h2 class="text-2xl font-black text-zinc-900 dark:text-white flex items-center gap-2">
                <span>🌲</span> Carta Organisasi & Kepimpinan Utama
            </h2>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">
                Struktur hirarki pengurusan rasmi pejabat dan ketua-ketua unit.
            </p>
        </div>

        <!-- Tree Visual Hierarchy -->
        <div class="flex flex-col items-center space-y-8">
            <!-- Tier 1: Pengarah / Pentadbir Utama -->
            <div class="flex flex-col items-center">
                <div class="p-5 rounded-2xl bg-gradient-to-r from-emerald-800 to-teal-800 text-white shadow-lg text-center min-w-[260px] border border-emerald-600">
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-emerald-500 text-white">Kepimpinan Utama</span>
                    <h4 class="font-black text-lg mt-2">Pengarah Utama Pentadbiran</h4>
                    <p class="text-xs text-emerald-200 mt-0.5">Pejabat Setiausaha Kerajaan / Syarikat</p>
                </div>
                <div class="w-0.5 h-8 bg-emerald-600"></div>
            </div>

            <!-- Tier 2: Ketua-Ketua Unit Grid -->
            <div class="w-full">
                <div class="text-center mb-4">
                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">
                        Ketua-Ketua Unit / Jabatan
                    </span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    @forelse($units as $u)
                        <div class="p-5 rounded-2xl bg-zinc-50 dark:bg-zinc-900/60 border border-zinc-200 dark:border-zinc-700 space-y-3">
                            <div class="flex justify-between items-center">
                                <span class="px-2.5 py-1 rounded-md text-xs font-mono font-bold bg-emerald-100 dark:bg-emerald-950 text-emerald-800 dark:text-emerald-300">
                                    {{ $u->code }}
                                </span>
                                <span class="text-xs text-zinc-400 font-semibold">👥 {{ $u->staff->count() }} Staff</span>
                            </div>
                            <h4 class="font-bold text-base text-zinc-900 dark:text-white">{{ $u->name }}</h4>

                            <div class="pt-2 border-t border-zinc-200 dark:border-zinc-700">
                                <span class="text-[10px] font-extrabold uppercase text-zinc-400 block">Ketua Unit:</span>
                                @if($u->headOfUnit)
                                    <div class="flex items-center gap-2 mt-1">
                                        <div class="w-7 h-7 rounded-lg bg-emerald-700 text-white font-bold text-xs flex items-center justify-center">
                                            {{ $u->headOfUnit->initials() }}
                                        </div>
                                        <div>
                                            <p class="font-bold text-xs text-zinc-900 dark:text-white">{{ $u->headOfUnit->name }}</p>
                                            <p class="text-[10px] text-zinc-500">{{ $u->headOfUnit->designation ?? 'Ketua Unit' }}</p>
                                        </div>
                                    </div>
                                @else
                                    <span class="text-xs text-amber-600 font-semibold block mt-1">⚠️ Pemangku / Admin</span>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="col-span-full p-8 text-center text-zinc-400 text-sm">
                            Tiada unit didaftarkan.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <!-- Galeri Pejabat & Aktiviti Organisasi -->
    <div class="space-y-6">
        <div class="flex items-center justify-between flex-wrap gap-4">
            <div>
                <h2 class="text-2xl font-black text-zinc-900 dark:text-white flex items-center gap-2">
                    <span>🖼️</span> Galeri Pejabat & Aktiviti Pejabat
                </h2>
                <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">
                    Foto kemudahan fasiliti, majlis rasmi, dan program latihan warga kerja.
                </p>
            </div>

            @if(auth()->user()->isAdmin())
                <button wire:click="openAddGalleryModal" class="px-5 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-600 text-white font-bold text-xs shadow-lg transition flex items-center gap-2">
                    <span>➕ Tambah Gambar Galeri</span>
                </button>
            @endif
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            @forelse($galleries as $item)
                <div class="group bg-white dark:bg-zinc-800 rounded-3xl overflow-hidden border border-zinc-200 dark:border-zinc-700 shadow-sm hover:shadow-xl transition-all relative flex flex-col justify-between">
                    <div>
                        <div class="relative overflow-hidden aspect-video">
                            <img src="{{ $item->image_path }}" alt="{{ $item->title }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" onError="this.src='/images/building.jpg';">
                            <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/20 to-transparent"></div>
                            <span class="absolute bottom-3 left-3 px-3 py-1 rounded-full text-[10px] font-bold bg-emerald-600 text-white">{{ $item->category }}</span>
                        </div>
                        <div class="p-5 space-y-1">
                            <h4 class="font-bold text-base text-zinc-900 dark:text-white">{{ $item->title }}</h4>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400 leading-relaxed">
                                {{ $item->description }}
                            </p>
                        </div>
                    </div>

                    @if(auth()->user()->isAdmin())
                        <div class="p-4 bg-zinc-50 dark:bg-zinc-900/40 border-t border-zinc-100 dark:border-zinc-700/60 flex items-center justify-end gap-2">
                            <button wire:click="editGallery({{ $item->id }})" class="px-3 py-1.5 rounded-lg bg-amber-500/10 hover:bg-amber-500/20 text-amber-700 dark:text-amber-400 text-xs font-bold transition flex items-center gap-1">
                                ✏️ Edit
                            </button>
                            <button wire:click="deleteGallery({{ $item->id }})" wire:confirm="Adakah anda pasti untuk memadam gambar ini dari galeri?" class="px-3 py-1.5 rounded-lg bg-rose-500/10 hover:bg-rose-500/20 text-rose-700 dark:text-rose-400 text-xs font-bold transition flex items-center gap-1">
                                🗑️ Padam
                            </button>
                        </div>
                    @endif
                </div>
            @empty
                <div class="col-span-full p-12 text-center bg-white dark:bg-zinc-800 rounded-3xl border border-dashed border-zinc-300 dark:border-zinc-700">
                    <p class="text-zinc-400 text-sm font-semibold">Tiada gambar dalam galeri lagi.</p>
                </div>
            @endforelse
        </div>
    </div>

    <!-- MODAL 1: Edit Maklumat Organisasi (Moto, Visi, Misi) -->
    @if($showEditInfoModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
            <div class="bg-white dark:bg-zinc-900 rounded-3xl max-w-xl w-full p-6 shadow-2xl border border-zinc-200 dark:border-zinc-800 space-y-6">
                <div class="flex items-center justify-between border-b pb-4 border-zinc-200 dark:border-zinc-800">
                    <h3 class="text-lg font-black text-zinc-900 dark:text-white flex items-center gap-2">
                        <span>⚙️</span> Kemaskini Maklumat Organisasi
                    </h3>
                    <button wire:click="$set('showEditInfoModal', false)" class="text-zinc-400 hover:text-zinc-600 text-lg">✕</button>
                </div>

                <form wire:submit="saveCompanySettings" class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Moto Organisasi</label>
                        <input type="text" wire:model="motto" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-800 px-4 py-2.5 text-sm text-zinc-900 dark:text-white focus:ring-2 focus:ring-emerald-500">
                        @error('motto') <span class="text-xs text-rose-500 font-bold block mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Visi Organisasi</label>
                        <textarea wire:model="vision" rows="3" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-800 px-4 py-2.5 text-sm text-zinc-900 dark:text-white focus:ring-2 focus:ring-emerald-500"></textarea>
                        @error('vision') <span class="text-xs text-rose-500 font-bold block mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Misi Organisasi</label>
                        <textarea wire:model="mission" rows="3" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-800 px-4 py-2.5 text-sm text-zinc-900 dark:text-white focus:ring-2 focus:ring-emerald-500"></textarea>
                        @error('mission') <span class="text-xs text-rose-500 font-bold block mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div class="flex justify-end gap-3 pt-3 border-t border-zinc-200 dark:border-zinc-800">
                        <button type="button" wire:click="$set('showEditInfoModal', false)" class="px-4 py-2 rounded-xl bg-zinc-200 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-300 text-xs font-bold">
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-600 text-white text-xs font-bold shadow-md">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- MODAL 2: Tambah / Edit Gambar Galeri -->
    @if($showGalleryModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
            <div class="bg-white dark:bg-zinc-900 rounded-3xl max-w-xl w-full p-6 shadow-2xl border border-zinc-200 dark:border-zinc-800 space-y-6">
                <div class="flex items-center justify-between border-b pb-4 border-zinc-200 dark:border-zinc-800">
                    <h3 class="text-lg font-black text-zinc-900 dark:text-white flex items-center gap-2">
                        <span>🖼️</span> {{ $editingGalleryId ? 'Kemaskini Gambar Galeri' : 'Tambah Gambar Galeri Baharu' }}
                    </h3>
                    <button wire:click="$set('showGalleryModal', false)" class="text-zinc-400 hover:text-zinc-600 text-lg">✕</button>
                </div>

                <form wire:submit="saveGallery" class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Tajuk Gambar / Aktiviti</label>
                        <input type="text" wire:model="galleryTitle" placeholder="Contoh: Majlis Sambutan Hari Inovasi Pejabat" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-800 px-4 py-2.5 text-sm text-zinc-900 dark:text-white focus:ring-2 focus:ring-emerald-500" required>
                        @error('galleryTitle') <span class="text-xs text-rose-500 font-bold block mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Kategori</label>
                            <select wire:model="galleryCategory" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-800 px-4 py-2.5 text-sm text-zinc-900 dark:text-white focus:ring-2 focus:ring-emerald-500">
                                <option value="Infrastruktur">Infrastruktur & Bangunan</option>
                                <option value="Fasiliti">Fasiliti & Bilik Mesyuarat</option>
                                <option value="Aktiviti">Aktiviti & Program Staff</option>
                                <option value="Kecemerlangan">Anugerah & Kecemerlangan</option>
                                <option value="Umum">Lain-Lain</option>
                            </select>
                            @error('galleryCategory') <span class="text-xs text-rose-500 font-bold block mt-1">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Pautan URL Gambar (Jika Ada)</label>
                            <input type="text" wire:model="galleryImageUrl" placeholder="/images/building.jpg atau URL" class="w-full rounded-xl border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-800 px-4 py-2.5 text-sm text-zinc-900 dark:text-white focus:ring-2 focus:ring-emerald-500">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Atau Muat Naik Gambar Fail</label>
                        <input type="file" wire:model="galleryPhoto" accept="image/*" class="w-full text-xs text-zinc-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-emerald-100 file:text-emerald-800 dark:file:bg-emerald-950 dark:file:text-emerald-300">
                        @error('galleryPhoto') <span class="text-xs text-rose-500 font-bold block mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300 mb-1">Penerangan Ringkas</label>
                        <textarea wire:model="galleryDescription" rows="3" placeholder="Penerangan ringkas mengenai aktiviti atau gambar..." class="w-full rounded-xl border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-800 px-4 py-2.5 text-sm text-zinc-900 dark:text-white focus:ring-2 focus:ring-emerald-500"></textarea>
                        @error('galleryDescription') <span class="text-xs text-rose-500 font-bold block mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div class="flex justify-end gap-3 pt-3 border-t border-zinc-200 dark:border-zinc-800">
                        <button type="button" wire:click="$set('showGalleryModal', false)" class="px-4 py-2 rounded-xl bg-zinc-200 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-300 text-xs font-bold">
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-600 text-white text-xs font-bold shadow-md">
                            {{ $editingGalleryId ? 'Simpan Kemaskini' : 'Tambah Gambar' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
