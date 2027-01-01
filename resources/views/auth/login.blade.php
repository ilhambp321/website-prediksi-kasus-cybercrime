<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk Sistem — Cybercrime</title>
    <link rel="preload" as="image" href="{{ asset('images/cybercrime-bg.webp') }}" type="image/webp">
    @vite(['resources/css/app.css'])
    <style>
        [x-cloak] { display: none !important; }
        .cyber-grid-bg {
            background-image:
                linear-gradient(to right, rgba(56, 189, 248, 0.08) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(59, 130, 246, 0.08) 1px, transparent 1px);
            background-size: 42px 42px;
        }

        .cyber-bg-perspective {
            perspective: 1400px;
        }

        .cyber-bg-tilt {
            transform-style: preserve-3d;
            transition: transform 0.22s ease-out;
            will-change: transform;
        }

        .cyber-bg-float-3d {
            transform-style: preserve-3d;
            animation: cyberBgFloat3D 11s ease-in-out infinite;
            will-change: transform;
            backface-visibility: hidden;
            -webkit-backface-visibility: hidden;
        }

        .cyber-image-hd {
            image-rendering: -webkit-optimize-contrast;
            image-rendering: high-quality;
            transform: translateZ(1px);
        }

        .cyber-scan-beam {
            background: linear-gradient(
                180deg,
                transparent 0%,
                rgba(56, 189, 248, 0.16) 50%,
                transparent 100%
            );
            animation: cyberScan 5s ease-in-out infinite;
            pointer-events: none;
        }

        @keyframes cyberBgFloat3D {
            0% {
                transform: scale(1.1) rotateX(3.5deg) rotateY(-4.5deg) translate3d(-10px, -6px, 0px);
            }
            25% {
                transform: scale(1.13) rotateX(1.5deg) rotateY(4deg) translate3d(10px, -10px, 24px);
            }
            50% {
                transform: scale(1.15) rotateX(-3.5deg) rotateY(4.5deg) translate3d(12px, 8px, 36px);
            }
            75% {
                transform: scale(1.12) rotateX(-1.5deg) rotateY(-4deg) translate3d(-8px, 10px, 18px);
            }
            100% {
                transform: scale(1.1) rotateX(3.5deg) rotateY(-4.5deg) translate3d(-10px, -6px, 0px);
            }
        }

        @media (max-width: 640px) {
            @keyframes cyberBgFloat3D {
                0% {
                    transform: scale(1.12) rotateX(2.5deg) rotateY(-3.5deg) translate3d(-6px, -4px, 0px);
                }
                50% {
                    transform: scale(1.16) rotateX(-2.5deg) rotateY(3.5deg) translate3d(6px, 6px, 24px);
                }
                100% {
                    transform: scale(1.12) rotateX(2.5deg) rotateY(-3.5deg) translate3d(-6px, -4px, 0px);
                }
            }
        }

        @keyframes cyberScan {
            0% { transform: translateY(-120%); opacity: 0; }
            15% { opacity: 0.85; }
            85% { opacity: 0.85; }
            100% { transform: translateY(260%); opacity: 0; }
        }

        @media (prefers-reduced-motion: reduce) {
            .cyber-bg-float-3d,
            .cyber-scan-beam {
                animation: none !important;
            }
        }
    </style>
