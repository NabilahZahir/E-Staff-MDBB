<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="light">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-gradient-to-b from-sky-50 via-slate-50 to-blue-100 text-slate-800 antialiased relative flex flex-col justify-between">
        <!-- Subtle Top Accent Header -->
        <div class="w-full h-1.5 bg-gradient-to-r from-blue-600 via-indigo-600 to-emerald-500"></div>

        <!-- Main Auth Container -->
        <div class="flex flex-1 items-center justify-center p-4 sm:p-6 md:p-10 z-10">
            <div class="w-full max-w-md">
                {{ $slot }}
            </div>
        </div>

        <!-- Architectural Skyline / Building Silhouette at Bottom (matching Image 2) -->
        <div class="w-full pointer-events-none opacity-20 dark:opacity-10 flex justify-center overflow-hidden h-28 -mt-16">
            <svg class="w-full max-w-4xl h-full text-slate-700" viewBox="0 0 1200 120" fill="currentColor" preserveAspectRatio="none">
                <path d="M0,120 L0,90 L60,90 L60,70 L90,70 L90,50 L120,50 L120,70 L150,70 L150,90 L220,90 L220,40 L260,40 L260,20 L300,20 L300,40 L340,40 L340,90 L420,90 L420,60 L450,60 L450,30 L480,10 L510,30 L510,60 L540,60 L540,90 L620,90 L620,45 L650,45 L650,25 L680,25 L680,45 L710,45 L710,90 L780,90 L780,55 L820,55 L820,35 L860,35 L860,55 L900,55 L900,90 L980,90 L980,65 L1020,65 L1020,90 L1200,90 L1200,120 Z"/>
            </svg>
        </div>

        @fluxScripts
    </body>
</html>
