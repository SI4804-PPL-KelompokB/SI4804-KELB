@extends('layouts.crud')
@section('title', request('category_id')
    ? $categories->firstWhere('id', request('category_id'))?->name
    : 'Data Obat Darurat')
@section('back_url', route('categories.index'))
@section('content')
<form method="GET" style="display:flex;gap:8px;margin-bottom:14px">
    <input name="q" value="{{ request('q') }}" placeholder="Cari nama obat">
    <button class="btn btn-gray">Cari</button>
</form>

@if(request('category_id'))
    <p><a class="btn" href="{{ route('drugs.create', ['category_id' => request('category_id')]) }}">+ Tambah obat</a></p>
@endif

<table>
    <tr><th>Nama</th><th>Kategori</th><th>Komposisi</th></tr>
    @forelse($drugs as $d)
    <tr>
        <td>{{ $d->name }}</td>
        <td>{{ $d->category->name }}</td>
        <td>{{ $d->composition ?? '-' }}</td>
        <td>
            <a class="btn btn-gray" href="{{ route('drugs.edit', $d) }}">Ubah</a>
            <form method="POST" action="{{ route('drugs.destroy', $d) }}" style="display:inline"
                  onsubmit="return confirm('Hapus obat ini?')">
                @csrf @method('DELETE')
                <button class="btn btn-red">Hapus</button>
            </form>
        </td>
    </tr>
    @empty
    <tr><td colspan="4">Belum ada data obat.</td></tr>
    @endforelse
</table>
@endsection