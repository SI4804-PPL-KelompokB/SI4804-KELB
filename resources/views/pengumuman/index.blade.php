@extends('layouts.dashboard')

@section('title', 'Papan Pengumuman Info Darurat - MedStock.id')

@section('dashboard_content')
<div class="space-y-6">

    {{-- ===== PAGE HEADER ===== --}}
    <div class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200/80 shadow-xs relative overflow-hidden">
        <div class="absolute inset-y-0 right-0 w-64 bg-gradient-to-l from-rose-50/80 via-amber-50/40 to-transparent pointer-events-none"></div>

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 relative">
            <div>
                <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-teal-600 mb-1">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/>
                    </svg>
                    <span>PBI-20</span>
                    <span class="text-slate-300">&bull;</span>
                    <span class="text-slate-500 normal-case font-medium">Papan Pengumuman Info Darurat (F21)</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                    Papan Pengumuman Info Darurat
                </h1>
                <p class="text-sm text-slate-500 mt-1">
                    Pusat informasi resmi Dinas Kesehatan terkait krisis stok obat, peringatan darurat, dan koordinasi distribusi.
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
                    <span>Buat Pengumuman</span>
                </button>
            </div>
            @endif
        </div>

        @if (!$canManage)
        <div class="mt-5 p-4 rounded-xl bg-slate-50 border border-slate-200/80 text-xs text-slate-600 flex items-start gap-3 relative">
            <div class="p-2 bg-teal-600 text-white rounded-lg shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div>
                <h4 class="font-bold text-slate-800 text-xs uppercase tracking-wide">Mode Baca (Read-Only)</h4>
                <p class="mt-0.5 text-slate-500">
                    Pengumuman krisis stok obat diterbitkan dan dikelola oleh Dinas Kesehatan (Dinkes). Silakan pantau pengumuman yang disematkan untuk koordinasi stok darurat di fasilitas Anda.
                </p>
            </div>
        </div>
        @endif
    </div>

    {{-- ===== STATS SUMMARY CARDS ===== --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <a href="{{ route('pengumuman.index') }}" class="bg-white rounded-xl p-5 border {{ $kategori === 'all' ? 'border-teal-500 ring-2 ring-teal-500/10' : 'border-slate-200/80 hover:border-slate-300' }} shadow-xs flex items-center gap-4 transition">
            <div class="w-11 h-11 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/>
                </svg>
            </div>
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Total Pengumuman</p>
                <p class="text-2xl font-extrabold text-slate-900 mt-0.5">{{ $totalCount }}</p>
            </div>
        </a>

        <div class="bg-white rounded-xl p-5 border border-slate-200/80 shadow-xs flex items-center gap-4">
            <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z"/>
                </svg>
            </div>
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Disematkan (Prioritas)</p>
                <p class="text-2xl font-extrabold text-slate-900 mt-0.5">{{ $pinnedCount }}</p>
            </div>
        </div>

        <a href="{{ route('pengumuman.index', ['kategori' => 'krisis_stok']) }}" class="bg-white rounded-xl p-5 border {{ $kategori === 'krisis_stok' ? 'border-rose-500 ring-2 ring-rose-500/10' : 'border-slate-200/80 hover:border-slate-300' }} shadow-xs flex items-center gap-4 transition">
            <div class="w-11 h-11 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                </svg>
            </div>
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Info Krisis Stok</p>
                <p class="text-2xl font-extrabold text-slate-900 mt-0.5">{{ $krisisCount }}</p>
            </div>
        </a>
    </div>

    {{-- ===== FILTER & ANNOUNCEMENT BOARD ===== --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        {{-- Toolbar Filter & Search --}}
        <div class="p-4 sm:p-5 border-b border-slate-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('pengumuman.index') }}"
                    class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition {{ $kategori === 'all' ? 'bg-teal-50 text-teal-700 border border-teal-200' : 'text-slate-600 hover:bg-slate-50 border border-transparent' }}"
                >
                    Semua
                </a>
                @foreach (\App\Models\Pengumuman::KATEGORI_LABELS as $key => $label)
                    <a
                        href="{{ route('pengumuman.index', ['kategori' => $key, 'search' => $search]) }}"
                        class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition {{ $kategori === $key ? 'bg-teal-50 text-teal-700 border border-teal-200' : 'text-slate-600 hover:bg-slate-50 border border-transparent' }}"
                    >
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            <form action="{{ route('pengumuman.index') }}" method="GET" class="flex items-center gap-2">
                <input type="hidden" name="kategori" value="{{ $kategori }}">
                <div class="relative">
                    <input
                        type="text"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Cari judul atau isi pengumuman..."
                        class="w-full sm:w-64 pl-9 pr-4 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 text-slate-800"
                    >
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                </div>
                @if (!empty($search) || ($kategori !== 'all' && !empty($kategori)))
                    <a
                        href="{{ route('pengumuman.index') }}"
                        class="px-3 py-2 text-xs text-slate-500 hover:text-slate-800 rounded-xl border border-slate-200 hover:bg-slate-50"
                    >
                        Reset
                    </a>
                @endif
            </form>
        </div>

        {{-- Daftar Pengumuman --}}
        @if ($pengumuman->isEmpty())
            <div class="py-16 px-4 text-center">
                <div class="w-16 h-16 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/>
                    </svg>
                </div>
                <h3 class="text-base font-bold text-slate-800">Belum ada pengumuman info darurat</h3>
                <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">
                    {{ !empty($search) ? "Tidak ditemukan pengumuman untuk kata kunci \"{$search}\"." : 'Saat ini belum ada pengumuman krisis stok obat yang dipublikasikan.' }}
                </p>
                @if ($canManage && empty($search))
                    <button
                        type="button"
                        onclick="openModalTambah()"
                        class="mt-4 inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold transition cursor-pointer"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                        Buat Pengumuman Pertama
                    </button>
                @endif
            </div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach ($pengumuman as $item)
                    @php
                        $badgeStyle = match ($item->kategori_info) {
                            'krisis_stok' => 'bg-rose-50 text-rose-700 border-rose-200',
                            'darurat'     => 'bg-amber-50 text-amber-700 border-amber-200',
                            'distribusi'  => 'bg-sky-50 text-sky-700 border-sky-200',
                            default       => 'bg-slate-100 text-slate-700 border-slate-200',
                        };
                    @endphp
                    <article class="p-5 sm:p-6 transition hover:bg-slate-50/70 {{ $item->is_pinned ? 'bg-amber-50/25 border-l-4 border-l-amber-500' : 'bg-white' }}">
                        <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
                            <div class="space-y-2 flex-1 min-w-0">
                                {{-- Badges --}}
                                <div class="flex flex-wrap items-center gap-2">
                                    @if ($item->is_pinned)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                            <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20">
                                                <path d="M5 4a2 2 0 012-2h6a2 2 0 012 2v14l-5-2.5L5 18V4z"/>
                                            </svg>
                                            Disematkan
                                        </span>
                                    @endif

                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[10px] font-bold border {{ $badgeStyle }}">
                                        {{ $item->kategori_label }}
                                    </span>

                                    <span class="text-[11px] text-slate-400 font-mono">
                                        {{ $item->created_at?->translatedFormat('d M Y, H:i') }} WIB
                                    </span>
                                </div>

                                {{-- Judul --}}
                                <h3
                                    onclick='openModalDetail(@json($item))'
                                    class="text-base sm:text-lg font-extrabold text-slate-900 hover:text-teal-700 cursor-pointer transition leading-snug"
                                >
                                    {{ $item->judul }}
                                </h3>

                                {{-- Preview Isi Teks --}}
                                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed whitespace-pre-line">
                                    {{ Str::limit($item->isi, 260) }}
                                </p>

                                {{-- Author --}}
                                <div class="pt-1 flex items-center gap-2 text-[11px] text-slate-500">
                                    <span class="font-semibold text-slate-700">{{ $item->user?->name ?? 'Dinas Kesehatan' }}</span>
                                    <span>&bull;</span>
                                    <span>{{ $item->user?->jabatan ?? ($item->user?->role_label ?? 'Dinas Kesehatan') }}</span>
                                </div>
                            </div>

                            {{-- Action Buttons --}}
                            <div class="flex items-center gap-2 shrink-0">
                                <button
                                    type="button"
                                    onclick='openModalDetail(@json($item))'
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition cursor-pointer"
                                >
                                    <svg class="w-3.5 h-3.5 text-teal-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                    Baca
                                </button>

                                @if ($canManage)
                                    <button
                                        type="button"
                                        onclick='openModalEdit(@json($item))'
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-amber-200 bg-amber-50 hover:bg-amber-100 text-amber-800 text-xs font-semibold transition cursor-pointer"
                                        title="Edit Isi Pengumuman"
                                    >
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                        </svg>
                                        Edit
                                    </button>

                                    <form action="{{ route('pengumuman.destroy', $item->id) }}" method="POST" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus pengumuman ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-red-200 bg-red-50 hover:bg-red-100 text-red-700 text-xs font-semibold transition cursor-pointer"
                                            title="Hapus Pengumuman"
                                        >
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                            </svg>
                                            Hapus
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            @if ($pengumuman->hasPages())
                <div class="p-4 border-t border-slate-100 bg-slate-50/50">
                    {{ $pengumuman->links() }}
                </div>
            @endif
        @endif
    </div>
</div>

@if ($canManage)
{{-- ===== MODAL 1: TAMBAH PENGUMUMAN ===== --}}
<div id="modalTambah" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto">
    <div class="bg-white rounded-2xl max-w-lg w-full shadow-2xl border border-slate-200 overflow-hidden my-8">
        <div class="px-6 py-4 bg-gradient-to-r from-teal-600 to-emerald-600 text-white flex items-center justify-between">
            <div>
                <h3 class="text-sm font-bold tracking-tight">Buat Pengumuman Info Darurat</h3>
                <p class="text-[11px] text-teal-100">Publikasikan informasi krisis stok obat ke seluruh faskes</p>
            </div>
            <button type="button" onclick="closeModalTambah()" class="text-white/80 hover:text-white text-xl font-bold cursor-pointer">&times;</button>
        </div>

        <form action="{{ route('pengumuman.store') }}" method="POST" class="p-6 space-y-4">
            @csrf

            <div>
                <label for="tambah_judul" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Judul Pengumuman <span class="text-red-500">*</span>
                </label>
                <input
                    type="text"
                    id="tambah_judul"
                    name="judul"
                    value="{{ old('judul') }}"
                    required
                    maxlength="200"
                    placeholder="Contoh: Peringatan Krisis Stok Antivenom Wilayah Bandung Timur"
                    class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 text-slate-800"
                >
                @error('judul')
                    <p class="mt-1 text-xs text-red-600 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="tambah_kategori" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Kategori Informasi
                    </label>
                    <select
                        id="tambah_kategori"
                        name="kategori_info"
                        class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 text-slate-800 bg-white"
                    >
                        @foreach (\App\Models\Pengumuman::KATEGORI_LABELS as $key => $label)
                            <option value="{{ $key }}" {{ old('kategori_info', 'krisis_stok') === $key ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-end pb-2">
                    <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                        <input
                            type="checkbox"
                            name="is_pinned"
                            value="1"
                            {{ old('is_pinned') ? 'checked' : '' }}
                            class="w-4 h-4 rounded border-slate-300 text-teal-600 focus:ring-teal-500"
                        >
                        <span class="text-xs font-semibold text-slate-700">Sematkan di Paling Atas</span>
                    </label>
                </div>
            </div>

            <div>
                <label for="tambah_isi" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Isi Teks Pengumuman <span class="text-red-500">*</span>
                </label>
                <textarea
                    id="tambah_isi"
                    name="isi"
                    rows="5"
                    required
                    maxlength="10000"
                    placeholder="Tuliskan detail informasi krisis stok obat, langkah koordinasi, dan kontak tindak lanjut..."
                    class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 text-slate-800 resize-y"
                >{{ old('isi') }}</textarea>
                @error('isi')
                    <p class="mt-1 text-xs text-red-600 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <div class="pt-2 flex items-center justify-end gap-2.5 border-t border-slate-100">
                <button
                    type="button"
                    onclick="closeModalTambah()"
                    class="px-4 py-2 text-xs font-semibold text-slate-600 hover:text-slate-800 rounded-xl border border-slate-200 hover:bg-slate-50 transition cursor-pointer"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    class="px-5 py-2 text-xs font-semibold text-white bg-teal-600 hover:bg-teal-700 rounded-xl shadow-xs transition cursor-pointer"
                >
                    Publikasikan Pengumuman
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ===== MODAL 2: EDIT ISI PENGUMUMAN ===== --}}
<div id="modalEdit" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto">
    <div class="bg-white rounded-2xl max-w-lg w-full shadow-2xl border border-slate-200 overflow-hidden my-8">
        <div class="px-6 py-4 bg-gradient-to-r from-amber-500 to-orange-500 text-white flex items-center justify-between">
            <div>
                <h3 class="text-sm font-bold tracking-tight">Edit Isi Pengumuman Darurat</h3>
                <p class="text-[11px] text-amber-100">Perbarui teks informasi atau status prioritas pengumuman</p>
            </div>
            <button type="button" onclick="closeModalEdit()" class="text-white/80 hover:text-white text-xl font-bold cursor-pointer">&times;</button>
        </div>

        <form id="formEditPengumuman" action="" method="POST" class="p-6 space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="edit_judul" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Judul Pengumuman <span class="text-red-500">*</span>
                </label>
                <input
                    type="text"
                    id="edit_judul"
                    name="judul"
                    required
                    maxlength="200"
                    class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-amber-500/20 focus:border-amber-500 text-slate-800"
                >
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="edit_kategori" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Kategori Informasi
                    </label>
                    <select
                        id="edit_kategori"
                        name="kategori_info"
                        class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-amber-500/20 focus:border-amber-500 text-slate-800 bg-white"
                    >
                        @foreach (\App\Models\Pengumuman::KATEGORI_LABELS as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-end pb-2">
                    <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                        <input
                            type="checkbox"
                            id="edit_is_pinned"
                            name="is_pinned"
                            value="1"
                            class="w-4 h-4 rounded border-slate-300 text-amber-600 focus:ring-amber-500"
                        >
                        <span class="text-xs font-semibold text-slate-700">Sematkan di Paling Atas</span>
                    </label>
                </div>
            </div>

            <div>
                <label for="edit_isi" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Isi Teks Pengumuman <span class="text-red-500">*</span>
                </label>
                <textarea
                    id="edit_isi"
                    name="isi"
                    rows="5"
                    required
                    maxlength="10000"
                    class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-amber-500/20 focus:border-amber-500 text-slate-800 resize-y"
                ></textarea>
            </div>

            <div class="pt-2 flex items-center justify-end gap-2.5 border-t border-slate-100">
                <button
                    type="button"
                    onclick="closeModalEdit()"
                    class="px-4 py-2 text-xs font-semibold text-slate-600 hover:text-slate-800 rounded-xl border border-slate-200 hover:bg-slate-50 transition cursor-pointer"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    class="px-5 py-2 text-xs font-semibold text-white bg-amber-600 hover:bg-amber-700 rounded-xl shadow-xs transition cursor-pointer"
                >
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endif

{{-- ===== MODAL 3: BACA DETAIL PENGUMUMAN ===== --}}
<div id="modalDetail" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto">
    <div class="bg-white rounded-2xl max-w-xl w-full shadow-2xl border border-slate-200 overflow-hidden my-8">
        <div class="p-6 border-b border-slate-100 bg-slate-50/70 flex items-start justify-between gap-4">
            <div class="space-y-1.5">
                <div class="flex items-center gap-2">
                    <span id="detailKategori" class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-800">
                        Info Darurat
                    </span>
                    <span id="detailPinned" class="hidden inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800">
                        Disematkan
                    </span>
                </div>
                <h3 id="detailJudul" class="text-base sm:text-lg font-extrabold text-slate-900 leading-snug"></h3>
            </div>
            <button type="button" onclick="closeModalDetail()" class="text-slate-400 hover:text-slate-700 text-xl font-bold cursor-pointer">&times;</button>
        </div>

        <div class="px-6 py-3 bg-white border-b border-slate-100 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500">
            <span>Diterbitkan oleh: <strong id="detailPenulis" class="text-slate-800">-</strong></span>
            <span id="detailWaktu" class="font-mono">-</span>
        </div>

        <div class="p-6 bg-slate-50/40">
            <div id="detailIsi" class="text-xs sm:text-sm text-slate-800 leading-relaxed whitespace-pre-line bg-white p-4 rounded-xl border border-slate-200/80 shadow-2xs min-h-[120px]"></div>
        </div>

        <div class="px-6 py-4 bg-white border-t border-slate-100 flex justify-end">
            <button
                type="button"
                onclick="closeModalDetail()"
                class="px-5 py-2 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl transition cursor-pointer"
            >
                Tutup
            </button>
        </div>
    </div>
</div>

@push('scripts')
<script>
    const kategoriLabels = @json(\App\Models\Pengumuman::KATEGORI_LABELS);

    function openModalTambah() {
        const modal = document.getElementById('modalTambah');
        if (modal) modal.classList.remove('hidden');
    }

    function closeModalTambah() {
        const modal = document.getElementById('modalTambah');
        if (modal) modal.classList.add('hidden');
    }

    function openModalEdit(item) {
        const form = document.getElementById('formEditPengumuman');
        if (!form) return;

        form.action = `/pengumuman/${item.id}`;
        document.getElementById('edit_judul').value = item.judul || '';
        document.getElementById('edit_isi').value = item.isi || '';
        document.getElementById('edit_kategori').value = item.kategori_info || 'krisis_stok';
        document.getElementById('edit_is_pinned').checked = Boolean(item.is_pinned);

        document.getElementById('modalEdit').classList.remove('hidden');
    }

    function closeModalEdit() {
        const modal = document.getElementById('modalEdit');
        if (modal) modal.classList.add('hidden');
    }

    function openModalDetail(item) {
        document.getElementById('detailJudul').innerText = item.judul || '-';
        document.getElementById('detailIsi').innerText = item.isi || '-';
        document.getElementById('detailKategori').innerText = kategoriLabels[item.kategori_info] || item.kategori_info || 'Info Darurat';
        document.getElementById('detailPenulis').innerText = item.user ? item.user.name : 'Dinas Kesehatan';

        const pinnedEl = document.getElementById('detailPinned');
        if (item.is_pinned) {
            pinnedEl.classList.remove('hidden');
        } else {
            pinnedEl.classList.add('hidden');
        }

        if (item.created_at) {
            const d = new Date(item.created_at);
            document.getElementById('detailWaktu').innerText = d.toLocaleString('id-ID', {
                day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit'
            }) + ' WIB';
        }

        document.getElementById('modalDetail').classList.remove('hidden');
    }

    function closeModalDetail() {
        document.getElementById('modalDetail').classList.add('hidden');
    }

    window.addEventListener('click', function (e) {
        const modalTambah = document.getElementById('modalTambah');
        const modalEdit = document.getElementById('modalEdit');
        const modalDetail = document.getElementById('modalDetail');
        if (modalTambah && e.target === modalTambah) closeModalTambah();
        if (modalEdit && e.target === modalEdit) closeModalEdit();
        if (modalDetail && e.target === modalDetail) closeModalDetail();
    });
</script>
@endpush
@endsection
