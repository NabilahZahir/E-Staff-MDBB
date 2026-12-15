<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Pengurusan Cuti Staf | Majlis Daerah Bandar Baharu</title>
    <meta name="description" content="Platform digital bagi memudahkan urusan permohonan, kelulusan dan rekod cuti staf MDBB.">

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, BlinkMacSystemFont, sans-serif;
        }

        /* Dotted underline matching reference */
        .dots-border {
            background-image: radial-gradient(#84a942 1.4px, transparent 1.4px);
            background-size: 7px 3px;
            background-repeat: repeat-x;
        }

        /* Subtle levitation floating */
        @keyframes levitateFloat {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-7px); }
        }

        .animate-levitate {
            animation: levitateFloat 6s ease-in-out infinite;
        }

        /* Hero card: clean white with soft lime-green bottom glow */
        .hero-card {
            background-color: #ffffff;
            background-image:
                radial-gradient(ellipse 50% 42% at 92% 98%, rgba(203, 244, 118, 0.34) 0%, transparent 72%),
                radial-gradient(ellipse 35% 30% at 12% 96%, rgba(217, 249, 157, 0.22) 0%, transparent 68%);
        }

        /* 3D perspective stage */
        .globe-stage {
            perspective: 1200px;
            transform-style: preserve-3d;
        }

        #interactive-orb {
            cursor: grab;
            transition: transform 0.25s ease-out;
        }

        #interactive-orb:active {
            cursor: grabbing;
        }
    </style>
