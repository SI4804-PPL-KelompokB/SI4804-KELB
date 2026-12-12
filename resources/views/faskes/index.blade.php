@extends('layouts.dashboard')

@section('title', 'Manajemen Fasilitas Kesehatan - MedStock.id')

@section('dashboard_content')
<div class="space-y-6">

    {{-- ===== PAGE HEADER ===== --}}
    <div class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200/80 shadow-xs relative overflow-hidden">
        {{-- Decorative background accent --}}
        <div class="absolute inset-y-0 right-0 w-64 bg-gradient-to-l from-teal-50 to-transparent pointer-events-none"></div>

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 relative">
            <div>
                <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-teal-600 mb-1">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                    </svg>
                    <span>PBI-02</span>
                    <span class="text-slate-300">•</span>
                    <span class="text-slate-500 normal-case font-medium">Manajemen Profil Fasilitas Kesehatan</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                    Profil Fasilitas Kesehatan
                </h1>
                <p class="text-sm text-slate-500 mt-1">
                    Kelola direktori puskesmas, klinik, dan rumah sakit.
                </p>
            </div>

            @if ($canManage)
            {{-- Tombol Tambah Faskes (hanya admin & dinkes) --}}
            <div class="shrink-0">
                <button
                    id="btn-open-modal-tambah"
                    onclick="openModalTambah()"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold shadow-sm hover:shadow-md transition-all cursor-pointer"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                    </svg>
                    Tambah Faskes
                </button>
            </div>
            @endif
        </div>
    </div>

    {{-- ===== STATS SUMMARY ===== --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="bg-white rounded-xl p-5 border border-slate-200/80 shadow-xs flex items-center gap-4">
            <div class="w-11 h-11 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
            </div>
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Total Faskes</p>
                <p class="text-2xl font-extrabold text-slate-900">{{ $totalFaskes }}</p>
            </div>
        </div>
        <div class="bg-white rounded-xl p-5 border border-slate-200/80 shadow-xs flex items-center gap-4">
            <div class="w-11 h-11 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
            </div>
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Jumlah Wilayah</p>
                <p class="text-2xl font-extrabold text-slate-900">{{ $wilayah->count() }}</p>
            </div>
        </div>
    </div>

    {{-- ===== FLASH MESSAGES ===== --}}
    @if (session('success'))
    <div id="flash-success" class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-center justify-between">
        <span>{{ session('success') }}</span>
        <button type="button" onclick="this.parentElement.remove()" class="ml-4 font-bold text-lg leading-none opacity-70 hover:opacity-100">&times;</button>
    </div>
    @endif

    @if (session('error'))
    <div id="flash-error" class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm flex items-center justify-between">
        <span>{{ session('error') }}</span>
        <button type="button" onclick="this.parentElement.remove()" class="ml-4 font-bold text-lg leading-none opacity-70 hover:opacity-100">&times;</button>
    </div>
    @endif

    {{-- ===== TABEL DAFTAR FASKES ===== --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-4">
            <h2 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                <span>Daftar Fasilitas Kesehatan</span>
                <span class="text-xs font-normal text-slate-400">({{ $faskes->total() }} faskes{{ $hasFilter ? ' sesuai filter' : ' terdaftar' }})</span>
            </h2>
            @if ($canManage)
            <span class="text-[11px] text-slate-400 font-medium">
                Anda memiliki akses kelola penuh
            </span>
            @else
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-slate-100 text-slate-500 border border-slate-200 text-[11px] font-medium">
                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                Hanya Lihat
            </span>
            @endif
        </div>


        {{-- Filter: cari nama, jenis, wilayah --}}
        <form method="GET" action="{{ route('faskes.index') }}" id="form-filter-faskes"
              class="px-6 py-4 border-b border-slate-100 grid grid-cols-1 sm:grid-cols-4 gap-3">
            <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Cari nama faskes..."
                   class="sm:col-span-2 w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500 focus:bg-white transition">
            <select name="jenis" onchange="this.form.submit()"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500 focus:bg-white transition">
                <option value="">Semua Jenis</option>
                @foreach (\App\Models\Faskes::JENIS as $j)
                <option value="{{ $j }}" @selected($filters['jenis'] === $j)>{{ $j }}</option>
                @endforeach
            </select>
            <div class="flex gap-2">
                <select name="wilayah_id" onchange="this.form.submit()"
                        class="flex-1 min-w-0 px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500 focus:bg-white transition">
                    <option value="">Semua Wilayah</option>
                    @foreach ($wilayah as $w)
                    <option value="{{ $w->id }}" @selected($filters['wilayah_id'] === (string) $w->id)>{{ $w->nama_wilayah }}</option>
                    @endforeach
                </select>
                @if ($hasFilter)
                <a href="{{ route('faskes.index') }}" class="inline-flex items-center px-3 rounded-xl border border-slate-200 text-slate-500 text-xs font-medium hover:bg-slate-50 transition" title="Reset filter">Reset</a>
                @endif
            </div>
        </form>

        @if ($faskes->isEmpty() && ! $hasFilter)
        {{-- Empty State --}}
        <div class="flex flex-col items-center justify-center py-20 px-6 text-center">
            <div class="w-16 h-16 rounded-2xl bg-slate-100 flex items-center justify-center mb-4">
                <svg class="w-8 h-8 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
            </div>
            <h3 class="text-sm font-bold text-slate-700">Belum ada data fasilitas kesehatan</h3>
            <p class="text-xs text-slate-400 mt-1 max-w-xs">
                {{ $canManage ? 'Mulai tambahkan fasilitas kesehatan pertama.' : 'Hubungi Admin atau Dinkes untuk menambahkan faskes.' }}
            </p>
            @if ($canManage)
            <button
                onclick="openModalTambah()"
                class="mt-4 inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold transition cursor-pointer"
            >
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                </svg>
                Tambah Faskes Pertama
            </button>
            @endif
        </div>
        @else
        {{-- Data Table --}}
        <div class="overflow-x-auto">
            <table class="w-full text-sm" id="tabel-faskes">
                <thead>
                    <tr class="bg-slate-50/70 border-b border-slate-100">
                        <th class="text-left px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider text-slate-400 w-12">No</th>
                        <th class="text-left px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">Nama Faskes</th>
                        <th class="text-left px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">Wilayah</th>
                        <th class="text-left px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">Alamat</th>
                        <th class="text-left px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">Kontak</th>
                        @if ($canManage)
                        <th class="text-center px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($faskes as $index => $item)
                    <tr class="hover:bg-slate-50/50 transition-colors group" id="row-faskes-{{ $item->id }}">
                        <td class="px-6 py-4 text-xs text-slate-400 font-mono">{{ $faskes->firstItem() + $index }}</td>
                        <td class="px-6 py-4">
                            @php
                                $jenisColor = match($item->jenis) {
                                    'Rumah Sakit'   => 'bg-red-50 text-red-700 border-red-200',
                                    'Puskesmas'     => 'bg-teal-50 text-teal-700 border-teal-200',
                                    'Klinik'        => 'bg-purple-50 text-purple-700 border-purple-200',
                                    'Gudang Farmasi'=> 'bg-amber-50 text-amber-700 border-amber-200',
                                    default         => 'bg-slate-100 text-slate-600 border-slate-200',
                                };
                            @endphp
                            <div class="flex items-center gap-2.5">
                                <div class="w-8 h-8 rounded-lg bg-teal-50 text-teal-600 flex items-center justify-center shrink-0 font-bold text-xs">
                                    {{ strtoupper(substr($item->nama_faskes, 0, 2)) }}
                                </div>
                                <div>
                                    <span class="font-semibold text-slate-800 block">{{ $item->nama_faskes }}</span>
                                    <span class="inline-flex items-center mt-0.5 px-2 py-0.5 rounded-full text-[11px] font-semibold border {{ $jenisColor }}">{{ $item->jenis }}</span>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-sm text-slate-600">
                            {{ $item->wilayah?->nama_wilayah ?? '—' }}
                        </td>
                        <td class="px-6 py-4 text-sm text-slate-500 max-w-xs">
                            <span class="line-clamp-2">{{ $item->alamat ?? '—' }}</span>
                        </td>
                        <td class="px-6 py-4 text-sm text-slate-500 font-mono">
                            {{ $item->telepon ?? '—' }}
                        </td>
                        @if ($canManage)
                        <td class="px-6 py-4">
                            <div class="flex items-center justify-center gap-2">
                                {{-- Tombol Edit --}}
                                <button
                                    data-id="{{ $item->id }}"
                                    data-nama="{{ $item->nama_faskes }}"
                                    data-jenis="{{ $item->jenis }}"
                                    data-alamat="{{ $item->alamat ?? '' }}"
                                    data-kota="{{ $item->kota ?? '' }}"
                                    data-telepon="{{ $item->telepon ?? '' }}"
                                    data-wilayah="{{ $item->wilayah_id ?? '' }}"
                                    data-latitude="{{ $item->latitude ?? '' }}"
                                    data-longitude="{{ $item->longitude ?? '' }}"
                                    onclick="openModalEdit(this)"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-teal-50 hover:bg-teal-100 border border-teal-200 text-teal-700 text-xs font-semibold transition cursor-pointer"
                                    title="Edit faskes"
                                >
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                    Edit
                                </button>

                                {{-- Tombol Hapus --}}
                                <button
                                    data-id="{{ $item->id }}"
                                    data-nama="{{ $item->nama_faskes }}"
                                    onclick="confirmHapus(this)"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-red-50 hover:bg-red-100 border border-red-200 text-red-700 text-xs font-semibold transition cursor-pointer"
                                    title="Hapus faskes"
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
            @if ($faskes->isEmpty())
            <p class="text-center text-sm text-slate-400 py-12">Tidak ada faskes yang cocok dengan filter.</p>
            @endif
        </div>
        @if ($faskes->hasPages())
        <div class="px-6 py-4 border-t border-slate-100">
            {{ $faskes->links() }}
        </div>
        @endif
        @endif
    </div>

</div>

{{-- ============================================================ --}}
{{-- MODAL & FORM SECTION (hanya untuk admin & dinkes)            --}}
{{-- ============================================================ --}}
@if ($canManage)

{{-- ===== MODAL TAMBAH FASKES ===== --}}
<div
    id="modal-tambah"
    role="dialog"
    aria-modal="true"
    aria-labelledby="modal-tambah-title"
    class="fixed inset-0 z-50 flex items-center justify-center p-4 hidden"
>
    <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" onclick="closeModalTambah()"></div>

    <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-lg border border-slate-200 animate-fade-in max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between px-6 pt-6 pb-4 border-b border-slate-100 sticky top-0 bg-white z-10">
            <div>
                <h2 id="modal-tambah-title" class="text-base font-bold text-slate-900">Tambah Fasilitas Kesehatan</h2>
                <p class="text-xs text-slate-500 mt-0.5">Isi data faskes yang akan didaftarkan.</p>
            </div>
            <button onclick="closeModalTambah()" class="p-1.5 rounded-lg hover:bg-slate-100 text-slate-500 hover:text-slate-800 transition cursor-pointer" aria-label="Tutup modal">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form id="form-tambah-faskes" action="{{ route('faskes.store') }}" method="POST" class="px-6 py-5 space-y-4">
            @csrf

            {{-- Nama Faskes --}}
            <div>
                <label for="tambah-nama_faskes" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Nama Faskes <span class="text-red-500">*</span>
                </label>
                <input
                    type="text"
                    id="tambah-nama_faskes"
                    name="nama_faskes"
                    value="{{ old('nama_faskes') }}"
                    placeholder="Contoh: Puskesmas Sukamaju"
                    maxlength="255"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 focus:bg-white transition"
                    autocomplete="off"
                >
                @error('nama_faskes')
                <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Jenis Faskes --}}
            <div>
                <label for="tambah-jenis" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Jenis Faskes <span class="text-red-500">*</span>
                </label>
                <select
                    id="tambah-jenis"
                    name="jenis"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 focus:bg-white transition"
                >
                    <option value="">-- Pilih Jenis --</option>
                    @foreach (\App\Models\Faskes::JENIS as $j)
                    <option value="{{ $j }}" {{ old('jenis') === $j ? 'selected' : '' }}>{{ $j }}</option>
                    @endforeach
                </select>
                @error('jenis')
                <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Wilayah --}}
            <div>
                <label for="tambah-wilayah_id" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Wilayah <span class="text-slate-400 font-normal">(opsional)</span>
                </label>
                <select
                    id="tambah-wilayah_id"
                    name="wilayah_id"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 focus:bg-white transition"
                >
                    <option value="">-- Pilih Wilayah --</option>
                    @foreach ($wilayah as $w)
                    <option value="{{ $w->id }}" {{ old('wilayah_id') == $w->id ? 'selected' : '' }}>{{ $w->nama_wilayah }}</option>
                    @endforeach
                </select>
                @error('wilayah_id')
                <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Alamat --}}
            <div>
                <label for="tambah-alamat" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Alamat <span class="text-slate-400 font-normal">(opsional)</span>
                </label>
                <textarea
                    id="tambah-alamat"
                    name="alamat"
                    rows="2"
                    maxlength="1000"
                    placeholder="Jl. Contoh No. 123, Kelurahan, Kecamatan"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 focus:bg-white transition resize-none"
                >{{ old('alamat') }}</textarea>
                @error('alamat')
                <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Kota & Telepon (2 kolom) --}}
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="tambah-kota" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Kota <span class="text-slate-400 font-normal">(opsional)</span>
                    </label>
                    <input
                        type="text"
                        id="tambah-kota"
                        name="kota"
                        value="{{ old('kota', 'Kota Bandung') }}"
                        maxlength="255"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 focus:bg-white transition"
                    >
                    @error('kota')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="tambah-telepon" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Telepon <span class="text-slate-400 font-normal">(opsional)</span>
                    </label>
                    <input
                        type="text"
                        id="tambah-telepon"
                        name="telepon"
                        value="{{ old('telepon') }}"
                        maxlength="30"
                        placeholder="022-xxxxxxx"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 focus:bg-white transition"
                    >
                    @error('telepon')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Koordinat (opsional, dilipat) --}}
            <details class="rounded-xl border border-slate-200 bg-slate-50/50 px-4 py-3" @if ($errors->has('latitude') || $errors->has('longitude')) open @endif>
                <summary class="text-xs font-semibold text-slate-700 cursor-pointer select-none">
                    Koordinat lokasi <span class="text-slate-400 font-normal">(opsional)</span>
                </summary>
                <div class="grid grid-cols-2 gap-4 mt-3">
                    <div>
                        <label for="tambah-latitude" class="block text-xs font-semibold text-slate-700 mb-1.5">Latitude</label>
                        <input type="text" inputmode="decimal" id="tambah-latitude" name="latitude" value="{{ old('latitude') }}" placeholder="-6.9175"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-500 transition">
                        @error('latitude')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="tambah-longitude" class="block text-xs font-semibold text-slate-700 mb-1.5">Longitude</label>
                        <input type="text" inputmode="decimal" id="tambah-longitude" name="longitude" value="{{ old('longitude') }}" placeholder="107.6191"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-500 transition">
                        @error('longitude')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
                <p class="text-[11px] text-slate-400 mt-2">Isi keduanya bila diketahui. Contoh Kota Bandung: -6.9175, 107.6191.</p>
            </details>

            {{-- Actions --}}
            <div class="flex items-center justify-end gap-3 pt-2">
                <button
                    type="button"
                    onclick="closeModalTambah()"
                    class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 text-sm font-medium hover:bg-slate-50 transition cursor-pointer"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    class="inline-flex items-center gap-2 px-5 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold shadow-sm transition cursor-pointer"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    Simpan Faskes
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ===== MODAL EDIT FASKES ===== --}}
<div
    id="modal-edit"
    role="dialog"
    aria-modal="true"
    aria-labelledby="modal-edit-title"
    class="fixed inset-0 z-50 flex items-center justify-center p-4 hidden"
