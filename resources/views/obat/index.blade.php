@extends('layouts.dashboard')

@section('title', 'Master Data Obat - MedStock.id')

@section('dashboard_content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200/80 shadow-xs relative overflow-hidden">
        <div class="absolute inset-y-0 right-0 w-64 bg-gradient-to-l from-teal-50 to-transparent pointer-events-none"></div>
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 relative">
            <div>
                <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-teal-600 mb-1">
                    <span>Master Farmasi</span>
                    <span class="text-slate-300">&bull;</span>
                    <span class="text-slate-500 normal-case font-medium">Referensi Obat untuk Penawaran Surplus</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                    Master Data Obat
                </h1>
                <p class="text-sm text-slate-500 mt-1">
                    Kelola daftar obat standar, kategori farmasi, satuan, dan komposisi yang digunakan fasilitas kesehatan pada penawaran surplus.
                </p>
            </div>
            <button
                type="button"
                onclick="openModalTambah()"
                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold shadow-sm transition cursor-pointer shrink-0"
            >
                <span>+ Tambah Obat</span>
            </button>
        </div>
    </div>

    {{-- Tabel --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <form method="GET" action="{{ route('obat.index') }}" class="px-6 py-4 border-b border-slate-100 grid grid-cols-1 sm:grid-cols-4 gap-3">
            <input
                type="search"
                name="search"
                value="{{ $search }}"
                placeholder="Cari nama obat atau komposisi..."
                class="sm:col-span-2 w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:bg-white"
            >
            <select
                name="kategori_id"
                onchange="this.form.submit()"
                class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:bg-white"
            >
                <option value="">Semua Kategori</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat->id }}" @selected($kategoriId === (string) $cat->id)>{{ $cat->name }}</option>
                @endforeach
            </select>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold cursor-pointer">Filter</button>
                @if ($search !== '' || $kategoriId !== '')
                    <a href="{{ route('obat.index') }}" class="px-3 py-2 rounded-xl border border-slate-200 text-slate-600 text-xs font-semibold hover:bg-slate-50 flex items-center">Reset</a>
                @endif
            </div>
        </form>

        @if ($obatList->isEmpty())
            <div class="py-16 px-6 text-center">
                <h3 class="text-sm font-bold text-slate-700">Belum ada data master obat</h3>
                <p class="text-xs text-slate-400 mt-1">Tambahkan data obat agar faskes dapat mencatat item penawaran surplus.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="bg-slate-50/70 border-b border-slate-100">
                            <th class="text-left px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">Nama Obat</th>
                            <th class="text-left px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">Kategori</th>
                            <th class="text-left px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">Satuan</th>
                            <th class="text-left px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">Komposisi</th>
                            <th class="text-center px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">Dipakai</th>
                            <th class="text-center px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($obatList as $item)
                            <tr class="hover:bg-slate-50/50 transition">
                                <td class="px-6 py-4 font-bold text-slate-800">{{ $item->nama_obat }}</td>
                                <td class="px-6 py-4 text-xs">
                                    @if ($item->kategori)
                                        <span class="px-2.5 py-0.5 rounded-full bg-teal-50 text-teal-700 border border-teal-200 font-semibold">{{ $item->kategori->name }}</span>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-xs font-semibold text-slate-700">{{ $item->satuan }}</td>
                                <td class="px-6 py-4 text-xs text-slate-500 max-w-xs">{{ $item->komposisi ?? '-' }}</td>
                                <td class="px-6 py-4 text-center text-xs text-slate-600">{{ $item->penawaran_item_count }} item</td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center justify-center gap-2">
                                        <button
                                            type="button"
                                            data-id="{{ $item->id }}"
                                            data-nama="{{ $item->nama_obat }}"
                                            data-kategori="{{ $item->kategori_id ?? '' }}"
                                            data-satuan="{{ $item->satuan }}"
                                            data-komposisi="{{ $item->komposisi ?? '' }}"
                                            onclick="openModalEdit(this)"
                                            class="px-3 py-1.5 rounded-lg bg-teal-50 hover:bg-teal-100 border border-teal-200 text-teal-700 text-xs font-semibold cursor-pointer"
                                        >Edit</button>
                                        <form method="POST" action="{{ route('obat.destroy', $item) }}" onsubmit='return confirm(@json("Hapus master obat \"{$item->nama_obat}\"?"))'>
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-red-50 hover:bg-red-100 border border-red-200 text-red-700 text-xs font-semibold cursor-pointer">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($obatList->hasPages())
                <div class="px-6 py-4 border-t border-slate-100">{{ $obatList->links() }}</div>
            @endif
        @endif
    </div>
</div>

{{-- Modal Tambah --}}
<div id="modal-tambah" class="fixed inset-0 z-50 flex items-center justify-center p-4 hidden" role="dialog" aria-modal="true">
    <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-xs" onclick="closeModalTambah()"></div>
    <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-md border border-slate-200">
        <div class="flex items-center justify-between px-6 pt-6 pb-4 border-b border-slate-100">
            <h2 class="text-base font-bold text-slate-900">Tambah Master Obat</h2>
            <button type="button" onclick="closeModalTambah()" class="p-1.5 rounded-lg hover:bg-slate-100 text-slate-500 cursor-pointer">&times;</button>
        </div>
        <form method="POST" action="{{ route('obat.store') }}" class="px-6 py-5 space-y-4">
            @csrf
            @if ($errors->any() && old('_method') !== 'PUT')
                <div class="p-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs">{{ $errors->first() }}</div>
            @endif
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Obat <span class="text-red-500">*</span></label>
                <input type="text" name="nama_obat" value="{{ old('_method') !== 'PUT' ? old('nama_obat') : '' }}" required maxlength="150" placeholder="Contoh: Epinefrin 1mg/mL" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Kategori</label>
                    <select name="kategori_id" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm">
                        <option value="">-- Opsional --</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}" @selected(old('kategori_id') == $cat->id)>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Satuan <span class="text-red-500">*</span></label>
                    <input type="text" name="satuan" value="{{ old('_method') !== 'PUT' ? old('satuan', 'Box') : 'Box' }}" required maxlength="50" placeholder="Box / Ampul / Botol" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Komposisi / Keterangan</label>
                <textarea name="komposisi" rows="2" maxlength="1000" placeholder="Contoh: Epinephrine bitartrate 1 mg/mL" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm resize-none">{{ old('_method') !== 'PUT' ? old('komposisi') : '' }}</textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeModalTambah()" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 text-sm font-medium cursor-pointer">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold cursor-pointer">Simpan</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Edit --}}