</head>
<body class="min-h-screen bg-[#e5e8ec] text-slate-900 antialiased flex flex-col items-center justify-center py-4 sm:py-6 lg:py-8 px-3 sm:px-6 lg:px-8 selection:bg-[#d4f938] selection:text-black">

    <!-- ============================================================== -->
    <!-- MAIN HERO CARD                                                  -->
    <!-- ============================================================== -->
    <main class="hero-card w-full max-w-[1220px] rounded-[28px] sm:rounded-[34px] md:rounded-[38px] shadow-[0_24px_60px_-18px_rgba(15,23,42,0.14)] relative overflow-hidden border border-white p-5 sm:p-7 md:p-9 flex flex-col justify-between min-h-[520px] sm:min-h-[600px] md:min-h-[650px]" style="aspect-ratio: 1024 / 644;">

        <!-- Subtle decorative curved lime-green bottom waves matching reference -->
        <svg class="pointer-events-none select-none absolute inset-0 w-full h-full z-0" viewBox="0 0 1024 644" preserveAspectRatio="none" aria-hidden="true">
            <defs>
                <linearGradient id="waveLeft" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" stop-color="#d9f99d" stop-opacity="0.32" />
                    <stop offset="100%" stop-color="#ffffff" stop-opacity="0" />
                </linearGradient>
                <linearGradient id="waveRight" x1="100%" y1="100%" x2="0%" y2="0%">
                    <stop offset="0%" stop-color="#bef264" stop-opacity="0.32" />
                    <stop offset="65%" stop-color="#ecfccb" stop-opacity="0.14" />
                    <stop offset="100%" stop-color="#ffffff" stop-opacity="0" />
                </linearGradient>
            </defs>
            <!-- Soft left hill glow -->
            <path d="M0,455 C110,435 190,505 265,644 L0,644 Z" fill="url(#waveLeft)" />
            <path d="M0,475 C105,455 180,520 250,644" fill="none" stroke="#d9f99d" stroke-width="5" stroke-opacity="0.45" />
            <!-- Soft right curved wave glow -->
            <path d="M620,644 C735,515 845,455 1024,495 L1024,644 Z" fill="url(#waveRight)" />
            <path d="M675,644 C765,525 870,475 1024,505" fill="none" stroke="#bef264" stroke-width="7" stroke-opacity="0.38" />
        </svg>

        <!-- ========================================================== -->
        <!-- 1. TOP NAVBAR                                               -->
        <!-- ========================================================== -->
        <header class="flex items-center justify-between w-full relative z-30">
            <!-- Left Balance Spacer -->
            <div class="w-28 sm:w-44 hidden md:block"></div>

            <!-- Center Floating Nav Pill -->
            <nav class="bg-[#f3f5f8]/95 backdrop-blur-md p-1.5 rounded-full border border-slate-200/70 shadow-2xs flex items-center gap-1 sm:gap-2 text-xs sm:text-[13px] font-medium text-slate-600 mx-auto select-none">
                <a href="#" class="bg-[#e5e9ef] text-[#0b1728] font-bold px-3.5 sm:px-4 py-1.5 rounded-full transition-colors">Utama</a>
                <a href="{{ route('login') }}" class="px-2.5 sm:px-3.5 py-1.5 rounded-full hover:text-[#0b1728] transition-colors">Permohonan Cuti</a>
                <a href="{{ route('login') }}" class="px-2.5 sm:px-3.5 py-1.5 rounded-full hover:text-[#0b1728] transition-colors">Rekod Cuti</a>
                <a href="{{ route('login') }}" class="px-2.5 sm:px-3.5 py-1.5 rounded-full hover:text-[#0b1728] transition-colors hidden sm:inline-block">Laporan</a>
                <a href="{{ route('ai.assistant') }}" class="px-2.5 sm:px-3.5 py-1.5 rounded-full hover:text-[#0b1728] transition-colors">Bantuan</a>
            </nav>

            <!-- Right: Log Masuk Button -->
            <div class="w-auto sm:w-44 flex justify-end shrink-0">
                @auth
                    <a href="{{ route('dashboard') }}"
                       class="bg-[#0b1728] hover:bg-[#162238] text-white font-semibold text-xs sm:text-[13px] px-4 sm:px-5 py-2 sm:py-2.5 rounded-full shadow-md transition-all flex items-center gap-2 hover:scale-[1.02] active:scale-[0.98]">
                        <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                        </svg>
                        <span>Dashboard</span>
                        <span>&rarr;</span>
                    </a>
                @else
                    <a href="{{ route('login') }}"
                       class="bg-[#0b1728] hover:bg-[#162238] text-white font-semibold text-xs sm:text-[13px] px-4 sm:px-5 py-2 sm:py-2.5 rounded-full shadow-md transition-all flex items-center gap-2 hover:scale-[1.02] active:scale-[0.98]">
                        <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                        </svg>
                        <span>Log Masuk</span>
                        <span>&rarr;</span>
                    </a>
                @endauth
            </div>
        </header>

        <!-- ========================================================== -->
        <!-- 2. MDBB. HEADING — behind globe (z-10)                     -->
        <!-- ========================================================== -->
        <div class="absolute inset-x-0 pointer-events-none select-none z-10 flex items-start justify-center"
             style="top: 15.5%;">
            <h1 class="font-black text-[#0b1728] uppercase select-none text-center"
                style="font-size: clamp(78px, 19.5vw, 248px); line-height: 0.92; letter-spacing: -0.045em;">
                MDBB.
            </h1>
        </div>

        <!-- ========================================================== -->
        <!-- 3. 3D GLOBE — in front of MDBB (z-20), transparent PNG     -->
        <!-- ========================================================== -->
        <div class="absolute inset-x-0 z-20 globe-stage pointer-events-none select-none flex items-center justify-center"
             id="globe-container"
             style="top: 29%; bottom: 4%;">

            <div id="interactive-orb"
                 class="relative flex items-center justify-center pointer-events-auto"
                 style="width: clamp(270px, 56%, 680px);">

                <div id="globe-core"
                     class="relative w-full flex items-center justify-center animate-levitate pointer-events-none">

                    <img src="{{ asset('images/mdbb-globe.png') }}"
                         alt="3D MDBB Globe"
                         class="w-full h-auto block select-none pointer-events-none"
                         draggable="false" />
                </div>
            </div>
        </div>

        <!-- ========================================================== -->
        <!-- 4. FOOTER — description bottom-left (z-30)                 -->
        <!-- ========================================================== -->
        <footer class="flex items-end justify-between w-full relative z-30 select-none pb-1 sm:pb-2 pl-1 sm:pl-2">
            <div style="max-width: 225px;">
                <p class="text-[12px] sm:text-[13px] font-medium text-[#0b1728] leading-[1.45]">
                    Platform digital bagi memudahkan urusan permohonan, kelulusan dan rekod cuti staf MDBB.
                </p>
                <div class="dots-border mt-2.5" style="width: 170px; height: 4px; opacity: 0.8;"></div>
            </div>

            <div></div>
        </footer>

    </main>

    <!-- ============================================================== -->
    <!-- JAVASCRIPT: SUBTLE 3D PARALLAX TILT & DRAG PHYSICS             -->
    <!-- ============================================================== -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const orb = document.getElementById('interactive-orb');
            const container = document.getElementById('globe-container');

            if (!orb || !container) return;

            let rotY = 0;
            let rotX = 0;
            let isDragging = false;
            let lastX = 0;
            let lastY = 0;

            orb.addEventListener('pointerdown', (e) => {
                isDragging = true;
                lastX = e.clientX;
                lastY = e.clientY;
                orb.style.transition = 'none';
                orb.setPointerCapture(e.pointerId);
            });

            window.addEventListener('pointermove', (e) => {
                if (isDragging) {
                    const dx = e.clientX - lastX;
                    const dy = e.clientY - lastY;
                    rotY = Math.max(-18, Math.min(18, rotY + dx * 0.25));
                    rotX = Math.max(-12, Math.min(12, rotX - dy * 0.2));
                    orb.style.transform = `perspective(1100px) rotateY(${rotY}deg) rotateX(${rotX}deg)`;
                    lastX = e.clientX;
                    lastY = e.clientY;
                } else {
                    const rect = container.getBoundingClientRect();
                    const cx = rect.left + rect.width / 2;
                    const cy = rect.top + rect.height / 2;
                    const ox = (e.clientX - cx) / (rect.width / 2);
                    const oy = (e.clientY - cy) / (rect.height / 2);
                    orb.style.transform = `perspective(1100px) rotateY(${ox * 5}deg) rotateX(${-oy * 4}deg)`;
                }
            });

            window.addEventListener('pointerup', (e) => {
                if (isDragging) {
                    isDragging = false;
                    rotY = 0;
                    rotX = 0;
                    orb.style.transition = 'transform 0.45s ease-out';
                    orb.style.transform = 'perspective(1100px) rotateY(0deg) rotateX(0deg)';
                    try { orb.releasePointerCapture(e.pointerId); } catch (_) {}
                }
            });

            container.addEventListener('mouseleave', () => {
                if (!isDragging) {
                    orb.style.transition = 'transform 0.45s ease-out';
                    orb.style.transform = 'perspective(1100px) rotateY(0deg) rotateX(0deg)';
                }
            });
        });
    </script>
</body>
</html>
