@extends('layouts.crud')
@section('title', 'Stok Obat')
@section('back_url', route('dashboard'))
@section('content')
<form method="GET" style="display:flex;gap:8px;margin-bottom:14px">
    <input name="q" value="{{ request('q') }}" placeholder="Cari nama obat">
    <button class="btn btn-gray">Cari</button>
</form>
<p><a class="btn" href="{{ route('stocks.create') }}">+ Tambah stok</a></p>
<table>
    <tr><th>Obat</th><th>Kategori</th><th>Jumlah</th><th>Kedaluwarsa</th></tr>
    @forelse($stocks as $s)
    <tr>
        <td>{{ $s->drug->name }}</td>
        <td>{{ $s->drug->category->name }}</td>
        <td>{{ $s->quantity }}</td>
        <td>
            {{ $s->expiry_date->format('d/m/Y') }}
            @if($s->expiry_date->isPast())
                <strong style="color:#c0392b">(kedaluwarsa)</strong>
            @elseif($s->expiry_date->lte(now()->addDays(30)))
                <strong style="color:#b9770e">(segera)</strong>
            @endif
        </td>
        <td>
            <a class="btn btn-gray" href="{{ route('stocks.edit', $s) }}">Ubah</a>
            <form method="POST" action="{{ route('stocks.destroy', $s) }}" style="display:inline"
                  onsubmit="return confirm('Hapus stok ini?')">
                @csrf @method('DELETE')
                <button class="btn btn-red">Hapus</button>
            </form>
        </td>
    </tr>
    @empty
    <tr><td colspan="5">Belum ada data stok.</td></tr>
    @endforelse
</table>
@endsection