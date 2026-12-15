<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="light">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-[#eef4fb] text-slate-900 font-sans antialiased relative overflow-x-hidden flex flex-col items-center justify-center px-4 py-8 sm:py-12">
        {{-- Soft Sky-Blue Wave Background matching Reference --}}
        <div class="fixed inset-0 pointer-events-none overflow-hidden z-0">
            <div class="absolute inset-0 bg-gradient-to-br from-[#f4f8fe] via-[#eef4fb] to-[#e4eefb]"></div>

            {{-- Top-right soft wave swoosh --}}
            <svg class="absolute -top-12 right-0 w-[680px] h-[420px] opacity-80" viewBox="0 0 680 420" fill="none" aria-hidden="true">
                <defs>
                    <linearGradient id="regTopWave" x1="0%" y1="0%" x2="100%" y2="100%">
                        <stop offset="0%" stop-color="#dbeafe" stop-opacity="0.2" />
                        <stop offset="60%" stop-color="#bfdbfe" stop-opacity="0.65" />
                        <stop offset="100%" stop-color="#93c5fd" stop-opacity="0.7" />
                    </linearGradient>
                </defs>
                <path d="M120 0 C260 120, 420 90, 680 280 L680 0 Z" fill="url(#regTopWave)" />
            </svg>

            {{-- Bottom soft layered blue waves --}}
            <svg class="absolute bottom-0 inset-x-0 w-full h-[220px] opacity-90" viewBox="0 0 1440 220" preserveAspectRatio="none" aria-hidden="true">
                <defs>
                    <linearGradient id="regBotWave1" x1="0%" y1="0%" x2="100%" y2="100%">
                        <stop offset="0%" stop-color="#dbeafe" stop-opacity="0.6" />
                        <stop offset="50%" stop-color="#bfdbfe" stop-opacity="0.45" />
                        <stop offset="100%" stop-color="#93c5fd" stop-opacity="0.55" />
                    </linearGradient>
                    <linearGradient id="regBotWave2" x1="0%" y1="100%" x2="100%" y2="0%">
                        <stop offset="0%" stop-color="#bfdbfe" stop-opacity="0.75" />
                        <stop offset="100%" stop-color="#e0edff" stop-opacity="0.35" />
                    </linearGradient>
                </defs>
                <path d="M0,120 C240,40 460,210 760,150 C1060,90 1260,170 1440,85 L1440,220 L0,220 Z" fill="url(#regBotWave1)" />
                <path d="M0,165 C280,105 560,225 900,165 C1150,120 1320,175 1440,145 L1440,220 L0,220 Z" fill="url(#regBotWave2)" />
            </svg>
        </div>

        {{-- Centered Registration Container --}}
        <main class="relative z-10 w-full max-w-[680px]">
            {{ $slot }}
        </main>

        @fluxScripts
    </body>
</html>