<div id="modal-edit" class="fixed inset-0 z-50 flex items-center justify-center p-4 hidden" role="dialog" aria-modal="true">
    <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-xs" onclick="closeModalEdit()"></div>
    <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-md border border-slate-200">
        <div class="flex items-center justify-between px-6 pt-6 pb-4 border-b border-slate-100">
            <h2 class="text-base font-bold text-slate-900">Edit Master Obat</h2>
            <button type="button" onclick="closeModalEdit()" class="p-1.5 rounded-lg hover:bg-slate-100 text-slate-500 cursor-pointer">&times;</button>
        </div>
        <form id="form-edit-obat" method="POST" class="px-6 py-5 space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Obat <span class="text-red-500">*</span></label>
                <input type="text" id="edit-nama_obat" name="nama_obat" required maxlength="150" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Kategori</label>
                    <select id="edit-kategori_id" name="kategori_id" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm">
                        <option value="">-- Opsional --</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Satuan <span class="text-red-500">*</span></label>
                    <input type="text" id="edit-satuan" name="satuan" required maxlength="50" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Komposisi / Keterangan</label>
                <textarea id="edit-komposisi" name="komposisi" rows="2" maxlength="1000" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm resize-none"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeModalEdit()" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 text-sm font-medium cursor-pointer">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold cursor-pointer">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const obatBaseUrl = @json(route('obat.index'));
    function openModalTambah() {
        document.getElementById('modal-tambah').classList.remove('hidden');
    }
    function closeModalTambah() {
        document.getElementById('modal-tambah').classList.add('hidden');
    }
    function openModalEdit(btn) {
        document.getElementById('edit-nama_obat').value = btn.dataset.nama || '';
        document.getElementById('edit-kategori_id').value = btn.dataset.kategori || '';
        document.getElementById('edit-satuan').value = btn.dataset.satuan || 'Box';
        document.getElementById('edit-komposisi').value = btn.dataset.komposisi || '';
        document.getElementById('form-edit-obat').action = `${obatBaseUrl}/${encodeURIComponent(btn.dataset.id)}`;
        document.getElementById('modal-edit').classList.remove('hidden');
    }
    function closeModalEdit() {
        document.getElementById('modal-edit').classList.add('hidden');
    }
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') { closeModalTambah(); closeModalEdit(); }
    });
    @if ($errors->any() && old('_method') !== 'PUT')
        document.addEventListener('DOMContentLoaded', openModalTambah);
    @endif
</script>
@endpush
