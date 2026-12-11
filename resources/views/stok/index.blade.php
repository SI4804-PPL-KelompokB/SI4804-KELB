@extends('layouts.dashboard')

@section('title', 'Stok Obat Internal - MedStock.id')

@section('dashboard_content')
<div class="space-y-6">

    {{-- ===== PAGE HEADER ===== --}}
    <div class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200/80 shadow-xs relative overflow-hidden">
        <div class="absolute inset-y-0 right-0 w-64 bg-gradient-to-l from-teal-50 to-transparent pointer-events-none"></div>

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 relative">
            <div>
                <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-teal-600 mb-1">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                    </svg>
                    <span>PBI-06</span>
                    <span class="text-slate-300">&bull;</span>
                    <span class="text-slate-500 normal-case font-medium">Pengelolaan Inventaris / Stok Obat Internal (F7)</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                    Inventaris Stok Obat
                </h1>
                <p class="text-sm text-slate-500 mt-1">
                    {{ $isOwnerRole ? 'Kelola ketersediaan stok obat, nomor batch, dan pemantauan tanggal kedaluwarsa di fasilitas Anda.' : 'Pantau rekapitulasi ketersediaan stok obat internal di seluruh fasilitas kesehatan terdaftar.' }}
                </p>
            </div>

            @if ($canManage)
            <div class="shrink-0">
                <button
                    type="button"
                    id="btn-open-modal-tambah"
                    onclick="openModalTambah()"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold shadow-sm hover:shadow-md transition-all cursor-pointer"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Input Stok Baru</span>
                </button>
            </div>
            @endif
        </div>
    </div>

    {{-- ===== STATS SUMMARY CARDS ===== --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <a href="{{ route('stok.index') }}" class="bg-white rounded-xl p-5 border {{ $status === 'all' ? 'border-teal-500 ring-2 ring-teal-500/10' : 'border-slate-200/80 hover:border-slate-300' }} shadow-xs flex items-center gap-4 transition">
            <div class="w-11 h-11 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                </svg>
            </div>
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Total Batch</p>
                <p class="text-2xl font-extrabold text-slate-900 mt-0.5">{{ $totalBatch }}</p>
            </div>
        </a>

        <div class="bg-white rounded-xl p-5 border border-slate-200/80 shadow-xs flex items-center gap-4">
            <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Total Unit</p>
                <p class="text-2xl font-extrabold text-slate-900 mt-0.5">{{ number_format($totalUnit) }}</p>
            </div>
        </div>

        <a href="{{ route('stok.index', ['status' => 'mendekati_kadaluwarsa']) }}" class="bg-white rounded-xl p-5 border {{ $status === 'mendekati_kadaluwarsa' ? 'border-amber-500 ring-2 ring-amber-500/10' : 'border-slate-200/80 hover:border-slate-300' }} shadow-xs flex items-center gap-4 transition">
            <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Hampir Kedaluwarsa</p>
                <p class="text-2xl font-extrabold text-slate-900 mt-0.5">{{ $nearExpiredCount }}</p>
            </div>
        </a>

        <a href="{{ route('stok.index', ['status' => 'kadaluwarsa']) }}" class="bg-white rounded-xl p-5 border {{ $status === 'kadaluwarsa' ? 'border-rose-500 ring-2 ring-rose-500/10' : 'border-slate-200/80 hover:border-slate-300' }} shadow-xs flex items-center gap-4 transition">
            <div class="w-11 h-11 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                </svg>
            </div>
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Kedaluwarsa</p>
                <p class="text-2xl font-extrabold text-slate-900 mt-0.5">{{ $expiredCount }}</p>
            </div>
        </a>
    </div>

    {{-- ===== TABLE & FILTERS ===== --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-100 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-2">
                @foreach ([
                    'all' => 'Semua',
                    'aman' => 'Aman (> 90 hari)',
                    'mendekati_kadaluwarsa' => 'Hampir Kedaluwarsa',
                    'kadaluwarsa' => 'Kedaluwarsa',
                    'habis' => 'Stok Habis',
                ] as $key => $label)
                    <a
                        href="{{ route('stok.index', ['status' => $key, 'search' => $search, 'faskes_id' => $faskesIdFilter]) }}"
                        class="px-3 py-1.5 rounded-xl text-xs font-bold transition {{ $status === $key ? 'bg-teal-50 text-teal-700 border border-teal-200' : 'text-slate-600 hover:bg-slate-50 border border-transparent' }}"
                    >
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            <form action="{{ route('stok.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
                <input type="hidden" name="status" value="{{ $status }}">

                @if (!$isOwnerRole && $faskesList->isNotEmpty())
                    <select
                        name="faskes_id"
                        onchange="this.form.submit()"
                        class="px-3 py-2 text-xs rounded-xl border border-slate-200 bg-white text-slate-700 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500"
                    >
                        <option value="">Semua Fasilitas</option>
                        @foreach ($faskesList as $f)
                            <option value="{{ $f->id }}" {{ (string) $faskesIdFilter === (string) $f->id ? 'selected' : '' }}>
                                {{ $f->nama_faskes }}
                            </option>
                        @endforeach
                    </select>
                @endif

                <div class="relative">
                    <input
                        type="text"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Cari nama obat atau no. batch..."
                        class="w-full sm:w-60 pl-9 pr-4 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 text-slate-800"
                    >
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                </div>
            </form>
        </div>

        @if ($stok->isEmpty())
            <div class="py-16 px-4 text-center">
                <div class="w-16 h-16 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                    </svg>
                </div>
                <h3 class="text-base font-bold text-slate-800">Belum ada data stok obat</h3>
                <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">
                    {{ !empty($search) ? "Tidak ditemukan stok yang cocok dengan kata kunci \"{$search}\"." : 'Silakan tambahkan catatan stok obat internal untuk mulai memantau ketersediaan dan tanggal kedaluwarsa.' }}
                </p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50/80 border-b border-slate-200/80 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="px-6 py-3.5">Obat &amp; Komposisi</th>
                            @if (!$isOwnerRole)
                                <th class="px-6 py-3.5">Fasilitas</th>
                            @endif
                            <th class="px-6 py-3.5">No. Batch</th>
                            <th class="px-6 py-3.5">Sisa Jumlah</th>
                            <th class="px-6 py-3.5">Tgl. Kedaluwarsa</th>
                            <th class="px-6 py-3.5">Status</th>
                            @if ($canManage)
                                <th class="px-6 py-3.5 text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs sm:text-sm">
                        @foreach ($stok as $item)
                            @php
                                $badgeClass = match ($item->status_kadaluwarsa) {
                                    'kadaluwarsa' => 'bg-rose-50 text-rose-700 border-rose-200',
                                    'mendekati_kadaluwarsa' => 'bg-amber-50 text-amber-700 border-amber-200',
                                    default => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                };
                                $badgeLabel = match ($item->status_kadaluwarsa) {
                                    'kadaluwarsa' => 'Kadaluwarsa',
                                    'mendekati_kadaluwarsa' => "Segera ED ({$item->sisa_hari_kadaluwarsa} hari)",
                                    default => 'Aman',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="px-6 py-4">
                                    <p class="font-bold text-slate-900">{{ $item->obat?->nama_obat ?? '-' }}</p>
                                    <p class="text-[11px] text-slate-500">
                                        {{ $item->obat?->kategori?->name ?? 'Umum' }}
                                        @if ($item->obat?->komposisi)
                                            &bull; {{ $item->obat->komposisi }}
                                        @endif
                                    </p>
                                </td>
                                @if (!$isOwnerRole)
                                    <td class="px-6 py-4 text-xs text-slate-700 font-medium">
                                        {{ $item->faskes?->nama_faskes ?? '-' }}
                                    </td>
                                @endif
                                <td class="px-6 py-4 font-mono text-xs text-slate-700">
                                    {{ $item->no_batch }}
                                </td>
                                <td class="px-6 py-4">
                                    <span class="font-extrabold {{ $item->jumlah <= 0 ? 'text-rose-600' : 'text-slate-900' }}">
                                        {{ number_format($item->jumlah) }}
                                    </span>
                                    <span class="text-xs text-slate-500">{{ $item->obat?->satuan ?? 'Unit' }}</span>
                                </td>
                                <td class="px-6 py-4 text-xs font-mono text-slate-700">
                                    {{ $item->tgl_kadaluwarsa?->translatedFormat('d M Y') }}
                                </td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $badgeClass }}">
                                        {{ $badgeLabel }}
                                    </span>
                                </td>
                                @if ($canManage)
                                    <td class="px-6 py-4 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button
                                                type="button"
                                                onclick='openModalEdit(@json($item))'
                                                class="px-3 py-1.5 rounded-lg border border-amber-200 bg-amber-50 hover:bg-amber-100 text-amber-800 text-xs font-semibold transition cursor-pointer"
                                            >
                                                Edit
                                            </button>
                                            <form action="{{ route('stok.destroy', $item->id) }}" method="POST" class="inline" onsubmit="return confirm('Yakin ingin menghapus rekaman stok batch {{ $item->no_batch }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button
                                                    type="submit"
                                                    class="px-3 py-1.5 rounded-lg border border-red-200 bg-red-50 hover:bg-red-100 text-red-700 text-xs font-semibold transition cursor-pointer"
                                                >
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($stok->hasPages())
                <div class="p-4 border-t border-slate-100 bg-slate-50/50">
                    {{ $stok->links() }}
                </div>
            @endif
        @endif
    </div>
</div>

@if ($canManage)
{{-- ===== MODAL TAMBAH STOK ===== --}}
<div id="modalTambah" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto">
    <div class="bg-white rounded-2xl max-w-md w-full shadow-2xl border border-slate-200 overflow-hidden my-8">
        <div class="px-6 py-4 bg-gradient-to-r from-teal-600 to-emerald-600 text-white flex items-center justify-between">
            <div>
                <h3 class="text-sm font-bold tracking-tight">Input Stok Obat Baru</h3>
                <p class="text-[11px] text-teal-100">Catat batch stok baru milik fasilitas Anda</p>
            </div>
            <button type="button" onclick="closeModalTambah()" class="text-white/80 hover:text-white text-xl font-bold cursor-pointer">&times;</button>
        </div>

        <form action="{{ route('stok.store') }}" method="POST" class="p-6 space-y-4">
            @csrf

            <div>
                <label for="tambah_obat_id" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Nama Obat <span class="text-red-500">*</span>
                </label>
                <select
                    id="tambah_obat_id"
                    name="obat_id"
                    required
                    class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 bg-white text-slate-800"
                >
                    <option value="">-- Pilih Obat --</option>
                    @foreach ($obatList as $obat)
                        <option value="{{ $obat->id }}" {{ old('obat_id') == $obat->id ? 'selected' : '' }}>
                            {{ $obat->nama_obat }} ({{ $obat->satuan }})
                        </option>
                    @endforeach
                </select>
                @error('obat_id')
                    <p class="mt-1 text-xs text-red-600 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="tambah_no_batch" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Nomor Batch <span class="text-red-500">*</span>
                    </label>
                    <input
                        type="text"
                        id="tambah_no_batch"
                        name="no_batch"
                        value="{{ old('no_batch') }}"
                        required
                        maxlength="50"
                        placeholder="Misal: EPI-2026-09"
                        class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 text-slate-800"
                    >
                    @error('no_batch')
                        <p class="mt-1 text-xs text-red-600 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="tambah_jumlah" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Jumlah Unit <span class="text-red-500">*</span>
                    </label>
                    <input
                        type="number"
                        id="tambah_jumlah"
                        name="jumlah"
                        value="{{ old('jumlah', 1) }}"
                        required
                        min="1"
                        class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 text-slate-800"
                    >
                    @error('jumlah')
                        <p class="mt-1 text-xs text-red-600 font-medium">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label for="tambah_tgl_kadaluwarsa" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Tanggal Kedaluwarsa <span class="text-red-500">*</span>
                </label>
                <input
                    type="date"
                    id="tambah_tgl_kadaluwarsa"
                    name="tgl_kadaluwarsa"
                    value="{{ old('tgl_kadaluwarsa') }}"
                    required
                    class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 text-slate-800"
                >
                @error('tgl_kadaluwarsa')
                    <p class="mt-1 text-xs text-red-600 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <div class="pt-2 flex items-center justify-end gap-2.5 border-t border-slate-100">
                <button type="button" onclick="closeModalTambah()" class="px-4 py-2 text-xs font-semibold text-slate-600 rounded-xl border border-slate-200 hover:bg-slate-50 cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2 text-xs font-semibold text-white bg-teal-600 hover:bg-teal-700 rounded-xl shadow-xs cursor-pointer">
                    Simpan Stok
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ===== MODAL EDIT STOK ===== --}}
<div id="modalEdit" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto">
    <div class="bg-white rounded-2xl max-w-md w-full shadow-2xl border border-slate-200 overflow-hidden my-8">
        <div class="px-6 py-4 bg-gradient-to-r from-amber-500 to-orange-500 text-white flex items-center justify-between">
            <div>
                <h3 class="text-sm font-bold tracking-tight">Perbarui Sisa &amp; Kedaluwarsa Stok</h3>
                <p id="edit_obat_label" class="text-[11px] text-amber-100">-</p>
            </div>
            <button type="button" onclick="closeModalEdit()" class="text-white/80 hover:text-white text-xl font-bold cursor-pointer">&times;</button>
        </div>

        <form id="formEditStok" action="" method="POST" class="p-6 space-y-4">
            @csrf
            @method('PUT')

            <input type="hidden" id="edit_obat_id" name="obat_id">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="edit_no_batch" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Nomor Batch <span class="text-red-500">*</span>
                    </label>
                    <input
                        type="text"
                        id="edit_no_batch"
                        name="no_batch"
                        required
                        maxlength="50"
                        class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-amber-500/20 focus:border-amber-500 text-slate-800"
                    >
                </div>

                <div>
                    <label for="edit_jumlah" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Sisa Jumlah <span class="text-red-500">*</span>
                    </label>
                    <input
                        type="number"
                        id="edit_jumlah"
                        name="jumlah"
                        required
                        min="0"
                        class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-amber-500/20 focus:border-amber-500 text-slate-800"
                    >
                </div>
            </div>

            <div>
                <label for="edit_tgl_kadaluwarsa" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Tanggal Kedaluwarsa <span class="text-red-500">*</span>
                </label>
                <input
                    type="date"
                    id="edit_tgl_kadaluwarsa"
                    name="tgl_kadaluwarsa"
                    required
                    class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-amber-500/20 focus:border-amber-500 text-slate-800"
                >
            </div>

            <div class="pt-2 flex items-center justify-end gap-2.5 border-t border-slate-100">
                <button type="button" onclick="closeModalEdit()" class="px-4 py-2 text-xs font-semibold text-slate-600 rounded-xl border border-slate-200 hover:bg-slate-50 cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2 text-xs font-semibold text-white bg-amber-600 hover:bg-amber-700 rounded-xl shadow-xs cursor-pointer">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endif

@push('scripts')
<script>
    function openModalTambah() {
        const modal = document.getElementById('modalTambah');
        if (modal) modal.classList.remove('hidden');
    }

    function closeModalTambah() {
        const modal = document.getElementById('modalTambah');
        if (modal) modal.classList.add('hidden');
    }

    function openModalEdit(item) {
        const form = document.getElementById('formEditStok');
        if (!form) return;

        form.action = `/stok/${item.id}`;
        document.getElementById('edit_obat_id').value = item.obat_id;
        document.getElementById('edit_obat_label').innerText = item.obat ? item.obat.nama_obat : 'Stok Obat';
        document.getElementById('edit_no_batch').value = item.no_batch || '';
        document.getElementById('edit_jumlah').value = item.jumlah ?? 0;
        document.getElementById('edit_tgl_kadaluwarsa').value = item.tgl_kadaluwarsa ? String(item.tgl_kadaluwarsa).slice(0, 10) : '';

        document.getElementById('modalEdit').classList.remove('hidden');
    }

    function closeModalEdit() {
        const modal = document.getElementById('modalEdit');
        if (modal) modal.classList.add('hidden');
    }

    window.addEventListener('click', function (e) {
        const modalTambah = document.getElementById('modalTambah');
        const modalEdit = document.getElementById('modalEdit');
        if (modalTambah && e.target === modalTambah) closeModalTambah();
        if (modalEdit && e.target === modalEdit) closeModalEdit();
    });
</script>
@endpush
@endsection
