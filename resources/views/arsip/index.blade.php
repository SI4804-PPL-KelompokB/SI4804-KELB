@extends('layouts.dashboard')

@section('title', 'Arsip Laporan Dinkes - MedStock.id')

@section('dashboard_content')
<div class="space-y-6">

    {{-- ===== PAGE HEADER ===== --}}
    <div class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200/80 shadow-xs relative overflow-hidden">
        <div class="absolute inset-y-0 right-0 w-64 bg-gradient-to-l from-teal-50 to-transparent pointer-events-none"></div>

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 relative">
            <div>
                <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-teal-600 mb-1">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/>
                    </svg>
                    <span>PBI-19</span>
                    <span class="text-slate-300">&bull;</span>
                    <span class="text-slate-500 normal-case font-medium">Manajemen Arsip Laporan Dinkes (F20)</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                    Arsip Laporan Bulanan
                </h1>
                <p class="text-sm text-slate-500 mt-1">
                    Simpan rekapitulasi laporan bulanan distribusi obat darurat, tinjau ringkasan statistik, perbarui judul arsip, atau unduh berkas CSV.
                </p>
            </div>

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
                    <span>Simpan Rekap Bulanan</span>
                </button>
            </div>
        </div>
    </div>

    {{-- ===== STATS SUMMARY CARDS ===== --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="bg-white rounded-xl p-5 border border-slate-200/80 shadow-xs flex items-center gap-4">
            <div class="w-11 h-11 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/>
                </svg>
            </div>
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Total Arsip Tersimpan</p>
                <p class="text-2xl font-extrabold text-slate-900 mt-0.5">{{ $totalArsip }}</p>
            </div>
        </div>

        <div class="bg-white rounded-xl p-5 border border-slate-200/80 shadow-xs flex items-center gap-4">
            <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
            </div>
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Arsip Bulan Ini ({{ now()->translatedFormat('M Y') }})</p>
                <p class="text-2xl font-extrabold text-slate-900 mt-0.5">{{ $arsipBulanIni }}</p>
            </div>
        </div>
    </div>

    {{-- ===== TABLE & FILTERS ===== --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <h2 class="text-sm font-bold text-slate-800">Daftar Arsip Laporan Dinkes</h2>

            <form action="{{ route('arsip.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
                <select
                    name="periode"
                    onchange="this.form.submit()"
                    class="px-3 py-2 text-xs rounded-xl border border-slate-200 bg-white text-slate-700 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500"
                >
                    <option value="all" {{ $periode === 'all' ? 'selected' : '' }}>Semua Periode</option>
                    @foreach ($periodeOptions as $opt)
                        <option value="{{ $opt }}" {{ $periode === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                    @endforeach
                </select>

                <div class="relative">
                    <input
                        type="text"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Cari judul atau catatan..."
                        class="w-full sm:w-60 pl-9 pr-4 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 text-slate-800"
                    >
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                </div>

                @if (!empty($search) || ($periode !== 'all' && !empty($periode)))
                    <a
                        href="{{ route('arsip.index') }}"
                        class="px-3 py-2 text-xs text-slate-500 hover:text-slate-800 rounded-xl border border-slate-200 hover:bg-slate-50"
                    >
                        Reset
                    </a>
                @endif
            </form>
        </div>

        @if ($arsip->isEmpty())
            <div class="py-16 px-4 text-center">
                <h3 class="text-base font-bold text-slate-800">Belum ada arsip laporan bulanan</h3>
                <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">
                    Klik tombol "Simpan Rekap Bulanan" untuk membuat arsip rekapitulasi distribusi obat dari database.
                </p>
            </div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach ($arsip as $item)
                    <div class="p-5 sm:p-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4 hover:bg-slate-50/70 transition">
                        <div class="space-y-2 flex-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-bold bg-teal-50 text-teal-700 border border-teal-200">
                                    {{ $item->periode_label }}
                                </span>
                                <span class="text-[11px] text-slate-400 font-mono">
                                    Disimpan: {{ $item->created_at?->translatedFormat('d M Y, H:i') }} WIB
                                </span>
                            </div>

                            <h3 class="text-base font-extrabold text-slate-900 leading-snug">
                                {{ $item->judul }}
                            </h3>

                            @if ($item->catatan)
                                <p class="text-xs text-slate-600 leading-relaxed">{{ $item->catatan }}</p>
                            @endif

                            @if (is_array($item->ringkasan))
                                <div class="flex flex-wrap items-center gap-2 pt-1 text-[11px]">
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-medium">
                                        Permintaan: <strong>{{ $item->ringkasan['total_permintaan'] ?? 0 }}</strong>
                                    </span>
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-medium">
                                        Penawaran: <strong>{{ $item->ringkasan['total_penawaran'] ?? 0 }}</strong>
                                    </span>
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-medium">
                                        Rekomendasi: <strong>{{ $item->ringkasan['total_rekomendasi'] ?? 0 }}</strong>
                                    </span>
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-medium">
                                        Pengiriman: <strong>{{ $item->ringkasan['total_pengiriman'] ?? 0 }}</strong>
                                    </span>
                                </div>
                            @endif

                            <p class="text-[11px] text-slate-400">
                                Oleh: <strong class="text-slate-600">{{ $item->user?->name ?? 'Dinas Kesehatan' }}</strong>
                            </p>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <a
                                href="{{ route('arsip.download', $item->id) }}"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-teal-200 bg-teal-50 hover:bg-teal-100 text-teal-800 text-xs font-semibold transition"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                                </svg>
                                Unduh
                            </a>

                            <button
                                type="button"
                                onclick='openModalEdit(@json($item))'
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-amber-200 bg-amber-50 hover:bg-amber-100 text-amber-800 text-xs font-semibold transition cursor-pointer"
                            >
                                Edit Judul
                            </button>

                            <form action="{{ route('arsip.destroy', $item->id) }}" method="POST" class="inline" onsubmit="return confirm('Yakin ingin menghapus arsip laporan ini?')">
                                @csrf
                                @method('DELETE')
                                <button
                                    type="submit"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-red-200 bg-red-50 hover:bg-red-100 text-red-700 text-xs font-semibold transition cursor-pointer"
                                >
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($arsip->hasPages())
                <div class="p-4 border-t border-slate-100 bg-slate-50/50">
                    {{ $arsip->links() }}
                </div>
            @endif
        @endif
    </div>
</div>

{{-- ===== MODAL SIMPAN REKAP BULANAN ===== --}}
<div id="modalTambah" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto">
    <div class="bg-white rounded-2xl max-w-lg w-full shadow-2xl border border-slate-200 overflow-hidden my-8">
        <div class="px-6 py-4 bg-gradient-to-r from-teal-600 to-emerald-600 text-white flex items-center justify-between">
            <div>
                <h3 class="text-sm font-bold tracking-tight">Simpan Rekapitulasi Laporan Bulanan</h3>
                <p class="text-[11px] text-teal-100">Statistik bulanan dihitung otomatis dari database MedStock.id</p>
            </div>
            <button type="button" onclick="closeModalTambah()" class="text-white/80 hover:text-white text-xl font-bold cursor-pointer">&times;</button>
        </div>

        <form action="{{ route('arsip.store') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
            @csrf

            <div>
                <label for="tambah_judul" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Judul Arsip Laporan <span class="text-red-500">*</span>
                </label>
                <input
                    type="text"
                    id="tambah_judul"
                    name="judul"
                    value="{{ old('judul') }}"
                    required
                    maxlength="200"
                    placeholder="Contoh: Rekapitulasi Distribusi Obat Desember 2026"
                    class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 text-slate-800"
                >
            </div>

            <div>
                <label for="tambah_periode" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Periode Bulan <span class="text-red-500">*</span>
                </label>
                <input
                    type="month"
                    id="tambah_periode"
                    name="periode"
                    value="{{ old('periode', now()->format('Y-m')) }}"
                    required
                    class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 text-slate-800"
                >
            </div>

            <div>
                <label for="tambah_catatan" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Catatan / Ringkasan Evaluasi
                </label>
                <textarea
                    id="tambah_catatan"
                    name="catatan"
                    rows="3"
                    maxlength="2000"
                    placeholder="Tambahkan catatan evaluasi distribusi atau kendala stok bulan ini..."
                    class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 text-slate-800"
                >{{ old('catatan') }}</textarea>
            </div>

            <div>
                <label for="tambah_file" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Unggah Lampiran Laporan (Opsional, kosongkan untuk auto-generate CSV)
                </label>
                <input
                    type="file"
                    id="tambah_file"
                    name="file"
                    accept=".pdf,.csv,.xlsx,.xls,.txt"
                    class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-teal-50 file:text-teal-700 hover:file:bg-teal-100"
                >
            </div>

            <div class="pt-2 flex items-center justify-end gap-2.5 border-t border-slate-100">
                <button type="button" onclick="closeModalTambah()" class="px-4 py-2 text-xs font-semibold text-slate-600 rounded-xl border border-slate-200 hover:bg-slate-50 cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2 text-xs font-semibold text-white bg-teal-600 hover:bg-teal-700 rounded-xl shadow-xs cursor-pointer">
                    Simpan Arsip
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ===== MODAL EDIT JUDUL ARSIP ===== --}}
<div id="modalEdit" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto">
    <div class="bg-white rounded-2xl max-w-lg w-full shadow-2xl border border-slate-200 overflow-hidden my-8">
        <div class="px-6 py-4 bg-gradient-to-r from-amber-500 to-orange-500 text-white flex items-center justify-between">
            <div>
                <h3 class="text-sm font-bold tracking-tight">Edit Judul Arsip Laporan</h3>
                <p id="edit_periode_label" class="text-[11px] text-amber-100">-</p>
            </div>
            <button type="button" onclick="closeModalEdit()" class="text-white/80 hover:text-white text-xl font-bold cursor-pointer">&times;</button>
        </div>

        <form id="formEditArsip" action="" method="POST" class="p-6 space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="edit_judul" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Judul Arsip Laporan <span class="text-red-500">*</span>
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

            <div>
                <label for="edit_catatan" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Catatan Evaluasi
                </label>
                <textarea
                    id="edit_catatan"
                    name="catatan"
                    rows="3"
                    maxlength="2000"
                    class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-amber-500/20 focus:border-amber-500 text-slate-800"
                ></textarea>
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

@push('scripts')
<script>
    function openModalTambah() {
        document.getElementById('modalTambah').classList.remove('hidden');
    }

    function closeModalTambah() {
        document.getElementById('modalTambah').classList.add('hidden');
    }

    function openModalEdit(item) {
        const form = document.getElementById('formEditArsip');
        form.action = `/arsip/${item.id}`;
        document.getElementById('edit_judul').value = item.judul || '';
        document.getElementById('edit_catatan').value = item.catatan || '';
        document.getElementById('edit_periode_label').innerText = `Periode: ${item.periode || '-'}`;
        document.getElementById('modalEdit').classList.remove('hidden');
    }

    function closeModalEdit() {
        document.getElementById('modalEdit').classList.add('hidden');
    }

    window.addEventListener('click', function (e) {
        const modalTambah = document.getElementById('modalTambah');
        const modalEdit = document.getElementById('modalEdit');
        if (e.target === modalTambah) closeModalTambah();
        if (e.target === modalEdit) closeModalEdit();
    });
</script>
@endpush
@endsection
