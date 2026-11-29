@extends('layouts.dashboard')

@section('title', 'Manajemen Tingkat Urgensi - MedStock.id')

@section('dashboard_content')
<div class="space-y-6">

    <div class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200/80 shadow-xs relative overflow-hidden">
        <div class="absolute inset-y-0 right-0 w-64 bg-gradient-to-l from-teal-50 to-transparent pointer-events-none"></div>

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 relative">
            <div>
                <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-teal-600 mb-1">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>PBI-11</span>
                    <span class="text-slate-300">&bull;</span>
                    <span class="text-slate-500 normal-case font-medium">Manajemen Master Tingkat Urgensi</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                    Master Tingkat Urgensi
                </h1>
                <p class="text-sm text-slate-500 mt-1">
                    Konfigurasi klasifikasi tingkat kegawatan permintaan obat darurat dan penetapan batas waktu respon (SLA) dalam jam.
                </p>
            </div>

            @if ($canManage)
            <div class="shrink-0">
                <button
                    id="btn-open-modal-tambah"
                    onclick="openModalTambah()"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold shadow-sm hover:shadow-md transition-all cursor-pointer"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                    </svg>
                    Tambah Level Urgensi
                </button>
            </div>
            @endif
        </div>

        <div class="mt-5 p-4 rounded-xl bg-slate-50 border border-slate-200/80 text-xs text-slate-600 flex items-start gap-3 relative">
            <div class="p-2 bg-teal-600 text-white rounded-lg shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div>
                <h4 class="font-bold text-slate-800 text-xs uppercase tracking-wide">Pedoman Standar Layanan Operasional (SLA) MedStock</h4>
                <p class="mt-0.5 text-slate-500">
                    Tingkat urgensi digunakan oleh faskes peminta saat melaporkan kekosongan obat darurat. Batas waktu jam menjadi parameter penentu prioritas dan eskalasi pencocokan logistik oleh Dinas Kesehatan.
                </p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-xl p-5 border border-slate-200/80 shadow-xs flex items-center gap-4">
            <div class="w-11 h-11 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Total Level</p>
                <p class="text-2xl font-extrabold text-slate-900">{{ $urgensi->count() }}</p>
            </div>
        </div>

        <div class="bg-white rounded-xl p-5 border border-slate-200/80 shadow-xs flex items-center gap-4">
            <div class="w-11 h-11 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                </svg>
            </div>
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">SLA Tercepat</p>
                <p class="text-2xl font-extrabold text-slate-900">
                    {{ $urgensi->isNotEmpty() ? $urgensi->min('batas_waktu_jam') . ' Jam' : '-' }}
                </p>
            </div>
        </div>

        <div class="bg-white rounded-xl p-5 border border-slate-200/80 shadow-xs flex items-center gap-4">
            <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
            </div>
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Permintaan Terkait</p>
                <p class="text-2xl font-extrabold text-slate-900">{{ $urgensi->sum('permintaan_count') }}</p>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <h2 class="text-sm font-bold text-slate-800">Daftar Tingkat Urgensi Terdaftar</h2>
                <span class="text-xs font-normal text-slate-400">({{ $urgensi->count() }} level)</span>
            </div>

            <div class="flex items-center gap-3">
                <input
                    type="text"
                    id="search-urgensi"
                    oninput="filterUrgensiTable()"
                    placeholder="Cari level urgensi..."
                    class="px-3.5 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500 w-48"
                />
                @if ($canManage)
                <span class="hidden sm:inline text-[11px] text-slate-400 font-medium">
                    Akses kelola penuh
                </span>
                @else
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-slate-100 text-slate-500 border border-slate-200 text-[11px] font-medium">
                    Hanya Lihat
                </span>
                @endif
            </div>
        </div>

        @if ($urgensi->isEmpty())
        <div class="flex flex-col items-center justify-center py-20 px-6 text-center">
            <div class="w-16 h-16 rounded-2xl bg-slate-100 flex items-center justify-center mb-4">
                <svg class="w-8 h-8 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <h3 class="text-sm font-bold text-slate-700">Belum ada tingkat urgensi yang terdaftar</h3>
            <p class="text-xs text-slate-400 mt-1 max-w-xs">
                {{ $canManage ? 'Tambahkan level urgensi pertama untuk mengatur SLA permintaan obat darurat.' : 'Hubungi Admin atau Dinkes untuk menambahkan master tingkat urgensi.' }}
            </p>
            @if ($canManage)
            <button
                onclick="openModalTambah()"
                class="mt-4 inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold transition cursor-pointer"
            >
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                </svg>
                Tambah Level Pertama
            </button>
            @endif
        </div>
        @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm" id="tabel-urgensi">
                <thead>
                    <tr class="bg-slate-50/70 border-b border-slate-100">
                        <th class="text-center px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider text-slate-400 w-12">No</th>
                        <th class="text-left px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">Nama Level Urgensi</th>
                        <th class="text-left px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">Indikator Visual</th>
                        <th class="text-center px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">Batas Waktu Respon</th>
                        <th class="text-center px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">Permintaan Terkait</th>
                        @if ($canManage)
                        <th class="text-center px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($urgensi as $index => $item)
                    @php
                        $jam = (int) $item->batas_waktu_jam;
                        if ($jam <= 2) {
                            $badgeCls = 'bg-rose-50 text-rose-700 border-rose-200';
                            $dotCls = 'bg-rose-500';
                        } elseif ($jam <= 6) {
                            $badgeCls = 'bg-amber-50 text-amber-700 border-amber-200';
                            $dotCls = 'bg-amber-500';
                        } elseif ($jam <= 24) {
                            $badgeCls = 'bg-teal-50 text-teal-700 border-teal-200';
                            $dotCls = 'bg-teal-500';
                        } else {
                            $badgeCls = 'bg-slate-100 text-slate-700 border-slate-200';
                            $dotCls = 'bg-slate-400';
                        }
                    @endphp
                    <tr class="hover:bg-slate-50/50 transition-colors urgensi-row" data-name="{{ strtolower($item->nama_level) }}">
                        <td class="px-6 py-4 text-center text-xs text-slate-400 font-mono">{{ $index + 1 }}</td>
                        <td class="px-6 py-4">
                            <div class="font-bold text-slate-800">{{ $item->nama_level }}</div>
                            <div class="text-xs text-slate-400">ID Urgensi: #{{ $item->id }}</div>
                        </td>
                        <td class="px-6 py-4">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold border {{ $badgeCls }}">
                                <span class="w-2 h-2 rounded-full {{ $dotCls }}"></span>
                                {{ $item->nama_level }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-center">
                            <div class="inline-flex items-center gap-1.5 font-bold text-slate-800">
                                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                <span>{{ $jam }} Jam</span>
                            </div>
                            <div class="text-[11px] text-slate-400">
                                {{ $jam >= 24 ? round($jam / 24, 1) . ' Hari' : ($jam * 60) . ' Menit' }}
                            </div>
                        </td>
                        <td class="px-6 py-4 text-center">
                            <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700">
                                {{ $item->permintaan_count }} Laporan
                            </span>
                        </td>
                        @if ($canManage)
                        <td class="px-6 py-4">
                            <div class="flex items-center justify-center gap-2">
                                <button
                                    id="btn-edit-{{ $item->id }}"
                                    data-id="{{ $item->id }}"
                                    data-nama="{{ $item->nama_level }}"
                                    data-jam="{{ $item->batas_waktu_jam }}"
                                    onclick="openModalEdit(this)"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 border border-blue-200 text-blue-700 text-xs font-semibold transition cursor-pointer"
                                    title="Edit Level Urgensi"
                                >
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                    Edit
                                </button>

                                <button
                                    id="btn-hapus-{{ $item->id }}"
                                    data-id="{{ $item->id }}"
                                    data-nama="{{ $item->nama_level }}"
                                    data-jam="{{ $item->batas_waktu_jam }}"
                                    data-count="{{ $item->permintaan_count }}"
                                    onclick="confirmHapus(this)"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-red-50 hover:bg-red-100 border border-red-200 text-red-700 text-xs font-semibold transition cursor-pointer"
                                    title="Hapus Level Urgensi"
                                >
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                    Hapus
                                </button>
                            </div>
                        </td>
                        @endif
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </div>
</div>

@if ($canManage)

<div id="modal-tambah" role="dialog" aria-modal="true" class="fixed inset-0 z-50 flex items-center justify-center p-4 hidden">
    <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" onclick="closeModalTambah()"></div>
    <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-md border border-slate-200 overflow-hidden">
        <div class="bg-teal-700 px-6 py-4 text-white flex items-center justify-between">
            <div>
                <h2 class="text-base font-bold">Tambah Level Urgensi Baru</h2>
                <p class="text-xs text-teal-100 mt-0.5">Master Klasifikasi Kedaruratan MedStock</p>
            </div>
            <button onclick="closeModalTambah()" class="p-1.5 rounded-lg hover:bg-teal-600 text-teal-100 hover:text-white transition cursor-pointer" aria-label="Tutup modal">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form id="form-tambah-urgensi" action="{{ route('urgensi.store') }}" method="POST" class="p-6 space-y-4">
            @csrf
            <div>
                <label for="tambah-nama_level" class="block text-xs font-semibold text-slate-700 uppercase mb-1.5">
                    Nama Level Urgensi <span class="text-red-500">*</span>
                </label>
                <input
                    type="text"
                    id="tambah-nama_level"
                    name="nama_level"
                    maxlength="50"
                    required
                    value="{{ old('_method') !== 'PUT' ? old('nama_level') : '' }}"
                    oninput="updateTambahPreview()"
                    placeholder="Contoh: Kritis / Gawat Darurat"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500 focus:bg-white transition"
                    autocomplete="off"
                >
            </div>

            <div>
                <label for="tambah-batas_waktu_jam" class="block text-xs font-semibold text-slate-700 uppercase mb-1.5">
                    Batas Waktu Respon (Jam) <span class="text-red-500">*</span>
                </label>
                <input
                    type="number"
                    id="tambah-batas_waktu_jam"
                    name="batas_waktu_jam"
                    min="1"
                    required
                    value="{{ old('_method') !== 'PUT' ? old('batas_waktu_jam', 2) : 2 }}"
                    oninput="updateTambahPreview()"
                    placeholder="Contoh: 2"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500 focus:bg-white transition"
                >
                <p class="text-xs text-slate-400 mt-1">
                    Maksimal batas waktu dalam jam untuk pencocokan dan penanganan obat.
                </p>
            </div>

            <div id="tambah-preview-wrap" class="hidden p-3 bg-slate-50 rounded-xl border border-slate-200">
                <span class="text-xs font-medium text-slate-500 block mb-1.5">Preview Tampilan Badge:</span>
                <span id="tambah-preview-badge" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold border"></span>
            </div>

            <div class="flex items-center justify-end gap-3 pt-2 border-t border-slate-100">
                <button type="button" onclick="closeModalTambah()" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 text-sm font-medium hover:bg-slate-50 transition cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="inline-flex items-center gap-2 px-5 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold shadow-sm transition cursor-pointer">
                    Simpan Level
                </button>
            </div>
        </form>
    </div>
</div>

<div id="modal-edit" role="dialog" aria-modal="true" class="fixed inset-0 z-50 flex items-center justify-center p-4 hidden">
    <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" onclick="closeModalEdit()"></div>
    <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-md border border-slate-200 overflow-hidden">
        <div class="bg-teal-700 px-6 py-4 text-white flex items-center justify-between">
            <div>
                <h2 class="text-base font-bold">Edit Level Urgensi</h2>
                <p id="edit-modal-subtitle" class="text-xs text-teal-100 mt-0.5"></p>
            </div>
            <button onclick="closeModalEdit()" class="p-1.5 rounded-lg hover:bg-teal-600 text-teal-100 hover:text-white transition cursor-pointer" aria-label="Tutup modal">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form id="form-edit-urgensi" method="POST" class="p-6 space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label for="edit-nama_level" class="block text-xs font-semibold text-slate-700 uppercase mb-1.5">
                    Nama Level Urgensi <span class="text-red-500">*</span>
                </label>
                <input
                    type="text"
                    id="edit-nama_level"
                    name="nama_level"
                    maxlength="50"
                    required
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 focus:bg-white transition"
                    autocomplete="off"
                >
            </div>

            <div>
                <label for="edit-batas_waktu_jam" class="block text-xs font-semibold text-slate-700 uppercase mb-1.5">
                    Batas Waktu Respon (Jam) <span class="text-red-500">*</span>
                </label>
                <input
                    type="number"
                    id="edit-batas_waktu_jam"
                    name="batas_waktu_jam"
                    min="1"
                    required
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 focus:bg-white transition"
                >
            </div>

            <div class="flex items-center justify-end gap-3 pt-2 border-t border-slate-100">
                <button type="button" onclick="closeModalEdit()" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 text-sm font-medium hover:bg-slate-50 transition cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="inline-flex items-center gap-2 px-5 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold shadow-sm transition cursor-pointer">
                    Perbarui Level
                </button>
            </div>
        </form>
    </div>
</div>

<div id="modal-hapus" role="dialog" aria-modal="true" class="fixed inset-0 z-50 flex items-center justify-center p-4 hidden">
    <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" onclick="closeModalHapus()"></div>
    <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-sm border border-slate-200">
        <div class="p-6 text-center">
            <div class="w-12 h-12 rounded-full bg-rose-100 text-rose-600 flex items-center justify-center mx-auto mb-3">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                </svg>
            </div>
            <h2 class="text-base font-bold text-slate-900">Hapus Level Urgensi?</h2>
            <p class="text-xs text-slate-500 mt-1.5 leading-relaxed">
                Anda akan menghapus tingkat urgensi <strong id="hapus-nama-urgensi" class="text-slate-800"></strong> (<span id="hapus-jam-urgensi"></span> Jam).
            </p>
            <div id="hapus-warning-referensi" class="hidden mt-3 p-2.5 bg-amber-50 border border-amber-200 rounded-xl text-left text-xs text-amber-800"></div>
        </div>

        <form id="form-hapus-urgensi" method="POST" class="px-6 pb-6">
            @csrf
            @method('DELETE')
            <div class="flex gap-3">
                <button type="button" onclick="closeModalHapus()" class="flex-1 px-4 py-2 rounded-xl border border-slate-200 text-slate-600 text-xs font-semibold hover:bg-slate-50 transition cursor-pointer">
                    Batal
                </button>
                <button type="submit" id="btn-submit-hapus" class="flex-1 px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold shadow-sm transition disabled:opacity-50 cursor-pointer">
                    Ya, Hapus
                </button>
            </div>
        </form>
    </div>
</div>

@endif

@if ($errors->any())
<script>
    document.addEventListener('DOMContentLoaded', function () {
        @if (old('_method') !== 'PUT')
            openModalTambah();
        @endif
        showFlashMessage('error', @js($errors->first()));
    });
</script>
@endif

<script>
    const urgensiBaseUrl = @json(route('urgensi.index'));

    function filterUrgensiTable() {
        const q = (document.getElementById('search-urgensi').value || '').toLowerCase();
        document.querySelectorAll('.urgensi-row').forEach(function (row) {
            const name = row.dataset.name || '';
            row.style.display = name.includes(q) ? '' : 'none';
        });
    }

    function getBadgeStyle(jam) {
        const hours = Number(jam || 0);
        if (hours <= 2) return { badge: 'bg-rose-50 text-rose-700 border-rose-200', dot: 'bg-rose-500' };
        if (hours <= 6) return { badge: 'bg-amber-50 text-amber-700 border-amber-200', dot: 'bg-amber-500' };
        if (hours <= 24) return { badge: 'bg-teal-50 text-teal-700 border-teal-200', dot: 'bg-teal-500' };
        return { badge: 'bg-slate-100 text-slate-700 border-slate-200', dot: 'bg-slate-400' };
    }

    function updateTambahPreview() {
        const nama = document.getElementById('tambah-nama_level').value.trim();
        const jam = document.getElementById('tambah-batas_waktu_jam').value || 0;
        const wrap = document.getElementById('tambah-preview-wrap');
        const badge = document.getElementById('tambah-preview-badge');

        if (!nama) {
            wrap.classList.add('hidden');
            return;
        }

        const style = getBadgeStyle(jam);
        badge.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold border ' + style.badge;
        badge.innerHTML = '<span class="w-2 h-2 rounded-full ' + style.dot + '"></span>';
        badge.appendChild(document.createTextNode(nama + ' (Batas: ' + jam + ' Jam)'));
        wrap.classList.remove('hidden');
    }

    function openModalTambah() {
        document.getElementById('modal-tambah').classList.remove('hidden');
        document.body.style.overflow = 'hidden';
        updateTambahPreview();
        setTimeout(() => document.getElementById('tambah-nama_level').focus(), 50);
    }

    function closeModalTambah() {
        document.getElementById('modal-tambah').classList.add('hidden');
        document.body.style.overflow = '';
    }

    function openModalEdit(el) {
        const id = el.dataset.id;
        document.getElementById('edit-modal-subtitle').textContent = 'ID Urgensi: #' + id;
        document.getElementById('edit-nama_level').value = el.dataset.nama;
        document.getElementById('edit-batas_waktu_jam').value = el.dataset.jam;
        document.getElementById('form-edit-urgensi').action = urgensiBaseUrl + '/' + encodeURIComponent(id);
        document.getElementById('modal-edit').classList.remove('hidden');
        document.body.style.overflow = 'hidden';
        setTimeout(() => document.getElementById('edit-nama_level').focus(), 50);
    }

    function closeModalEdit() {
        document.getElementById('modal-edit').classList.add('hidden');
        document.body.style.overflow = '';
    }

    function confirmHapus(el) {
        const id = el.dataset.id;
        const count = Number(el.dataset.count || 0);
        document.getElementById('hapus-nama-urgensi').textContent = "'" + el.dataset.nama + "'";
        document.getElementById('hapus-jam-urgensi').textContent = el.dataset.jam;
        document.getElementById('form-hapus-urgensi').action = urgensiBaseUrl + '/' + encodeURIComponent(id);

        const warning = document.getElementById('hapus-warning-referensi');
        const submitBtn = document.getElementById('btn-submit-hapus');
        if (count > 0) {
            warning.textContent = 'Perhatian: Level ini masih digunakan oleh ' + count + ' dokumen permintaan darurat dan tidak dapat dihapus.';
            warning.classList.remove('hidden');
            submitBtn.disabled = true;
        } else {
            warning.classList.add('hidden');
            submitBtn.disabled = false;
        }

        document.getElementById('modal-hapus').classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    function closeModalHapus() {
        document.getElementById('modal-hapus').classList.add('hidden');
        document.body.style.overflow = '';
    }

    function showFlashMessage(type, message) {
        const cls = type === 'success'
            ? 'bg-emerald-50 border-emerald-200 text-emerald-800'
            : 'bg-red-50 border-red-200 text-red-800';
        const div = document.createElement('div');
        div.className = 'mb-6 p-4 rounded-xl ' + cls + ' border text-sm flex items-center justify-between';

        const span = document.createElement('span');
        span.textContent = message;
        div.appendChild(span);

        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'ml-4 font-bold text-lg leading-none opacity-70 hover:opacity-100';
        btn.textContent = '\u00D7';
        btn.addEventListener('click', function () { div.remove(); });
        div.appendChild(btn);

        const main = document.querySelector('main') || document.body;
        main.prepend(div);
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeModalTambah();
            closeModalEdit();
            closeModalHapus();
        }
    });
</script>
@endsection
