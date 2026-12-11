@extends('layouts.dashboard')

@section('title', 'Kategori Obat - MedStock.id')

@section('dashboard_content')
<div class="space-y-6">
    <p><a href="{{ route('admin.dashboard') }}">&larr; Kembali ke dashboard</a></p>
    <h2>Kategori Obat</h2>
    @if($errors->any())<div class="err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
    <p><a class="btn" href="{{ route('categories.create') }}">+ Tambah kategori</a></p>
    <table>
        <tr><th>Nama</th><th>Aksi</th></tr>
        @forelse($categories as $c)
        <tr>
            <td>{{ $c->name }}</td>
            <td>
                <a class="btn btn-gray" href="{{ route('categories.edit', $c) }}">Ubah</a>
                <form method="POST" action="{{ route('categories.destroy', $c) }}" style="display:inline"
                      onsubmit="return confirm('Hapus kategori ini?')">
                    @csrf @method('DELETE')
                    <button class="btn btn-red">Hapus</button>
                </form>
            </td>
        </tr>
        @empty
        <tr><td colspan="2">Belum ada kategori.</td></tr>
        @endforelse
    </table>
</div>
@endsection
