@extends('layouts.dashboard')

@section('title', 'Manajemen Data Obat - MedStock.id')

@section('dashboard_content')
@php
    $selectedCategory = request('category_id')
        ? $categories->firstWhere('id', (int) request('category_id'))
        : null;
    $withCompositionCount = $drugs->filter(fn ($item) => filled($item->composition))->count();
    $hasActiveFilter = request()->filled('q') || request()->filled('category_id');
@endphp

<div class="space-y-6">
    <!-- Page Header Card -->
    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-500 mb-1">
                <a href="{{ route('dashboard') }}" class="hover:text-teal-600 transition">Dashboard</a>
                <span>/</span>
                <span class="font-semibold text-slate-700">Data Obat</span>
                @if ($selectedCategory)
                    <span>/</span>
                    <span class="font-semibold text-teal-700">{{ $selectedCategory->name }}</span>
                @endif
            </div>
            <h1 class="text-xl font-bold text-slate-900">
                {{ $selectedCategory ? 'Data Obat — ' . $selectedCategory->name : 'Manajemen Data Obat' }}
            </h1>
            <p class="text-sm text-slate-500 mt-0.5">
                Kelola daftar obat darurat, kategori, dan komposisi aktif untuk kebutuhan distribusi.
            </p>
        </div>

        <div class="flex items-center gap-2.5 shrink-0">
            <a href="{{ route('categories.index') }}"
               class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition">
                <span>Kategori Obat</span>
            </a>
            <a href="{{ route('drugs.create', $selectedCategory ? ['category_id' => $selectedCategory->id] : []) }}"
               class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold shadow-sm transition">
                <span>+ Tambah Obat</span>
            </a>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Obat</p>
            <p class="text-2xl font-bold text-slate-900 mt-1">{{ $drugs->count() }}</p>
            <p class="text-xs text-slate-500 mt-1">Item obat sesuai filter aktif</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Kategori</p>
            <p class="text-2xl font-bold text-teal-700 mt-1">{{ $categories->count() }}</p>
            <p class="text-xs text-slate-500 mt-1">Master kategori obat tersedia</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Komposisi Tercatat</p>
            <p class="text-2xl font-bold text-emerald-700 mt-1">{{ $withCompositionCount }}</p>
            <p class="text-xs text-slate-500 mt-1">Obat dengan rincian komposisi</p>
        </div>
    </div>

    <!-- Search & Filter Card -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <form method="GET" action="{{ route('drugs.index') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
            <div class="md:col-span-5">
                <label for="q" class="block text-xs font-semibold text-slate-700 mb-1.5">Cari Nama Obat</label>
                <input
                    id="q"
                    type="text"
                    name="q"
                    value="{{ request('q') }}"
                    placeholder="Contoh: Epinephrine, Diazepam, Ringer Laktat..."
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20"
                >
            </div>

            <div class="md:col-span-4">
                <label for="category_id" class="block text-xs font-semibold text-slate-700 mb-1.5">Filter Kategori Obat</label>
                <select
                    id="category_id"
                    name="category_id"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-800 bg-white focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20"
                >
                    <option value="">Semua Kategori Obat</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" @selected((string) request('category_id') === (string) $cat->id)>
                            {{ $cat->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-3 flex items-center gap-2">
                <button
                    type="submit"
                    class="flex-1 inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold transition cursor-pointer"
                >
                    Terapkan Filter
                </button>
                @if ($hasActiveFilter)
                    <a
                        href="{{ route('drugs.index') }}"
                        class="inline-flex items-center justify-center px-3.5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition"
                    >
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    @if ($drugs->isEmpty())
        <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center shadow-sm">
            <p class="text-sm font-semibold text-slate-800">
                {{ $hasActiveFilter ? 'Tidak ada obat yang cocok dengan filter pencarian.' : 'Belum ada data obat terdaftar.' }}
            </p>
            <p class="text-xs text-slate-500 mt-1">
                {{ $hasActiveFilter ? 'Coba ubah kata kunci atau reset filter kategori.' : 'Tambahkan data obat baru untuk mulai mengelola katalog obat darurat.' }}
            </p>
            <div class="mt-4 flex items-center justify-center gap-2">
                @if ($hasActiveFilter)
                    <a href="{{ route('drugs.index') }}"
                       class="inline-flex items-center px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition">
                        Reset Filter
                    </a>
                @endif
                <a href="{{ route('drugs.create', $selectedCategory ? ['category_id' => $selectedCategory->id] : []) }}"
                   class="inline-flex items-center px-4 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold transition">
                    + Tambah Obat
                </a>
            </div>
        </div>
    @else
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200 bg-slate-50/80 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="py-3.5 px-5 w-14">No</th>
                            <th class="py-3.5 px-5">Nama Obat</th>
                            <th class="py-3.5 px-5">Kategori</th>
                            <th class="py-3.5 px-5">Komposisi</th>
                            <th class="py-3.5 px-5 text-right w-40">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @foreach ($drugs as $index => $drug)
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="py-3.5 px-5 text-xs font-medium text-slate-400">
                                    {{ $index + 1 }}
                                </td>
                                <td class="py-3.5 px-5 font-semibold text-slate-900">
                                    {{ $drug->name }}
                                </td>
                                <td class="py-3.5 px-5">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-teal-50 text-teal-700 border border-teal-200">
                                        {{ $drug->category?->name ?? '-' }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-5 text-xs text-slate-600 max-w-md">
                                    @if (filled($drug->composition))
                                        <span>{{ $drug->composition }}</span>
                                    @else
                                        <span class="text-slate-400 italic">Belum dicatat</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-2">
                                        <a href="{{ route('drugs.edit', $drug) }}"
                                           class="inline-flex items-center px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition">
                                            Ubah
                                        </a>
                                        <form method="POST"
                                              action="{{ route('drugs.destroy', $drug) }}"
                                              class="inline"
                                              onsubmit="return confirm('Hapus data obat {{ addslashes($drug->name) }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="inline-flex items-center px-3 py-1.5 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 text-xs font-semibold transition cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
