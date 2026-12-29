@extends('layouts.admin')
@section('title', 'Manajemen Pengguna (F-ADM-01)')

@section('content')
<div class="space-y-5"
     x-data="{
         modalOpen: false,
         editMode: false,
         actionUrl: '{{ route('admin.users.store') }}',
         form: { name: '', username: '', email: '', peran: 'Analis' },
         openAdd() {
             this.editMode = false;
             this.actionUrl = '{{ route('admin.users.store') }}';
             this.form = { name: '', username: '', email: '', peran: 'Analis' };
             this.modalOpen = true;
         },
         openEdit(u, url) {
             this.editMode = true;
             this.actionUrl = url;
             this.form = { name: u.name, username: u.username, email: u.email, peran: u.peran };
             this.modalOpen = true;
         }
     }">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Pengguna &amp; Keamanan &bull; F-ADM-01</span>
            <h1 class="text-2xl font-bold text-slate-900">Manajemen Pengguna</h1>
            <p class="text-xs text-slate-500">Penghapusan permanen dinonaktifkan demi keutuhan jejak audit; gunakan status Nonaktif.</p>
        </div>
        <button type="button" @click="openAdd()"
                class="px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold flex items-center gap-2 self-start">
            <span>+ Tambah Pengguna Baru</span>
        </button>
    </div>

    <form method="GET" action="{{ route('admin.users') }}" class="bg-white p-4 rounded-2xl border border-slate-200 flex flex-wrap items-center gap-3">
        <input type="text" name="q" value="{{ $q }}" placeholder="Cari nama, username, atau email..."
               class="flex-1 min-w-[200px] px-3 py-2 border border-slate-300 rounded-lg text-xs">
        <select name="peran" onchange="this.form.submit()" class="px-3 py-2 border border-slate-300 rounded-lg text-xs">
            <option value="Semua" @selected($peran === 'Semua')>Semua Peran</option>
            <option value="Admin" @selected($peran === 'Admin')>Admin</option>
            <option value="Analis" @selected($peran === 'Analis')>Analis</option>
            <option value="Pimpinan" @selected($peran === 'Pimpinan')>Pimpinan</option>
        </select>
        <select name="status" onchange="this.form.submit()" class="px-3 py-2 border border-slate-300 rounded-lg text-xs">
            <option value="Semua" @selected($status === 'Semua')>Semua Status</option>
            <option value="Aktif" @selected($status === 'Aktif')>Aktif</option>
            <option value="Nonaktif" @selected($status === 'Nonaktif')>Nonaktif</option>
        </select>
        <input type="hidden" name="sort" value="{{ $sort === 'asc' ? 'desc' : 'asc' }}">
        <button type="submit" class="px-3 py-2 border border-slate-300 rounded-lg text-xs font-medium hover:bg-slate-50">
            Urut Nama ({{ $sort === 'asc' ? 'A-Z' : 'Z-A' }})
        </button>
    </form>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                    <th class="p-3.5">Pengguna &amp; Email</th>
                    <th class="p-3.5">Username</th>
                    <th class="p-3.5">Peran</th>
                    <th class="p-3.5">Status</th>
                    <th class="p-3.5">Sesi &amp; Sandi</th>
                    <th class="p-3.5">Login Terakhir / Dibuat</th>
                    <th class="p-3.5 text-right">Aksi Administrasi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($users as $u)
                    <tr class="hover:bg-slate-50/80">
                        <td class="p-3.5">
                            <div class="font-bold text-slate-900">{{ $u->name }}</div>
                            <div class="text-slate-500">{{ $u->email }}</div>
                        </td>
                        <td class="p-3.5 font-mono font-semibold text-indigo-700">{{ $u->username }}</td>
                        <td class="p-3.5">
                            <span class="px-2 py-0.5 rounded font-bold {{ $u->peran === 'Admin' ? 'bg-indigo-100 text-indigo-800' : ($u->peran === 'Analis' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800') }}">
                                {{ $u->peran }}
                            </span>
                        </td>
                        <td class="p-3.5">
                            <span class="px-2 py-0.5 rounded-full font-bold {{ $u->status === 'Aktif' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-500' }}">
                                {{ $u->status }}
                            </span>
                        </td>
                        <td class="p-3.5 space-y-1">
                            <div>
                                @if ($u->sesi_aktif)
                                    <span class="text-emerald-600 font-semibold flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-emerald-500"></span> Online</span>
                                @else
                                    <span class="text-slate-400">Offline</span>
                                @endif
                            </div>
                            @if ($u->wajib_ganti_sandi)
                                <span class="inline-block px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-semibold">Wajib Ganti Sandi</span>
                            @endif
                        </td>
                        <td class="p-3.5 text-slate-500">
                            <div>{{ $u->last_login_at ? $u->last_login_at->format('d M Y, H:i') . ' WIB' : 'Belum pernah login' }}</div>
                            <div class="text-[11px] text-slate-400">Dibuat: {{ $u->created_at?->format('d M Y') }}</div>
                        </td>
                        <td class="p-3.5 text-right">
                            <div class="flex items-center justify-end gap-1.5 flex-wrap">
                                <button type="button"
                                        @click="openEdit({{ json_encode(['name' => $u->name, 'username' => $u->username, 'email' => $u->email, 'peran' => $u->peran]) }}, '{{ route('admin.users.update', $u) }}')"
                                        class="px-2 py-1 rounded border border-slate-300 hover:bg-slate-100 font-medium">Ubah</button>
                                <form method="POST" action="{{ route('admin.users.reset-password', $u) }}">
                                    @csrf
                                    <button type="submit" class="px-2 py-1 rounded border border-amber-300 bg-amber-50 text-amber-800 hover:bg-amber-100 font-medium">Reset Sandi</button>
                                </form>
                                @if ($u->sesi_aktif)
                                    <form method="POST" action="{{ route('admin.users.force-logout', $u) }}">
                                        @csrf
                                        <button type="submit" class="px-2 py-1 rounded border border-rose-300 bg-rose-50 text-rose-700 hover:bg-rose-100 font-medium">Paksa Keluar</button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('admin.users.toggle-status', $u) }}">
                                    @csrf
                                    <button type="submit" class="px-2 py-1 rounded font-medium {{ $u->status === 'Aktif' ? 'bg-slate-800 text-white' : 'bg-emerald-600 text-white' }}">
                                        {{ $u->status === 'Aktif' ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="p-3 bg-slate-50 border-t border-slate-200 text-xs text-slate-500">
            {{ $users->links() }}
        </div>
    </div>

    {{-- Modal Add / Edit User --}}
    <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
        <div @click.away="modalOpen = false" class="bg-white rounded-2xl max-w-md w-full p-5 shadow-2xl border border-slate-200">
            <h3 class="font-bold text-slate-900 mb-3" x-text="editMode ? 'Ubah Data & Peran Pengguna' : 'Tambah Pengguna Baru'"></h3>
            <form method="POST" :action="actionUrl" class="space-y-3 text-xs">
                @csrf
                <template x-if="editMode"><input type="hidden" name="_method" value="PUT"></template>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Nama Lengkap &amp; Gelar</label>
                    <input type="text" name="name" x-model="form.name" required class="w-full px-3 py-2 border border-slate-300 rounded-lg">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Username (Unik)</label>
                    <input type="text" name="username" x-model="form.username" required class="w-full px-3 py-2 border border-slate-300 rounded-lg font-mono">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Email Resmi (Unik)</label>
                    <input type="email" name="email" x-model="form.email" required class="w-full px-3 py-2 border border-slate-300 rounded-lg">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Peran Sistem (Wajib Pilih)</label>
                    <select name="peran" x-model="form.peran" class="w-full px-3 py-2 border border-slate-300 rounded-lg">
                        <option value="Admin">Admin</option>
                        <option value="Analis">Analis</option>
                        <option value="Pimpinan">Pimpinan</option>
                    </select>
                </div>
                <div x-show="!editMode" class="p-2.5 rounded-lg bg-amber-50 border border-amber-200 text-amber-800">
                    Sistem akan menghasilkan kata sandi sementara dan mewajibkan penggantian saat login pertama.
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="modalOpen = false" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 text-white font-semibold">Simpan Pengguna</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
