<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Portal Pimpinan') — Sistem Prediksi Kasus Cybercrime</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.theme-toggle-head')
    <style>[x-cloak]{display:none!important;}</style>
</head>
<body class="font-sans antialiased bg-slate-100 text-slate-800 transition-colors duration-200"
      x-data="{
          darkMode: window.getCyberThemeDark(),
          sidebarOpen: false,
          isDesktop: window.innerWidth >= 768,
          sidebarDesktopOpen: JSON.parse(localStorage.getItem('pimpinan_sidebar_open') ?? 'true'),
          profileOpen: false,
          helpOpen: false,
          helpTab: 'glosarium',
          toggleTheme() {
              this.darkMode = !this.darkMode;
              window.setCyberThemeDark(this.darkMode);
          },
          toggleSidebar() {
              if (window.innerWidth >= 768) {
                  this.sidebarDesktopOpen = !this.sidebarDesktopOpen;
              } else {
                  this.sidebarOpen = !this.sidebarOpen;
              }
          }
      }"
      x-init="
          $watch('sidebarDesktopOpen', val => {
              localStorage.setItem('pimpinan_sidebar_open', JSON.stringify(val));
              setTimeout(() => window.dispatchEvent(new Event('resize')), 260);
          });
          window.addEventListener('resize', () => {
              isDesktop = window.innerWidth >= 768;
              if (isDesktop) sidebarOpen = false;
          });
      ">

    @if (session('toast'))
        @php $toast = session('toast'); @endphp
        <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 4500)" x-show="show" x-transition
             class="fixed bottom-5 right-5 z-50 px-4 py-3 rounded-xl shadow-xl border flex items-center gap-3 text-sm font-medium {{ $toast['type'] === 'error' ? 'bg-rose-900 text-white border-rose-700' : ($toast['type'] === 'warning' ? 'bg-amber-900 text-white border-amber-700' : 'bg-slate-900 text-white border-blue-500') }}">
            <span>{{ $toast['msg'] }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 5000)" x-show="show"
             class="fixed bottom-5 right-5 z-50 px-4 py-3 rounded-xl shadow-xl border bg-rose-900 text-white border-rose-700 flex items-center gap-3 text-sm font-medium">
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    <div class="min-h-screen flex flex-col md:flex-row">
        <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false"
             class="fixed inset-0 z-30 bg-slate-900/60 backdrop-blur-[1px] md:hidden"></div>

        {{-- Sidebar Pimpinan --}}
        <aside :class="[
                   sidebarOpen ? 'fixed inset-y-0 left-0 z-40 flex w-72 max-w-[85vw]' : 'hidden',
                   sidebarDesktopOpen ? 'md:flex md:w-72 md:border-r md:border-slate-800' : 'md:flex md:w-0 md:border-r-0 md:overflow-hidden md:opacity-0 md:pointer-events-none'
               ]"
               class="bg-slate-950 text-slate-300 flex-shrink-0 flex-col md:h-screen md:sticky md:top-0 overflow-y-auto transition-all duration-200">
            <div class="p-4 border-b border-slate-800 flex items-center justify-between sticky top-0 bg-slate-950 z-10 min-w-[18rem]">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-lg bg-blue-600 flex items-center justify-center text-white shadow">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 13h2v8H3zm6-6h2v14H9zm6-4h2v18h-2zm6 8h2v10h-2z"/>
                        </svg>
                    </div>
                    <div>
                        <div class="text-[11px] font-semibold uppercase tracking-wider text-blue-400">Portal Pimpinan</div>
                        <div class="text-sm font-bold text-white leading-tight">Ringkasan Eksekutif</div>
                    </div>
                </div>
                <button type="button" @click="toggleSidebar()" class="md:hidden p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition" title="Tutup Menu">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <div class="mx-3 mt-3 p-2.5 rounded-lg bg-slate-900 border border-slate-800 text-[11px]">
                <div class="flex items-center justify-between text-slate-200 font-semibold">
                    <span>PEMANTAUAN EKSEKUTIF</span>
                    <span class="px-1.5 py-0.5 rounded bg-blue-500/20 text-blue-300 text-[10px]">Baca Saja</span>
                </div>
                <p class="text-slate-400 mt-1 leading-snug">
                    Proyeksi Kasus &amp; Kerugian per Dataset (V1, V2, V3) untuk Minggu 1–4 &amp; Skenario 2026–2035.
                </p>
            </div>

            @php
                $navGroups = [
                    ['label' => 'Utama (Perlu)', 'items' => [
                        ['id' => 'dashboard', 'route' => 'pimpinan.dashboard', 'label' => 'Dashboard & Keandalan Model'],
                        ['id' => 'prediksi-mingguan', 'route' => 'pimpinan.prediksi-mingguan', 'label' => 'Prediksi Mingguan (Minggu 1–4)'],
                        ['id' => 'prediksi-bulanan', 'route' => 'pimpinan.prediksi-bulanan', 'label' => 'Prediksi Bulanan (∑ M1–M4)'],
                        ['id' => 'prediksi-tahunan', 'route' => 'pimpinan.prediksi-tahunan', 'label' => 'Skenario Proyeksi 2026–2035'],
                    ]],
                    ['label' => 'Referensi & Unduhan (Opsional)', 'items' => [
                        ['id' => 'historis', 'route' => 'pimpinan.historis', 'label' => 'Analisis Tren Historis (2023–2025)'],
                        ['id' => 'laporan', 'route' => 'pimpinan.laporan', 'label' => 'Laporan & Unduhan'],
                    ]],
                ];
            @endphp

            <nav class="p-3 space-y-4 flex-1 min-w-[18rem]">
                @foreach ($navGroups as $grp)
                    <div>
                        <div class="px-2 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-500">{{ $grp['label'] }}</div>
                        <div class="space-y-0.5">
                            @foreach ($grp['items'] as $it)
                                <a href="{{ route($it['route']) }}"
                                   class="flex items-center justify-between px-3 py-2 rounded-lg text-xs transition {{ $activeMenu === $it['id'] ? 'bg-blue-600 text-white font-semibold shadow' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                    <span class="truncate">{{ $it['label'] }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </nav>

            <div class="p-3 border-t border-slate-800 text-[11px] text-slate-400 min-w-[18rem]">
                <div>Publikasi Aktif: <span class="text-slate-200 font-semibold font-mono">{{ $publishedBatch?->batch_id ?? '-' }}</span></div>
                <div>Cakupan: <span class="text-blue-300 font-semibold">V1, V2, V3 (Terpisah)</span></div>
            </div>
        </aside>

        {{-- Main Content --}}
        <div class="flex-1 flex flex-col min-w-0">
            <header class="bg-white border-b border-slate-200 sticky top-0 z-20 px-4 lg:px-6 py-3">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <button type="button" @click="toggleSidebar()"
                                :class="sidebarOpen ? 'hidden md:flex' : 'flex'"
                                class="p-2 rounded-lg border border-slate-200 hover:bg-slate-100 text-slate-700 transition shrink-0 items-center gap-1.5"
                                title="Buka / Tutup Menu">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                            </svg>
                            <span class="hidden sm:inline text-xs font-semibold" x-text="(isDesktop ? sidebarDesktopOpen : sidebarOpen) ? 'Tutup Menu' : 'Buka Menu'"></span>
                        </button>
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5 text-[11px] text-slate-500 font-medium">
                                <span>Portal Pimpinan</span>
                                <span>&rsaquo;</span>
                                <span class="text-blue-700 font-bold">{{ $currentMenuMeta['code'] ?? 'PMP-01' }}</span>
                            </div>
                            <div class="text-sm font-bold text-slate-900 truncate">{{ $currentMenuMeta['label'] ?? 'Dashboard Eksekutif' }}</div>
                        </div>
                    </div>

                    {{-- Strip status minimal: versi data & model aktif --}}
                    <div class="hidden xl:flex items-center gap-2 text-[11px] text-slate-600 bg-slate-50 px-3 py-1.5 rounded-xl border border-slate-200">
                        <span>Dataset: <strong class="text-slate-900">{{ $activeDataset?->versi ?? 'v1.0-2023_2025' }}</strong></span>
                        <span>&bull;</span>
                        <span>Model Aktif: <strong class="text-blue-700">{{ $activeModelsCount ?? 12 }} Model (LR &amp; RF)</strong></span>
                    </div>

                    <div class="flex items-center gap-2 flex-wrap">
                        @include('partials.theme-toggle-button')

                        <button type="button" @click="helpOpen = true"
                                class="px-2.5 py-1.5 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs flex items-center gap-1.5"
                                title="Pusat Bantuan &amp; Glosarium">
                            <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <circle cx="12" cy="12" r="10"/><path stroke-linecap="round" stroke-linejoin="round" d="M9.09 9a3 3 0 015.83 1c0 2-3 3-3 3m.08 4h.01"/>
                            </svg>
                            <span class="hidden sm:inline font-medium">Bantuan</span>
                        </button>

                        <button type="button" @click="profileOpen = true" class="px-3 py-1.5 rounded-xl border border-slate-200 hover:bg-slate-50 text-left">
                            <div class="text-xs font-bold text-slate-900 leading-tight">{{ auth()->user()->name }}</div>
                            <div class="text-[10px] text-blue-700 font-bold">Pimpinan (Baca Saja)</div>
                        </button>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 rounded-xl border border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100 text-xs font-semibold">
                                Keluar
                            </button>
                        </form>
                    </div>
                </div>
            </header>

            <main class="flex-1 p-4 lg:p-6">
                @yield('content')
            </main>
        </div>
    </div>

    {{-- Modal Profil & Ubah Kata Sandi --}}
    <div x-show="profileOpen" x-cloak class="fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
        <div @click.away="profileOpen = false" class="bg-white rounded-2xl max-w-2xl w-full max-h-[90vh] overflow-y-auto shadow-2xl border border-slate-200">
            <div class="p-4 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h3 class="font-bold text-slate-900">Profil Pimpinan &amp; Keamanan Akun</h3>
                    <p class="text-xs text-slate-500">Perbarui profil dan kata sandi</p>
                </div>
                <button type="button" @click="profileOpen = false" class="p-1 rounded hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="p-5 space-y-5 text-xs">
                <div class="grid md:grid-cols-2 gap-6">
                    <form method="POST" action="{{ route('pimpinan.profile.update') }}" class="space-y-3">
                        @csrf
                        @method('PUT')
                        <div class="font-bold text-slate-800 uppercase">Profil Eksekutif</div>
                        <div><label class="block font-semibold text-slate-700 mb-1">Nama Lengkap</label><input type="text" name="name" value="{{ auth()->user()->name }}" required class="w-full px-3 py-2 border border-slate-300 rounded-lg"></div>
                        <div><label class="block font-semibold text-slate-700 mb-1">Email</label><input type="email" name="email" value="{{ auth()->user()->email }}" required class="w-full px-3 py-2 border border-slate-300 rounded-lg"></div>
                        <button type="submit" class="w-full py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold">Simpan Profil</button>
                    </form>
                    <form method="POST" action="{{ route('pimpinan.password.update') }}" class="space-y-3">
                        @csrf
                        @method('PUT')
                        <div class="font-bold text-slate-800 uppercase">Ubah Kata Sandi</div>
                        <div><label class="block font-semibold text-slate-700 mb-1">Kata Sandi Saat Ini</label><input type="password" name="current_password" required class="w-full px-3 py-2 border border-slate-300 rounded-lg"></div>
                        <div><label class="block font-semibold text-slate-700 mb-1">Kata Sandi Baru</label><input type="password" name="password" required class="w-full px-3 py-2 border border-slate-300 rounded-lg"></div>
                        <div><label class="block font-semibold text-slate-700 mb-1">Konfirmasi Kata Sandi Baru</label><input type="password" name="password_confirmation" required class="w-full px-3 py-2 border border-slate-300 rounded-lg"></div>
                        <button type="submit" class="w-full py-2.5 rounded-xl bg-blue-700 hover:bg-blue-800 text-white font-bold">Simpan Kata Sandi Baru</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Pusat Bantuan & Glosarium --}}
    <div x-show="helpOpen" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
        <div @click.away="helpOpen = false" class="bg-white rounded-2xl max-w-3xl w-full max-h-[88vh] flex flex-col shadow-2xl border border-slate-200 overflow-hidden">
            <div class="p-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                <div>
                    <h3 class="font-bold text-slate-900">Pusat Bantuan &amp; Glosarium Eksekutif</h3>
                    <p class="text-xs text-slate-500">Cara membaca proyeksi kasus &amp; kerugian per dataset (V1, V2, V3)</p>
                </div>
                <button type="button" @click="helpOpen = false" class="p-1.5 rounded-lg hover:bg-slate-200">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="p-5 overflow-y-auto flex-1 text-xs space-y-4 text-slate-700 leading-relaxed">
                <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900">
                    <strong>Aturan Pembacaan Dataset Terpisah:</strong> Dataset 1 (V1: Wilayah &times; Kejahatan), Dataset 2 (V2: Platform &times; Kejahatan), dan Dataset 3 (V3: Wilayah &times; Platform) berasal dari laporan yang sama. <strong>Jangan menjumlahkan total antar-dataset</strong>; pilih satu dataset sebagai sudut pandang analisis.
                </div>
                <div class="grid sm:grid-cols-2 gap-3">
                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200"><strong>Minggu 1–4 per Bulan:</strong> Minggu 1 (tgl 1–7), Minggu 2 (tgl 8–14), Minggu 3 (tgl 15–21), dan Minggu 4 (tgl 22 s.d. akhir bulan, 7–10 hari).</div>
                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200"><strong>Target Prediksi Ganda:</strong> Sistem memproyeksikan <code>Total_Kasus</code> sekaligus <code>Jumlah_Kerugian_Rp</code> menggunakan transformasi <code>log1p</code> untuk kerugian miring.</div>
                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200"><strong>Skenario Proyeksi 2026–2035:</strong> Hasil 5–10 tahun ke depan berlabel <strong>Proyeksi / Skenario</strong> karena data latih hanya mencakup 2023–2025.</div>
                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200"><strong>Perbedaan LR &amp; RF:</strong> Random Forest cenderung datar saat memproyeksikan tahun baru, sedangkan Linear Regression mengekstrapolasi tren linier (minimal 0).</div>
                </div>
            </div>
        </div>
    </div>
    @stack('scripts')
</body>
</html>