>
    <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" onclick="closeModalEdit()"></div>

    <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-lg border border-slate-200 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between px-6 pt-6 pb-4 border-b border-slate-100 sticky top-0 bg-white z-10">
            <div>
                <h2 id="modal-edit-title" class="text-base font-bold text-slate-900">Edit Fasilitas Kesehatan</h2>
                <p class="text-xs text-slate-500 mt-0.5">Perbarui informasi faskes yang dipilih.</p>
            </div>
            <button onclick="closeModalEdit()" class="p-1.5 rounded-lg hover:bg-slate-100 text-slate-500 hover:text-slate-800 transition cursor-pointer" aria-label="Tutup modal">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        {{-- Action URL diset via JS --}}
        <form id="form-edit-faskes" method="POST" class="px-6 py-5 space-y-4">
            @csrf
            @method('PUT')

            {{-- Nama Faskes --}}
            <div>
                <label for="edit-nama_faskes" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Nama Faskes <span class="text-red-500">*</span>
                </label>
                <input
                    type="text"
                    id="edit-nama_faskes"
                    name="nama_faskes"
                    maxlength="255"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 focus:bg-white transition"
                    autocomplete="off"
                >
            </div>

            {{-- Jenis Faskes --}}
            <div>
                <label for="edit-jenis" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Jenis Faskes <span class="text-red-500">*</span>
                </label>
                <select
                    id="edit-jenis"
                    name="jenis"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 focus:bg-white transition"
                >
                    @foreach (\App\Models\Faskes::JENIS as $j)
                    <option value="{{ $j }}">{{ $j }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Wilayah --}}
            <div>
                <label for="edit-wilayah_id" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Wilayah <span class="text-slate-400 font-normal">(opsional)</span>
                </label>
                <select
                    id="edit-wilayah_id"
                    name="wilayah_id"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 focus:bg-white transition"
                >
                    <option value="">-- Pilih Wilayah --</option>
                    @foreach ($wilayah as $w)
                    <option value="{{ $w->id }}">{{ $w->nama_wilayah }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Alamat --}}
            <div>
                <label for="edit-alamat" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Alamat <span class="text-slate-400 font-normal">(opsional)</span>
                </label>
                <textarea
                    id="edit-alamat"
                    name="alamat"
                    rows="2"
                    maxlength="1000"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 focus:bg-white transition resize-none"
                ></textarea>
            </div>

            {{-- Kota & Telepon --}}
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="edit-kota" class="block text-xs font-semibold text-slate-700 mb-1.5">Kota</label>
                    <input type="text" id="edit-kota" name="kota" maxlength="255"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 focus:bg-white transition">
                </div>
                <div>
                    <label for="edit-telepon" class="block text-xs font-semibold text-slate-700 mb-1.5">Telepon</label>
                    <input type="text" id="edit-telepon" name="telepon" maxlength="30"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 focus:bg-white transition">
                </div>
            </div>

            {{-- Koordinat (opsional, dilipat) --}}
            <details class="rounded-xl border border-slate-200 bg-slate-50/50 px-4 py-3" @if ($errors->has('latitude') || $errors->has('longitude')) open @endif>
                <summary class="text-xs font-semibold text-slate-700 cursor-pointer select-none">
                    Koordinat lokasi <span class="text-slate-400 font-normal">(opsional)</span>
                </summary>
                <div class="grid grid-cols-2 gap-4 mt-3">
                    <div>
                        <label for="edit-latitude" class="block text-xs font-semibold text-slate-700 mb-1.5">Latitude</label>
                        <input type="text" inputmode="decimal" id="edit-latitude" name="latitude" value="" placeholder="-6.9175"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-500 transition">
                        @error('latitude')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="edit-longitude" class="block text-xs font-semibold text-slate-700 mb-1.5">Longitude</label>
                        <input type="text" inputmode="decimal" id="edit-longitude" name="longitude" value="" placeholder="107.6191"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-500 transition">
                        @error('longitude')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
                <p class="text-[11px] text-slate-400 mt-2">Isi keduanya bila diketahui. Contoh Kota Bandung: -6.9175, 107.6191.</p>
            </details>

            {{-- Actions --}}
            <div class="flex items-center justify-end gap-3 pt-2">
                <button
                    type="button"
                    onclick="closeModalEdit()"
                    class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 text-sm font-medium hover:bg-slate-50 transition cursor-pointer"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    class="inline-flex items-center gap-2 px-5 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold shadow-sm transition cursor-pointer"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ===== MODAL KONFIRMASI HAPUS ===== --}}
