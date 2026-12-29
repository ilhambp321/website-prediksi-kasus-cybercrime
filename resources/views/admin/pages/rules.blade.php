@extends('layouts.admin')
@section('title', 'Mesin Aturan Validasi (F-ADM-07)')

@section('content')
<div class="space-y-5" x-data="{ addModal: false }">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Kualitas Data &bull; F-ADM-07</span>
            <h1 class="text-2xl font-bold text-slate-900">Mesin Aturan Validasi Impor (15 Kolom Bersih)</h1>
            <p class="text-xs text-slate-500">Aturan inti terkunci dari penghapusan. Anda dapat menambah aturan non-inti dan menjalankan uji aturan langsung terhadap dataset aktif.</p>
        </div>
        <button type="button" @click="addModal = true" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-sm">
            + Tambah Aturan Validasi
        </button>
    </div>

    @if (!empty($ruleTestResult))
        <div class="p-3.5 rounded-xl border text-xs {{ $ruleTestResult['violations'] > 0 ? 'bg-amber-50 border-amber-300 text-amber-900' : 'bg-emerald-50 border-emerald-300 text-emerald-900' }}">
            <strong>Hasil Uji Aturan {{ $ruleTestResult['kode'] }} ({{ $ruleTestResult['kolom'] }}):</strong> Ditemukan <strong>{{ number_format($ruleTestResult['violations'], 0, ',', '.') }} baris</strong> melanggar aturan pada dataset aktif.
        </div>
    @endif

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                    <th class="p-3.5">Kode</th>
                    <th class="p-3.5">Kolom Target</th>
                    <th class="p-3.5">Deskripsi Aturan Pembersihan &amp; Validasi</th>
                    <th class="p-3.5">Keparahan</th>
                    <th class="p-3.5">Status</th>
                    <th class="p-3.5 text-right">Uji Aturan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($rules as $rule)
                    <tr class="hover:bg-slate-50">
                        <td class="p-3.5 font-mono font-bold text-indigo-700">{{ $rule->kode }}</td>
                        <td class="p-3.5 font-mono font-semibold text-slate-900 whitespace-nowrap">
                            {{ $rule->kolom }}
                            @if ($rule->inti)
                                <span class="block text-[10px] text-amber-700 font-sans font-bold">Aturan Inti Terkunci</span>
                            @endif
                        </td>
                        <td class="p-3.5 text-slate-700 leading-relaxed max-w-xl">{{ $rule->deskripsi }}</td>
                        <td class="p-3.5">
                            <form method="POST" action="{{ route('admin.rules.severity', $rule) }}">
                                @csrf
                                <select name="keparahan" onchange="this.form.submit()"
                                        class="px-2 py-1 rounded font-bold border {{ $rule->keparahan === 'Kritis' ? 'bg-rose-50 text-rose-700 border-rose-200' : ($rule->keparahan === 'Peringatan' ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-sky-50 text-sky-700 border-sky-200') }}">
                                    <option value="Info" @selected($rule->keparahan === 'Info')>Info</option>
                                    <option value="Peringatan" @selected($rule->keparahan === 'Peringatan')>Peringatan</option>
                                    <option value="Kritis" @selected($rule->keparahan === 'Kritis')>Kritis</option>
                                </select>
                            </form>
                        </td>
                        <td class="p-3.5">
                            <form method="POST" action="{{ route('admin.rules.toggle', $rule) }}">
                                @csrf
                                <button type="submit" class="px-3 py-1 rounded-full font-bold {{ $rule->aktif ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' }}">
                                    {{ $rule->aktif ? 'Aktif' : 'Nonaktif' }}
                                </button>
                            </form>
                        </td>
                        <td class="p-3.5 text-right">
                            <form method="POST" action="{{ route('admin.rules.test', $rule) }}">
                                @csrf
                                <button type="submit" class="px-3 py-1 rounded-lg border border-indigo-300 text-indigo-700 hover:bg-indigo-50 font-semibold">Uji</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div x-show="addModal" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
        <div @click.away="addModal = false" class="bg-white rounded-2xl max-w-md w-full p-5 shadow-2xl space-y-3 text-xs">
            <h3 class="font-bold text-sm text-slate-900">Tambah Aturan Validasi Baru (Non-Inti)</h3>
            <form method="POST" action="{{ route('admin.rules.store') }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Kolom Target</label>
                    <input type="text" name="kolom" required placeholder="Misal: Modus atau Wilayah" class="w-full px-3 py-2 border border-slate-300 rounded-lg">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Deskripsi Aturan</label>
                    <textarea name="deskripsi" rows="2" required class="w-full px-3 py-2 border border-slate-300 rounded-lg"></textarea>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Keparahan</label>
                    <select name="keparahan" class="w-full px-3 py-2 border border-slate-300 rounded-lg">
                        <option value="Info">Info</option>
                        <option value="Peringatan" selected>Peringatan</option>
                        <option value="Kritis">Kritis</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Alasan Penambahan (Audit Log)</label>
                    <input type="text" name="alasan" required class="w-full px-3 py-2 border border-slate-300 rounded-lg">
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="addModal = false" class="px-3 py-2 rounded-lg border border-slate-300 font-semibold">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 text-white font-semibold">Simpan Aturan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