</head>
<body class="font-sans antialiased bg-slate-950 text-slate-100 min-h-screen relative overflow-x-hidden flex items-center justify-center p-4 sm:p-6">

    {{-- Latar Belakang Gambar Cyber 3D HD Bergerak (Full Screen Desktop & Mobile) --}}
    <div class="fixed inset-0 z-0 overflow-hidden pointer-events-none cyber-bg-perspective">
        <div id="cyber-bg-tilt" class="cyber-bg-tilt w-full h-full relative">
            <div class="cyber-bg-float-3d absolute -inset-6 sm:-inset-10">
                <picture class="w-full h-full block">
                    <source srcset="{{ asset('images/cybercrime-bg.webp') }}" type="image/webp">
                    <img src="{{ asset('images/' . rawurlencode('Cybercrime_ Digital Threats and Security.png')) }}"
                         alt="Cybercrime Digital Threats and Security"
                         class="cyber-image-hd w-full h-full object-cover object-center select-none"
                         loading="eager"
                         decoding="async"
                         fetchpriority="high"
                         draggable="false">
                </picture>
            </div>
        </div>

        {{-- Lapisan Grid, Pemindai & Overlay Kontras Agar Form Tetap Jelas --}}
        <div class="absolute inset-0 cyber-grid-bg opacity-45"></div>
        <div class="cyber-scan-beam absolute inset-x-0 h-24 sm:h-32"></div>
        <div class="absolute inset-0 bg-slate-950/55"></div>
        <div class="absolute inset-0 bg-[radial-gradient(circle_at_center,rgba(2,6,23,0.42)_0%,rgba(2,6,23,0.82)_100%)]"></div>
    </div>

    {{-- Kartu Login Terpusat Responsif Desktop & Mobile --}}
    <main class="relative z-10 w-full max-w-md mx-auto">
        <div class="w-full bg-slate-900/75 backdrop-blur-xl border border-cyan-400/25 hover:border-cyan-400/40 rounded-2xl shadow-[0_25px_80px_-15px_rgba(14,165,233,0.45)] p-6 sm:p-8 transition">
            <div class="flex items-center gap-3 mb-6">
                <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-xl bg-gradient-to-br from-indigo-600 to-cyan-500 flex items-center justify-center shadow-lg shadow-cyan-500/30 shrink-0">
                    <svg class="w-6 h-6 sm:w-7 sm:h-7 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                    </svg>
                </div>
                <div>
                    <span class="text-[11px] sm:text-xs font-semibold uppercase tracking-wider text-cyan-300">Portal Login</span>
                    <h1 class="text-base sm:text-lg font-bold text-white leading-tight">Masuk ke Akun Anda</h1>
                </div>
            </div>

            <div class="bg-slate-950/60 border border-slate-700/80 rounded-xl p-3 mb-5 text-xs text-slate-300 space-y-1">
                <div class="flex justify-between gap-2">
                    <span>Kebijakan Hashing:</span>
                    <span class="font-mono text-emerald-400 text-right">Argon2id / Bcrypt Hash</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span>Status MFA Opsional:</span>
                    <span class="text-cyan-300 font-medium text-right">Aktif (OTP 6-Digit)</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span>Zona Waktu &amp; Sesi:</span>
                    <span class="text-right">WIB (Maks 60 Menit)</span>
                </div>
            </div>

            @if ($errors->any())
                <div class="mb-4 p-3 rounded-lg bg-rose-950/85 border border-rose-700 text-rose-200 text-xs flex items-start gap-2">
                    <svg class="w-4 h-4 text-rose-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                    </svg>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="email" class="block text-xs font-medium text-slate-200 mb-1.5">Username atau Email Resmi</label>
                    <input id="email" name="email" type="text" value="{{ old('email', 'hendra.admin') }}" required autofocus
                           class="w-full px-3.5 py-2.5 bg-slate-950/85 border border-slate-700 rounded-lg text-sm text-white focus:outline-none focus:border-cyan-400 transition"
                           placeholder="Masukkan username atau email resmi">
                </div>

                <div>
                    <label for="password" class="block text-xs font-medium text-slate-200 mb-1.5">Kata Sandi</label>
                    <div class="relative">
                        <input id="password" name="password" type="password" required
                               class="w-full pl-3.5 pr-10 py-2.5 bg-slate-950/85 border border-slate-700 rounded-lg text-sm text-white focus:outline-none focus:border-cyan-400 transition"
                               placeholder="Masukkan kata sandi">
                        <button type="button" id="toggle-password-btn"
                                class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-slate-200 text-xs"
                                title="Lihat kata sandi" aria-label="Lihat kata sandi">
                            <svg id="eye-show-icon" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                            <svg id="eye-hide-icon" class="w-4 h-4 hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <div>
                    <label for="mfa_code" class="block text-xs font-medium text-slate-200 mb-1.5">Kode Autentikator MFA (Opsional)</label>
                    <input id="mfa_code" type="text" value="482910"
                           class="w-full px-3.5 py-2 bg-slate-950/85 border border-slate-700 rounded-lg text-sm font-mono tracking-widest text-cyan-300 focus:outline-none focus:border-cyan-400 transition">
                </div>

                <div class="flex items-center justify-between text-xs">
                    <label class="inline-flex items-center gap-2 text-slate-300 cursor-pointer">
                        <input type="checkbox" name="remember" class="rounded bg-slate-950 border-slate-700 text-cyan-500 focus:ring-cyan-500">
                        <span>Ingat sesi saya</span>
                    </label>
                    <span class="text-[11px] text-slate-400">Admin &bull; Analis &bull; Pimpinan</span>
                </div>

                <button type="submit"
                        class="w-full py-2.5 px-4 bg-gradient-to-r from-indigo-600 to-cyan-600 hover:from-indigo-500 hover:to-cyan-500 text-white font-semibold rounded-lg text-sm transition flex items-center justify-center gap-2 shadow-lg shadow-cyan-600/25">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0110 0v4"/>
                    </svg>
                    <span>Masuk</span>
                </button>
            </form>
        </div>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const pwdInput = document.getElementById('password');
            const toggleBtn = document.getElementById('toggle-password-btn');
            const eyeShow = document.getElementById('eye-show-icon');
            const eyeHide = document.getElementById('eye-hide-icon');
            if (pwdInput && toggleBtn && eyeShow && eyeHide) {
                toggleBtn.addEventListener('click', () => {
                    const isHidden = pwdInput.type === 'password';
                    pwdInput.type = isHidden ? 'text' : 'password';
                    eyeShow.classList.toggle('hidden', isHidden);
                    eyeHide.classList.toggle('hidden', !isHidden);
                    toggleBtn.title = isHidden ? 'Sembunyikan kata sandi' : 'Lihat kata sandi';
                });
            }

            const bgTilt = document.getElementById('cyber-bg-tilt');
            if (!bgTilt || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

            let rafId = null;
            let nextTransform = '';
            const handleMove = (clientX, clientY) => {
                const w = window.innerWidth || 1;
                const h = window.innerHeight || 1;
                const nx = (clientX / w - 0.5) * 2;
                const ny = (clientY / h - 0.5) * 2;
                const rotY = Math.max(-5.5, Math.min(5.5, nx * 5.5));
                const rotX = Math.max(-4.5, Math.min(4.5, -ny * 4.5));
                nextTransform = `rotateX(${rotX.toFixed(2)}deg) rotateY(${rotY.toFixed(2)}deg)`;
                if (!rafId) {
                    rafId = requestAnimationFrame(() => {
                        bgTilt.style.transform = nextTransform;
                        rafId = null;
                    });
                }
            };

            window.addEventListener('mousemove', (e) => handleMove(e.clientX, e.clientY), { passive: true });
            window.addEventListener('touchmove', (e) => {
                if (e.touches && e.touches[0]) {
                    handleMove(e.touches[0].clientX, e.touches[0].clientY);
                }
            }, { passive: true });
            document.addEventListener('mouseleave', () => {
                bgTilt.style.transform = 'rotateX(0deg) rotateY(0deg)';
            });
            window.addEventListener('touchend', () => {
                bgTilt.style.transform = 'rotateX(0deg) rotateY(0deg)';
            });
        });
    </script>
</body>
</html>