<div
    id="modal-hapus"
    role="dialog"
    aria-modal="true"
    aria-labelledby="modal-hapus-title"
    class="fixed inset-0 z-50 flex items-center justify-center p-4 hidden"
>
    <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" onclick="closeModalHapus()"></div>

    <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-sm border border-slate-200">
        <div class="p-6 text-center">
            <div class="w-14 h-14 rounded-full bg-red-50 flex items-center justify-center mx-auto mb-4">
                <svg class="w-7 h-7 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                </svg>
            </div>
            <h2 id="modal-hapus-title" class="text-base font-bold text-slate-900">Konfirmasi Penghapusan</h2>
            <p class="text-sm text-slate-500 mt-2 leading-relaxed">
                Apakah Anda yakin ingin menghapus faskes
                <strong id="hapus-nama-faskes" class="text-slate-800"></strong>?
                Tindakan ini tidak dapat dibatalkan.
            </p>
        </div>

        <form id="form-hapus-faskes" method="POST" class="px-6 pb-6">
            @csrf
            @method('DELETE')
            <div class="flex gap-3">
                <button
                    type="button"
                    onclick="closeModalHapus()"
                    class="flex-1 px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 text-sm font-semibold hover:bg-slate-50 transition cursor-pointer"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    class="flex-1 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white text-sm font-semibold shadow-sm transition cursor-pointer"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                    Ya, Hapus
                </button>
            </div>
        </form>
    </div>
