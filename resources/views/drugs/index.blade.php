@extends('layouts.dashboard')

@section('title', 'Manajemen Data Obat - MedStock.id')

@section('dashboard_content')
@php
    $selectedCategory = request('category_id')
        ? $categories->firstWhere('id', (int) request('category_id'))
        : null;
    $withCompositionCount = $drugs->filter(fn ($item) => filled($item->composition))->count();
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
</div>
@endsection
