@extends('layouts.dashboard')

@section('title', ($category->exists ? 'Ubah Kategori' : 'Tambah Kategori') . ' - MedStock.id')

@section('dashboard_content')
<div class="max-w-lg mx-auto space-y-6">
    <div class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200/80 shadow-xs">
        <div class="mb-6">
            <a href="{{ route('categories.index') }}" class="text-xs font-semibold text-teal-600 hover:underline">&larr; Kembali ke Kategori Obat</a>
            <h1 class="text-xl font-extrabold text-slate-900 mt-2">
                {{ $category->exists ? 'Ubah Kategori Obat' : 'Tambah Kategori Obat' }}
            </h1>
        </div>

        @if($errors->any())
            <div class="mb-4 p-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs space-y-1">
                @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
            </div>
        @endif

        <form method="POST" action="{{ $category->exists ? route('categories.update', $category) : route('categories.store') }}" class="space-y-4">
            @csrf
            @if($category->exists) @method('PUT') @endif

            <div>
                <label for="name" class="block text-xs font-semibold text-slate-700 mb-1.5">Nama kategori <span class="text-red-500">*</span></label>
                <input id="name" name="name" value="{{ old('name', $category->name) }}" required maxlength="100"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:bg-white">
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <a class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 text-sm font-medium hover:bg-slate-50" href="{{ route('categories.index') }}">Batal</a>
                <button class="px-5 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold cursor-pointer">Simpan</button>
            </div>
        </form>
    </div>
</div>
@endsection
