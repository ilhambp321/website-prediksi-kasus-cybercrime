<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Modul Admin') — Sistem Prediksi Kasus Cybercrime</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.theme-toggle-head')
    <style>[x-cloak]{display:none!important;}</style>
</head>
<body class="font-sans antialiased bg-slate-100 text-slate-800 transition-colors duration-200"
      x-data="{
          darkMode: window.getCyberThemeDark(),
          sidebarOpen: false,
          isDesktop: window.innerWidth >= 768,
          sidebarDesktopOpen: JSON.parse(localStorage.getItem('admin_sidebar_open') ?? 'true'),
          profileOpen: false,
          helpOpen: false,
          helpTab: 'panduan',
          groups: { dataset: true, pengguna: true, operasional: true },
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
              localStorage.setItem('admin_sidebar_open', JSON.stringify(val));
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
             class="fixed bottom-5 right-5 z-50 px-4 py-3 rounded-xl shadow-xl border flex items-center gap-3 text-sm font-medium {{ $toast['type'] === 'error' ? 'bg-rose-900 text-white border-rose-700' : ($toast['type'] === 'warning' ? 'bg-amber-900 text-white border-amber-700' : 'bg-slate-900 text-white border-indigo-500') }}">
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

        {{-- Sidebar --}}
        <aside :class="[
                   sidebarOpen ? 'fixed inset-y-0 left-0 z-40 flex w-72 max-w-[85vw]' : 'hidden',
                   sidebarDesktopOpen ? 'md:flex md:w-72 md:border-r md:border-slate-800' : 'md:flex md:w-0 md:border-r-0 md:overflow-hidden md:opacity-0 md:pointer-events-none'
               ]"
               class="bg-slate-900 text-slate-300 flex-shrink-0 flex-col md:h-screen md:sticky md:top-0 overflow-y-auto transition-all duration-200">
            <div class="p-4 border-b border-slate-800 flex items-center justify-between sticky top-0 bg-slate-900 z-10 min-w-[18rem]">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-lg bg-indigo-600 flex items-center justify-center text-white shadow">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                        </svg>
                    </div>
                    <div>
                        <div class="text-[11px] font-semibold uppercase tracking-wider text-indigo-400">Modul Admin</div>
                        <div class="text-sm font-bold text-white leading-tight">Prediksi Cybercrime</div>
                    </div>
                </div>
                <button type="button" @click="toggleSidebar()" class="md:hidden p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition" title="Tutup Menu">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <div class="mx-3 mt-3 p-2.5 rounded-lg bg-slate-800/80 border border-slate-700/80 text-[11px]">
                <div class="flex items-center justify-between text-slate-200 font-semibold">
                    <span>ADMIN SISTEM</span>
                    <span class="px-1.5 py-0.5 rounded bg-emerald-500/20 text-emerald-300 text-[10px]">V1 • V2 • V3</span>
                </div>
                <p class="text-slate-400 mt-1 leading-snug">
                    Mengelola 3 pasang dataset agregat mingguan (Train 70% / Test 30%), akun pengguna, audit &amp; backup.
                </p>
            </div>

            @php
                $navGroups = [
                    ['key' => 'dashboard', 'label' => 'Dashboard', 'single' => true, 'items' => [
                        ['id' => 'dashboard', 'route' => 'admin.dashboard', 'label' => 'Dashboard Admin'],
                    ]],
                    ['key' => 'dataset', 'label' => 'Manajemen Dataset (Perlu)', 'items' => [
                        ['id' => 'upload', 'route' => 'admin.upload', 'label' => 'Unggah & Versi Dataset (V1–V3)'],
                    ]],
                    ['key' => 'pengguna', 'label' => 'Pengguna & Keamanan (Opsional)', 'items' => [
                        ['id' => 'users', 'route' => 'admin.users', 'label' => 'Manajemen Pengguna'],
                        ['id' => 'rbac', 'route' => 'admin.rbac', 'label' => 'Peran & Hak Akses (RBAC)'],
                        ['id' => 'security', 'route' => 'admin.security', 'label' => 'Keamanan Akun'],
                    ]],
                    ['key' => 'operasional', 'label' => 'Audit & Pemulihan (Opsional)', 'items' => [
                        ['id' => 'audit-log', 'route' => 'admin.audit-log', 'label' => 'Audit Log'],
                        ['id' => 'backup-restore', 'route' => 'admin.backup-restore', 'label' => 'Backup & Restore'],
                    ]],
                ];
            @endphp

            <nav class="p-3 space-y-2 flex-1 min-w-[18rem]">
                @foreach ($navGroups as $grp)
                    @if (!empty($grp['single']))
                        @foreach ($grp['items'] as $it)
                            <a href="{{ route($it['route']) }}"
                               class="flex items-center justify-between px-3 py-2 rounded-lg text-xs font-semibold transition {{ $activeMenu === $it['id'] ? 'bg-indigo-600 text-white shadow' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                <span>{{ $it['label'] }}</span>
                            </a>
                        @endforeach
                    @else
                        <div>
                            <button type="button" @click="groups['{{ $grp['key'] }}'] = !groups['{{ $grp['key'] }}']"
                                    class="w-full flex items-center justify-between px-2 py-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-400 hover:text-slate-200">
                                <span>{{ $grp['label'] }}</span>
                                <svg class="w-3.5 h-3.5 transition-transform" :class="groups['{{ $grp['key'] }}'] ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </button>
                            <div x-show="groups['{{ $grp['key'] }}']" class="mt-1 space-y-0.5 pl-1">
                                @foreach ($grp['items'] as $it)
                                    <a href="{{ route($it['route']) }}"
                                       class="flex items-center justify-between px-3 py-2 rounded-lg text-xs transition {{ $activeMenu === $it['id'] ? 'bg-indigo-600 text-white font-semibold shadow' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                        <span class="truncate">{{ $it['label'] }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endforeach
            </nav>

            <div class="p-3 border-t border-slate-800 text-[11px] text-slate-400 min-w-[18rem]">
                <div>Dataset Aktif: <span class="text-slate-200 font-semibold">{{ $activeDatasetsCount ?? 3 }} Pasang (V1, V2, V3)</span></div>
                <div>Model Aktif: <span class="text-emerald-300 font-semibold">{{ $activeModelsCount ?? 12 }} Model LR &amp; RF</span></div>
            </div>
        </aside>

        {{-- Main Wrapper --}}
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
                                <span>Portal Admin</span>
                                <span>&rsaquo;</span>
                                <span>{{ $currentMenuMeta['group'] ?? 'Utama' }}</span>
                                <span>&rsaquo;</span>
                                <span class="text-indigo-600 font-semibold">{{ $currentMenuMeta['code'] ?? 'ADM-01' }}</span>
                            </div>
                            <h1 class="text-base lg:text-lg font-bold text-slate-900 truncate">{{ $currentMenuMeta['label'] ?? 'Dashboard Admin' }}</h1>
                        </div>
                    </div>

                    {{-- Strip status minimal: versi data & model aktif --}}
                    <div class="hidden xl:flex items-center gap-2 text-xs text-slate-600 bg-slate-50 px-3 py-1.5 rounded-lg border border-slate-200">
                        <span>Dataset: <strong class="text-slate-900">{{ $activeDataset?->versi ?? 'v1.0-2023_2025' }}</strong></span>
                        <span class="text-slate-300">|</span>
                        <span>Model Aktif: <strong class="text-indigo-700">{{ $activeModelsCount ?? 12 }} Model (LR &amp; RF)</strong></span>
                    </div>

                    <div class="flex items-center gap-2 flex-wrap">
                        @include('partials.theme-toggle-button')

                        <button type="button" @click="helpOpen = true"
                                class="p-2 rounded-lg border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs flex items-center gap-1.5"
                                title="Bantuan &amp; Kamus Istilah">
                            <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <circle cx="12" cy="12" r="10"/><path stroke-linecap="round" stroke-linejoin="round" d="M9.09 9a3 3 0 015.83 1c0 2-3 3-3 3m.08 4h.01"/>
                            </svg>
                            <span class="hidden sm:inline font-medium">Bantuan</span>
                        </button>

                        <button type="button" @click="profileOpen = true"
                                class="flex items-center gap-2 px-2.5 py-1.5 rounded-lg border border-slate-200 hover:bg-slate-50 text-left">
                            <div class="w-7 h-7 rounded-full bg-indigo-600 text-white flex items-center justify-center text-xs font-bold">
                                {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
                            </div>
                            <div class="hidden sm:block leading-tight">
                                <div class="text-xs font-semibold text-slate-900">{{ auth()->user()->name }}</div>
                                <div class="text-[10px] text-slate-500">{{ auth()->user()->peran }}</div>
                            </div>
                        </button>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 rounded-lg border border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100 text-xs font-semibold">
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

    {{-- Modal Profil & Kata Sandi --}}
    <div x-show="profileOpen" x-cloak class="fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
        <div @click.away="profileOpen = false" class="bg-white rounded-2xl max-w-2xl w-full max-h-[90vh] overflow-y-auto shadow-2xl border border-slate-200">
            <div class="p-5 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h3 class="font-bold text-slate-900">Profil Admin &amp; Keamanan Akun</h3>
                    <p class="text-xs text-slate-500">Perbarui identitas profil atau ganti kata sandi akun</p>
                </div>
                <button @click="profileOpen = false" class="p-1 rounded hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="p-5 space-y-6 text-xs">
                <div class="grid md:grid-cols-2 gap-6">
                    <form method="POST" action="{{ route('admin.profile.update') }}" class="space-y-3">
                        @csrf
                        @method('PUT')
                        <h4 class="font-bold uppercase tracking-wider text-slate-500">Profil Pengguna</h4>
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Nama Lengkap</label>
                            <input type="text" name="name" value="{{ auth()->user()->name }}" required class="w-full px-3 py-2 border border-slate-300 rounded-lg">
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Email</label>
                            <input type="email" name="email" value="{{ auth()->user()->email }}" required class="w-full px-3 py-2 border border-slate-300 rounded-lg">
                        </div>
                        <button type="submit" class="w-full py-2 rounded-lg bg-indigo-600 text-white font-semibold hover:bg-indigo-700">Simpan Profil</button>
                    </form>

                    <form method="POST" action="{{ route('admin.password.update') }}" class="space-y-3">
                        @csrf
                        @method('PUT')
                        <h4 class="font-bold uppercase tracking-wider text-slate-500">Ubah Kata Sandi</h4>
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Kata Sandi Saat Ini</label>
                            <input type="password" name="current_password" required class="w-full px-3 py-2 border border-slate-300 rounded-lg">
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Kata Sandi Baru</label>
                            <input type="password" name="password" required class="w-full px-3 py-2 border border-slate-300 rounded-lg">
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Konfirmasi Kata Sandi Baru</label>
                            <input type="password" name="password_confirmation" required class="w-full px-3 py-2 border border-slate-300 rounded-lg">
                        </div>
                        <button type="submit" class="w-full py-2 rounded-lg bg-slate-900 text-white font-semibold hover:bg-slate-800">Simpan Kata Sandi</button>
                    </form>
                </div>

                <div class="border-t border-slate-200 pt-3">
                    <h4 class="font-bold uppercase tracking-wider text-slate-500 mb-2">Riwayat Aktivitas Terbaru</h4>
                    <div class="space-y-1">
                        @forelse ($userLoginHistory ?? [] as $lh)
                            <div class="flex justify-between bg-slate-50 px-3 py-1.5 rounded border border-slate-200">
                                <span><strong>{{ $lh->aksi }}</strong> ({{ $lh->objek }})</span>
                                <span class="text-slate-400">{{ $lh->waktu }}</span>
                            </div>
                        @empty
                            <div class="text-slate-400">Belum ada riwayat terbaru.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Bantuan & Kamus Istilah --}}
    <div x-show="helpOpen" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
        <div @click.away="helpOpen = false" class="bg-white rounded-2xl max-w-3xl w-full max-h-[85vh] flex flex-col shadow-2xl border border-slate-200 overflow-hidden">
            <div class="p-5 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                <div>
                    <h3 class="font-bold text-slate-900">Bantuan &amp; Kamus Istilah</h3>
                    <p class="text-xs text-slate-500">Panduan dataset ringkasan mingguan V1, V2, dan V3</p>
                </div>
                <button @click="helpOpen = false" class="p-1 rounded hover:bg-slate-200">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="flex border-b border-slate-200 px-5 bg-white">
                <button @click="helpTab = 'panduan'" :class="helpTab === 'panduan' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-slate-500'" class="px-4 py-3 text-xs font-semibold border-b-2 transition">Alur Admin</button>
                <button @click="helpTab = 'kamus'" :class="helpTab === 'kamus' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-slate-500'" class="px-4 py-3 text-xs font-semibold border-b-2 transition">Struktur 3 Dataset</button>
            </div>
            <div class="p-5 overflow-y-auto text-xs space-y-4 text-slate-700 leading-relaxed">
                <ol x-show="helpTab === 'panduan'" class="list-decimal pl-5 space-y-2">
                    <li><strong>Unggah Pasangan CSV (V1, V2, V3):</strong> Setiap dataset diunggah berpasangan antara berkas <em>Training 70%</em> dan <em>Testing 30%</em> dengan validasi nama kolom serta tipe numerik.</li>
                    <li><strong>Kelola Versi Dataset:</strong> Riwayat versi yang diunggah tersimpan pada halaman Unggah &amp; Versi Dataset sehingga versi lama dapat diarsipkan atau diaktifkan kembali.</li>
                    <li><strong>Aturan Pemodelan Terpisah:</strong> Dataset V1, V2, dan V3 berasal dari laporan yang sama dan tidak boleh dijumlahkan lintas dataset.</li>
                </ol>
                <div x-show="helpTab === 'kamus'" class="grid sm:grid-cols-3 gap-3">
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200"><div class="font-bold text-slate-900 mb-1">Dataset 1 (V1)</div><p class="text-slate-600">Dimensi: <code>Wilayah</code>, <code>Jenis_Kejahatan</code>, <code>Jenis_Kelamin_Korban</code> (Train 22.608 | Test 9.648).</p></div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200"><div class="font-bold text-slate-900 mb-1">Dataset 2 (V2)</div><p class="text-slate-600">Dimensi: <code>Platform</code>, <code>Jenis_Kejahatan</code>, <code>Jenis_Kelamin_Korban</code> (Train 9.360 | Test 4.032).</p></div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200"><div class="font-bold text-slate-900 mb-1">Dataset 3 (V3)</div><p class="text-slate-600">Dimensi: <code>Wilayah</code>, <code>Platform</code>, <code>Jenis_Kelamin_Korban</code> (Train 59.328 | Test 25.344).</p></div>
                </div>
            </div>
        </div>
    </div>
    @stack('scripts')
</body>
</html>