</div>

@endif {{-- end @if ($canManage) --}}

{{-- ===== VALIDASI ERROR DARI SERVER (setelah form submit) ===== --}}
@if ($errors->any())
<script>
    document.addEventListener('DOMContentLoaded', function () {
        @if (old('_method') === 'PUT')
            showFlashMessage('error', 'Terjadi kesalahan validasi. Silakan periksa kembali data yang diisi.');
        @else
            openModalTambah();
        @endif
    });
</script>
@endif

{{-- ===== JAVASCRIPT: MODAL & INTERAKSI ===== --}}
<script>
    const faskesBaseUrl = @json(route('faskes.index'));

    // ── Tambah Modal ──────────────────────────────────────────────
    function openModalTambah() {
        document.getElementById('modal-tambah').classList.remove('hidden');
        document.body.style.overflow = 'hidden';
        setTimeout(() => document.getElementById('tambah-nama_faskes').focus(), 50);
    }

    function closeModalTambah() {
        document.getElementById('modal-tambah').classList.add('hidden');
        document.body.style.overflow = '';
        document.getElementById('form-tambah-faskes').reset();
    }

    // ── Edit Modal ────────────────────────────────────────────────
    function openModalEdit(el) {
        const id       = el.dataset.id;
        const nama     = el.dataset.nama;
        const jenis    = el.dataset.jenis;
        const alamat   = el.dataset.alamat;
        const kota     = el.dataset.kota;
        const telepon  = el.dataset.telepon;
        const wilayah  = el.dataset.wilayah;
        const latitude  = el.dataset.latitude || '';
        const longitude = el.dataset.longitude || '';

        document.getElementById('edit-nama_faskes').value = nama;
        document.getElementById('edit-alamat').value      = alamat;
        document.getElementById('edit-kota').value        = kota;
        document.getElementById('edit-telepon').value     = telepon;
        document.getElementById('edit-latitude').value    = latitude;
        document.getElementById('edit-longitude').value   = longitude;

        const jenisSelect = document.getElementById('edit-jenis');
        for (let opt of jenisSelect.options) {
            opt.selected = (opt.value === jenis);
        }

        const wilayahSelect = document.getElementById('edit-wilayah_id');
        for (let opt of wilayahSelect.options) {
            opt.selected = (opt.value === wilayah);
        }

        document.getElementById('form-edit-faskes').action = faskesBaseUrl + '/' + encodeURIComponent(id);
        document.getElementById('modal-edit').classList.remove('hidden');
        document.body.style.overflow = 'hidden';
        setTimeout(() => document.getElementById('edit-nama_faskes').focus(), 50);
    }

    function closeModalEdit() {
        document.getElementById('modal-edit').classList.add('hidden');
        document.body.style.overflow = '';
    }

    // ── Hapus Modal ───────────────────────────────────────────────
    function confirmHapus(el) {
        const id   = el.dataset.id;
        const nama = el.dataset.nama;
        document.getElementById('hapus-nama-faskes').textContent = '"' + nama + '"';
        document.getElementById('form-hapus-faskes').action = faskesBaseUrl + '/' + encodeURIComponent(id);
        document.getElementById('modal-hapus').classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    function closeModalHapus() {
        document.getElementById('modal-hapus').classList.add('hidden');
        document.body.style.overflow = '';
    }

    // ── Flash message helper ───────────────────────────────────────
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

    // ── Keyboard ESC tutup modal ──────────────────────────────────
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeModalTambah();
            closeModalEdit();
            closeModalHapus();
        }
    });
</script>
@endsection
