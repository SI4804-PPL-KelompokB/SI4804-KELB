@extends('layouts.dashboard')

@section('title', ($drug->exists ? 'Ubah Data Obat' : 'Tambah Data Obat') . ' - MedStock.id')

@section('dashboard_content')
@php
    $selectedCategoryId = old('category_id', $drug->category_id ?? ($category?->id));
    $backParams = $selectedCategoryId ? ['category_id' => $selectedCategoryId] : [];
@endphp

<div class="max-w-3xl mx-auto space-y-6">
    <!-- Header Card -->
    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
        <div class="flex items-center gap-2 text-xs text-slate-500 mb-1">
            <a href="{{ route('dashboard') }}" class="hover:text-teal-600 transition">Dashboard</a>
            <span>/</span>
            <a href="{{ route('drugs.index') }}" class="hover:text-teal-600 transition">Data Obat</a>
            <span>/</span>
            <span class="font-semibold text-slate-700">{{ $drug->exists ? 'Ubah Obat' : 'Tambah Obat' }}</span>
        </div>
        <h1 class="text-xl font-bold text-slate-900">
            {{ $drug->exists ? 'Ubah Data Obat' : 'Tambah Data Obat Baru' }}
        </h1>
        <p class="text-sm text-slate-500 mt-0.5">
            Lengkapi informasi kategori, nama obat, dan komposisi aktif untuk keperluan katalog darurat.
        </p>
    </div>

    <!-- Form Card -->
    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
        @if ($errors->any())
            <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-xs">
                <p class="font-semibold mb-1.5">Periksa kembali isian formulir berikut:</p>
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST"
              action="{{ $drug->exists ? route('drugs.update', $drug) : route('drugs.store') }}"
              class="space-y-5">
            @csrf
            @if ($drug->exists)
                @method('PUT')
            @endif

            <div>
                <label for="category_id" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Kategori Obat <span class="text-red-600">*</span>
                </label>
                <select id="category_id"
                        name="category_id"
                        required
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-800 bg-white focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                    <option value="">-- Pilih Kategori Obat --</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" @selected((string) $selectedCategoryId === (string) $cat->id)>
                            {{ $cat->name }}
                        </option>
                    @endforeach
                </select>
                @error('category_id')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="name" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Nama Obat <span class="text-red-600">*</span>
                </label>
                <input id="name"
                       type="text"
                       name="name"
                       value="{{ old('name', $drug->name) }}"
                       required
                       maxlength="150"
                       placeholder="Contoh: Epinephrine 1 mg/mL Inj"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                @error('name')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="composition" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Komposisi (Opsional)
                </label>
                <textarea id="composition"
                          name="composition"
                          rows="4"
                          maxlength="1000"
                          placeholder="Contoh: Epinephrine bitartrate setara Epinephrine 1 mg per ampul"
                          class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">{{ old('composition', $drug->composition) }}</textarea>
                @error('composition')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="pt-2 flex items-center justify-end gap-2.5 border-t border-slate-100">
                <a href="{{ route('drugs.index', $backParams) }}"
                   class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition">
                    Batal
                </a>
                <button type="submit"
                        class="inline-flex items-center justify-center px-5 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold shadow-sm transition cursor-pointer">
                    {{ $drug->exists ? 'Simpan Perubahan' : 'Simpan Obat' }}
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
