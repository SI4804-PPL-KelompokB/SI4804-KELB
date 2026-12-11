@extends('layouts.dashboard')

@section('title', ($category->exists ? 'Ubah Kategori' : 'Tambah Kategori') . ' - MedStock.id')

@section('dashboard_content')
<div class="space-y-6">
    <p><a href="{{ route('admin.dashboard') }}">&larr; Kembali ke dashboard</a></p>
    <h2>{{ $category->exists ? 'Ubah Kategori' : 'Tambah Kategori' }}</h2>
    @if($errors->any())<div class="err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
    <form method="POST" action="{{ $category->exists ? route('categories.update', $category) : route('categories.store') }}">
        @csrf
        @if($category->exists) @method('PUT') @endif
        <label>Nama kategori</label>
        <input name="name" value="{{ old('name', $category->name) }}" required>
        <p><button class="btn">Simpan</button> <a class="btn btn-gray" href="{{ route('categories.index') }}">Batal</a></p>
    </form>
</div>
@endsection
