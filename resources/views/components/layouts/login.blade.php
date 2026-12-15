<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="light">
    <head>
        @include('partials.head')
        <style>
            /* Ambient glowing pastel light orbs */
            @keyframes float-slow {
                0%, 100% { transform: translate(0, 0) scale(1); opacity: 0.6; }
                33% { transform: translate(45px, -35px) scale(1.12); opacity: 0.8; }
                66% { transform: translate(-35px, 45px) scale(0.92); opacity: 0.55; }
            }
            @keyframes float-slow-reverse {
                0%, 100% { transform: translate(0, 0) scale(1); opacity: 0.6; }
                33% { transform: translate(-50px, 35px) scale(1.15); opacity: 0.85; }
                66% { transform: translate(40px, -45px) scale(0.9); opacity: 0.5; }
            }
            @keyframes float-subtle {
                0%, 100% { transform: translate(0, 0) scale(1); opacity: 0.5; }
                50% { transform: translate(30px, 30px) scale(1.18); opacity: 0.75; }
            }
            .glow-orb-pink {
                animation: float-slow 18s ease-in-out infinite;
            }
            .glow-orb-cyan {
                animation: float-slow-reverse 20s ease-in-out infinite;
            }
            .glow-orb-purple {
                animation: float-subtle 22s ease-in-out infinite;
            }
        </style>
    </head>
    <body class="min-h-screen bg-[#fcfbfe] text-slate-800 font-sans antialiased relative overflow-hidden flex items-center justify-center p-4 selection:bg-slate-900 selection:text-white">
        <!-- Full-screen Ambient Fluid Light Wave Background -->
        <div class="fixed inset-0 pointer-events-none overflow-hidden z-0 bg-[#fcfbfe]">
            <!-- Floating Pastel Light Glows (CSS) -->
            <!-- Top-Left Soft Pink / Rose Glow -->
            <div class="absolute -top-24 -left-24 w-[540px] h-[540px] rounded-full bg-gradient-to-br from-pink-300/40 via-rose-200/35 to-transparent blur-[110px] glow-orb-pink"></div>
            <!-- Center-Right Vibrant Cyan / Blue Glow (matching reference screenshot) -->
            <div class="absolute top-1/4 -right-28 w-[580px] h-[580px] rounded-full bg-gradient-to-bl from-cyan-400/45 via-sky-300/35 to-transparent blur-[120px] glow-orb-cyan"></div>
            <!-- Bottom-Left Soft Lavender / Purple Glow -->
            <div class="absolute -bottom-28 left-1/5 w-[620px] h-[620px] rounded-full bg-gradient-to-tr from-purple-300/35 via-indigo-200/30 to-transparent blur-[125px] glow-orb-purple"></div>
            <!-- Bottom-Right Soft Emerald / Mint Glow -->
            <div class="absolute -bottom-20 right-1/4 w-[480px] h-[480px] rounded-full bg-gradient-to-tl from-teal-300/30 via-emerald-200/25 to-transparent blur-[105px] glow-orb-cyan"></div>

            <!-- HTML5 Flowing Abstract Light Waves Canvas -->
            <canvas id="lightWaveCanvas" class="absolute inset-0 w-full h-full opacity-65 mix-blend-multiply"></canvas>

            <!-- Subtle Soft Radial Vignette for Pure Contrast -->
            <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_center,_transparent_40%,_rgba(252,251,254,0.6)_100%)] pointer-events-none"></div>
        </div>

        <!-- Centered Login Content Container -->
        <main class="relative z-10 w-full max-w-[960px] my-auto">
            {{ $slot }}
        </main>

        <!-- Canvas Script for Smooth Flowing Light Waves -->
        <script>
            (function () {
                const canvas = document.getElementById('lightWaveCanvas');
                if (!canvas) return;
                const ctx = canvas.getContext('2d');
                if (!ctx) return;

                let width = 0;
                let height = 0;
                let animationFrameId = null;

                function resize() {
                    const dpr = Math.min(window.devicePixelRatio || 1, 2);
                    width = window.innerWidth;
                    height = window.innerHeight;
                    canvas.width = width * dpr;
                    canvas.height = height * dpr;
                    ctx.scale(dpr, dpr);
                }

                window.addEventListener('resize', resize, { passive: true });
                resize();

                // Pastel colored flowing light ribbons
                const ribbons = [
                    {
                        baseYRatio: 0.36,
                        amplitude: 50,
                        frequency: 0.0015,
                        speed: 0.00045,
                        phase: 0,
                        lineWidth: 42,
                        opacity: 0.35,
                        colorStart: 'rgba(244, 114, 182, 0.45)', // Rose
                        colorMid: 'rgba(192, 132, 252, 0.4)',   // Lavender
                        colorEnd: 'rgba(56, 189, 248, 0.25)'    // Sky Blue
                    },
                    {
                        baseYRatio: 0.48,
                        amplitude: 65,
                        frequency: 0.0013,
                        speed: 0.00035,
                        phase: Math.PI / 3,
                        lineWidth: 48,
                        opacity: 0.4,
                        colorStart: 'rgba(56, 189, 248, 0.5)',  // Cyan
                        colorMid: 'rgba(45, 212, 191, 0.45)',   // Teal
                        colorEnd: 'rgba(129, 140, 248, 0.25)'   // Indigo
                    },
                    {
                        baseYRatio: 0.60,
                        amplitude: 55,
                        frequency: 0.0016,
                        speed: 0.0004,
                        phase: Math.PI / 1.7,
                        lineWidth: 40,
                        opacity: 0.35,
                        colorStart: 'rgba(167, 139, 250, 0.45)', // Purple
                        colorMid: 'rgba(251, 113, 133, 0.35)',  // Pink
                        colorEnd: 'rgba(56, 189, 248, 0.2)'    // Cyan
                    }
                ];

                let startTime = performance.now();

                function draw(currentTime) {
                    const elapsed = currentTime - startTime;

                    ctx.clearRect(0, 0, width, height);

                    for (let r = 0; r < ribbons.length; r++) {
                        const ribbon = ribbons[r];
                        const baseY = height * ribbon.baseYRatio;
                        const time = elapsed * ribbon.speed;

                        ctx.save();
                        ctx.beginPath();

                        const step = 8;
                        let first = true;

                        for (let x = 0; x <= width + step; x += step) {
                            const y1 = Math.sin(x * ribbon.frequency + time + ribbon.phase) * ribbon.amplitude;
                            const y2 = Math.cos(x * (ribbon.frequency * 0.65) - time * 0.7 + ribbon.phase) * (ribbon.amplitude * 0.45);
                            const y = baseY + y1 + y2;

                            if (first) {
                                ctx.moveTo(x, y);
                                first = false;
                            } else {
                                ctx.lineTo(x, y);
                            }
                        }

                        const grad = ctx.createLinearGradient(0, baseY - ribbon.amplitude, width, baseY + ribbon.amplitude);
                        grad.addColorStop(0, ribbon.colorStart);
                        grad.addColorStop(0.5, ribbon.colorMid);
                        grad.addColorStop(1, ribbon.colorEnd);

                        ctx.strokeStyle = grad;
                        ctx.lineWidth = ribbon.lineWidth;
                        ctx.lineCap = 'round';
                        ctx.lineJoin = 'round';
                        ctx.shadowColor = ribbon.colorMid;
                        ctx.shadowBlur = 30;
                        ctx.globalAlpha = ribbon.opacity;
                        ctx.stroke();

                        ctx.restore();
                    }

                    animationFrameId = requestAnimationFrame(draw);
                }

                const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                if (!prefersReducedMotion) {
                    animationFrameId = requestAnimationFrame(draw);
                } else {
                    draw(0);
                }

                document.addEventListener('visibilitychange', function () {
                    if (document.hidden) {
                        if (animationFrameId) cancelAnimationFrame(animationFrameId);
                    } else if (!prefersReducedMotion) {
                        startTime = performance.now();
                        animationFrameId = requestAnimationFrame(draw);
                    }
                });
            })();
        </script>

        @fluxScripts
    </body>
</html>
