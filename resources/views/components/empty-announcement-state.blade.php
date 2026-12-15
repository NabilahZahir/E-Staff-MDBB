@props([
    'message' => 'Tiada Pengumuman',
    'count' => 0,
])

<div class="rounded-2xl bg-[#0e1b33]/90 backdrop-blur-md border border-[#2b3f66]/80 shadow-[0_14px_35px_-12px_rgba(0,0,0,0.55)] min-h-[380px] sm:min-h-[430px] flex flex-col items-center justify-center p-8 text-center">
    <div class="relative flex items-center justify-center">
        <svg class="w-56 h-48 overflow-visible" viewBox="0 0 220 190" fill="none" aria-hidden="true">
            <defs>
                <radialGradient id="emptyBellBodyGrad" cx="38%" cy="28%" r="72%">
                    <stop offset="0%" stop-color="#ffffff" />
                    <stop offset="48%" stop-color="#dbe7ff" />
                    <stop offset="100%" stop-color="#8da7de" />
                </radialGradient>
                <linearGradient id="emptyBellRimGrad" x1="0%" y1="0%" x2="0%" y2="100%">
                    <stop offset="0%" stop-color="#c3d5fa" />
                    <stop offset="100%" stop-color="#7c97d1" />
                </linearGradient>
                <radialGradient id="emptyBellClapperGrad" cx="40%" cy="35%" r="65%">
                    <stop offset="0%" stop-color="#ffffff" />
                    <stop offset="100%" stop-color="#8ba6dc" />
                </radialGradient>
                <filter id="emptyBellShadow" x="-20%" y="-20%" width="140%" height="145%">
                    <feDropShadow dx="0" dy="8" stdDeviation="8" flood-color="#050b18" flood-opacity="0.55" />
                </filter>
            </defs>

            {{-- Outer circle --}}
            <circle cx="110" cy="95" r="70" fill="#0c1931" fill-opacity="0.65" stroke="#3c5480" stroke-width="1.2" />

            {{-- Left decorative dots & sparkle --}}
            <circle cx="23" cy="60" r="4" stroke="#8aa3d6" stroke-width="1.5" />
            <circle cx="10" cy="98" r="3" fill="#8aa3d6" />
            <path d="M22 131 L23.8 135.2 L28 137 L23.8 138.8 L22 143 L20.2 138.8 L16 137 L20.2 135.2 Z" fill="#8aa3d6" />

            {{-- Right decorative rays, sparkles & dot --}}
            <path d="M167 34 L173 21" stroke="#d4e2ff" stroke-width="3" stroke-linecap="round" />
            <path d="M177 43 L191 34" stroke="#d4e2ff" stroke-width="3" stroke-linecap="round" />
            <path d="M180 55 L194 53" stroke="#d4e2ff" stroke-width="3" stroke-linecap="round" />
            <path d="M198 81 L199.5 84.5 L203 86 L199.5 87.5 L198 91 L196.5 87.5 L193 86 L196.5 84.5 Z" fill="#9fb6e4" />
            <path d="M196 118 L197.8 122.2 L202 124 L197.8 125.8 L196 130 L194.2 125.8 L190 124 L194.2 122.2 Z" fill="#8aa3d6" />
            <circle cx="177" cy="144" r="3" stroke="#8aa3d6" stroke-width="1.5" />

            {{-- Soft-3D Bell --}}
            <g filter="url(#emptyBellShadow)">
                <circle cx="110" cy="48" r="7" fill="url(#emptyBellBodyGrad)" />
                <circle cx="110" cy="134" r="10" fill="url(#emptyBellClapperGrad)" />
                <path d="M110 51 C88 51 77 67 77 88 C77 104 71 111 66 117 C63 120.5 65.5 126 71 126 L149 126 C154.5 126 157 120.5 154 117 C149 111 143 104 143 88 C143 67 132 51 110 51 Z"
                      fill="url(#emptyBellBodyGrad)" />
                <path d="M70 122 C84 125 136 125 150 122 C152 125 149 126.5 145 126.5 L75 126.5 C71 126.5 68 125 70 122 Z"
                      fill="url(#emptyBellRimGrad)" opacity="0.65" />
            </g>

            {{-- Blue notification count badge --}}
            <circle cx="139" cy="60" r="15" fill="#0ea5e9" />
            <text x="139" y="65.5" text-anchor="middle" fill="#ffffff" font-size="16" font-weight="700" font-family="system-ui, sans-serif">{{ $count }}</text>
        </svg>
    </div>

    <h2 class="mt-3 text-xl sm:text-[22px] font-bold text-white tracking-tight">
        {{ __($message) }}
    </h2>
</div>
