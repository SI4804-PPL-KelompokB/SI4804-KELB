@extends('layouts.crud')
@section('title', ($drug->exists ? 'Ubah Obat' : 'Tambah Obat') . ': ' . $category->name)
@section('back_url', route('drugs.index', ['category_id' => $category->id]))
@section('content')
<form method="POST" action="{{ $drug->exists ? route('drugs.update', $drug) : route('drugs.store') }}">
    @csrf
    @if($drug->exists) @method('PUT') @endif

    <input type="hidden" name="category_id" value="{{ $category->id }}">

    <label>Nama obat</label>
    <input name="name" value="{{ old('name', $drug->name) }}" required>

    <label>Komposisi</label>
    <textarea name="composition" rows="3">{{ old('composition', $drug->composition) }}</textarea>

    <p>
        <button class="btn">Simpan</button>
        <a class="btn btn-gray" href="{{ route('drugs.index', ['category_id' => $category->id]) }}">Batal</a>
    </p>
</form>
@endsection