<div {{ $attributes->merge(['class' => 'inline-flex items-center gap-3']) }}>
    <!-- Official MDBB Crest Emblem (Transparent PNG) -->
    <div class="relative flex-shrink-0">
        <img
            src="{{ asset('images/mdbb-logo.png') }}"
            alt="{{ __('Logo Majlis Daerah Bandar Baharu') }}"
            class="h-11 w-auto object-contain drop-shadow"
        />
    </div>
    @if(!isset($iconOnly) || !$iconOnly)
        <div class="flex flex-col leading-tight">
            <span class="font-extrabold text-sm tracking-tight text-slate-900 dark:text-white uppercase">
                Majlis Daerah Bandar Baharu
            </span>
            <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                {{ __('Sistem Pengurusan Cuti Staf') }}
            </span>
        </div>
    @endif
</div>
