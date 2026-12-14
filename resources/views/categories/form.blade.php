
@extends('layouts.dashboard')

@section('title', ($category->exists ? 'Edit Kategori Obat' : 'Tambah Kategori Obat') . ' - MedStock.id')

@section('dashboard_content')
<div class="space-y-6">

    {{-- PAGE HEADER --}}
    <div class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200/80 shadow-xs relative overflow-hidden">
        <div class="absolute inset-y-0 right-0 w-64 bg-gradient-to-l from-teal-50 to-transparent pointer-events-none"></div>

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 relative">
            <div>
                <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-teal-600 mb-1">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                    </svg>
                    <span>PBI-04</span>
                    <span class="text-slate-300">&bull;</span>
                    <span class="text-slate-500 normal-case font-medium">Master Kategori Obat</span>
                </div>

                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                    {{ $category->exists ? 'Edit Kategori Obat' : 'Tambah Kategori Obat' }}
                </h1>

                <p class="text-sm text-slate-500 mt-1">
                    {{ $category->exists
                        ? 'Perbarui nama kategori klasifikasi obat yang dipilih.'
                        : 'Tambahkan kategori baru untuk klasifikasi data obat.' }}
                </p>
            </div>

            <div class="shrink-0">
                <a
                    href="{{ route('categories.index') }}"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-sm font-semibold transition"
                >
                    &larr; Kembali ke Daftar
                </a>
            </div>
        </div>
    </div>

    {{-- FORM CARD --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6 sm:p-8 max-w-2xl">

        {{-- VALIDATION ERRORS --}}
        @if($errors->any())
            <div class="mb-5 p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm space-y-1">
                @foreach($errors->all() as $e)
                    <div>{{ $e }}</div>
                @endforeach
            </div>
        @endif

        <form
            method="POST"
            action="{{ $category->exists ? route('categories.update', $category) : route('categories.store') }}"
            class="space-y-5"
        >
            @csrf

            @if($category->exists)
                @method('PUT')
            @endif

            <div>
                <label for="name" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Nama Kategori <span class="text-red-500">*</span>
                </label>

                <input
                    type="text"
                    id="name"
                    name="name"
                    value="{{ old('name', $category->name) }}"
                    maxlength="100"
                    placeholder="Contoh: Antibiotik, Analgesik, Vitamin"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500 focus:bg-white transition"
                    required
                    autocomplete="off"
                >
            </div>

            <div class="flex items-center justify-end gap-3 pt-2">
                <a
                    href="{{ route('categories.index') }}"
                    class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 text-sm font-medium hover:bg-slate-50 transition"
                >
                    Batal
                </a>

                <button
                    type="submit"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold shadow-sm transition cursor-pointer"
                >
                    Simpan
                </button>
            </div>
        </form>
    </div>

</div>
@endsection
