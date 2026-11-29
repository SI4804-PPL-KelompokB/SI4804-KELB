@extends('layouts.crud')
@section('title', $stock->exists ? 'Ubah Stok' : 'Tambah Stok')
@section('back_url', route('stocks.index'))
@section('content')
<form method="POST" action="{{ $stock->exists ? route('stocks.update', $stock) : route('stocks.store') }}">
    @csrf
    @if($stock->exists) @method('PUT') @endif

    <label>Obat</label>
    <select name="drug_id" required>
        <option value="">Pilih obat</option>
        @foreach($drugs as $d)
            <option value="{{ $d->id }}" @selected(old('drug_id', $stock->drug_id) == $d->id)>
                {{ $d->name }} ({{ $d->category->name }})
            </option>
        @endforeach
    </select>

    <label>Jumlah</label>
    <input type="number" name="quantity" min="0" value="{{ old('quantity', $stock->quantity) }}" required>

    <label>Tanggal kedaluwarsa</label>
    <input type="date" name="expiry_date" value="{{ old('expiry_date', optional($stock->expiry_date)->format('Y-m-d')) }}" required>

    <p><button class="btn">Simpan</button> <a class="btn btn-gray" href="{{ route('stocks.index') }}">Batal</a></p>
</form>
@endsection