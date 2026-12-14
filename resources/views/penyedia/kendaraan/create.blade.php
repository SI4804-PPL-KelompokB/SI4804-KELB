@extends('layouts.dashboard')

@section('title', 'Tambah Kendaraan / Kurir - MedStock.id')

@section('dashboard_content')
<div class="space-y-6">
    {{-- Header Section --}}
    <div class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200/80 shadow-xs relative overflow-hidden">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-teal-600 mb-1">
                    <span>{{ $user->faskes->nama_faskes ?? 'Gudang Farmasi Penyedia' }}</span>
                    <span>•</span>
                    <span class="text-slate-400">Tambah Data</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                    Tambah Kendaraan / Kurir Baru
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">
                    Daftarkan kendaraan atau kurir baru ke armada pengiriman obat darurat.
                </p>
            </div>

            <div class="flex items-center gap-3">
                <a href="{{ route('penyedia.kendaraan.index') }}"
                   class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs sm:text-sm font-semibold border border-slate-200 transition flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    <span>Kembali ke Daftar</span>
                </a>
            </div>
        </div>
    </div>

    {{-- Form Tambah Kendaraan --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="p-5 border-b border-slate-200/80">
            <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                <svg class="w-4 h-4 text-teal-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Formulir Pendaftaran Kendaraan / Kurir
            </h3>
        </div>

        <form action="{{ route('penyedia.kendaraan.store') }}" method="POST" class="p-6">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                {{-- Nama Kurir --}}
                <div>
                    <label for="nama_kurir" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Nama Kurir / Pengemudi <span class="text-red-500">*</span>
                    </label>
                    <input
                        type="text"
                        id="nama_kurir"
                        name="nama_kurir"
                        value="{{ old('nama_kurir') }}"
                        required
                        placeholder="Contoh: Ahmad Suryadi"
                        class="w-full px-3.5 py-2.5 text-xs sm:text-sm rounded-xl border {{ $errors->has('nama_kurir') ? 'border-red-400 bg-red-50/30' : 'border-slate-200 focus:border-teal-500' }} focus:outline-none focus:ring-2 focus:ring-teal-500/20 text-slate-800 transition"
                    >
                    @error('nama_kurir')
                        <p class="mt-1.5 text-xs text-red-600 font-medium flex items-center gap-1">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                {{-- Jenis Kendaraan --}}
                <div>
                    <label for="jenis_kendaraan" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Jenis Kendaraan <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <select
                            id="jenis_kendaraan"
                            name="jenis_kendaraan"
                            required
                            class="w-full px-3.5 py-2.5 pr-10 text-xs sm:text-sm rounded-xl border {{ $errors->has('jenis_kendaraan') ? 'border-red-400 bg-red-50/30' : 'border-slate-200 focus:border-teal-500' }} focus:outline-none focus:ring-2 focus:ring-teal-500/20 text-slate-800 bg-white transition appearance-none"
                        >
                            <option value="">— Pilih Jenis Kendaraan —</option>
                            @foreach($jenisKendaraan as $jenis)
                                <option value="{{ $jenis }}" {{ old('jenis_kendaraan') == $jenis ? 'selected' : '' }}>{{ $jenis }}</option>
                            @endforeach
                        </select>
                        <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none text-slate-400">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </div>
                    </div>
                    @error('jenis_kendaraan')
                        <p class="mt-1.5 text-xs text-red-600 font-medium flex items-center gap-1">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                {{-- Plat Nomor --}}
                <div>
                    <label for="plat_nomor" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Plat Nomor Kendaraan <span class="text-red-500">*</span>
                    </label>
                    <input
                        type="text"
                        id="plat_nomor"
                        name="plat_nomor"
                        value="{{ old('plat_nomor') }}"
                        required
                        placeholder="Contoh: D 1234 ABC"
                        class="w-full px-3.5 py-2.5 text-xs sm:text-sm rounded-xl border {{ $errors->has('plat_nomor') ? 'border-red-400 bg-red-50/30' : 'border-slate-200 focus:border-teal-500' }} focus:outline-none focus:ring-2 focus:ring-teal-500/20 text-slate-800 font-mono transition"
                    >
                    @error('plat_nomor')
                        <p class="mt-1.5 text-xs text-red-600 font-medium flex items-center gap-1">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                {{-- Nomor Telepon --}}
                <div>
                    <label for="nomor_telepon" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Nomor Telepon Kurir
                    </label>
                    <input
                        type="text"
                        id="nomor_telepon"
                        name="nomor_telepon"
                        value="{{ old('nomor_telepon') }}"
                        placeholder="Contoh: 0812-3456-7890"
                        class="w-full px-3.5 py-2.5 text-xs sm:text-sm rounded-xl border {{ $errors->has('nomor_telepon') ? 'border-red-400 bg-red-50/30' : 'border-slate-200 focus:border-teal-500' }} focus:outline-none focus:ring-2 focus:ring-teal-500/20 text-slate-800 transition"
                    >
                    @error('nomor_telepon')
                        <p class="mt-1.5 text-xs text-red-600 font-medium flex items-center gap-1">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                {{-- Status --}}
                <div>
                    <label for="status" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Status Kendaraan <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <select
                            id="status"
                            name="status"
                            required
                            class="w-full px-3.5 py-2.5 pr-10 text-xs sm:text-sm rounded-xl border {{ $errors->has('status') ? 'border-red-400 bg-red-50/30' : 'border-slate-200 focus:border-teal-500' }} focus:outline-none focus:ring-2 focus:ring-teal-500/20 text-slate-800 bg-white transition appearance-none"
                        >
                            <option value="aktif" {{ old('status', 'aktif') == 'aktif' ? 'selected' : '' }}>Aktif</option>
                            <option value="nonaktif" {{ old('status') == 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                            <option value="maintenance" {{ old('status') == 'maintenance' ? 'selected' : '' }}>Maintenance</option>
                        </select>
                        <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none text-slate-400">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </div>
                    </div>
                    @error('status')
                        <p class="mt-1.5 text-xs text-red-600 font-medium flex items-center gap-1">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                {{-- Keterangan --}}
                <div class="md:col-span-2">
                    <label for="keterangan" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Keterangan Tambahan
                    </label>
                    <textarea
                        id="keterangan"
                        name="keterangan"
                        rows="3"
                        placeholder="Catatan opsional tentang kendaraan atau kurir ini..."
                        class="w-full px-3.5 py-2.5 text-xs sm:text-sm rounded-xl border {{ $errors->has('keterangan') ? 'border-red-400 bg-red-50/30' : 'border-slate-200 focus:border-teal-500' }} focus:outline-none focus:ring-2 focus:ring-teal-500/20 text-slate-800 transition resize-none"
                    >{{ old('keterangan') }}</textarea>
                    @error('keterangan')
                        <p class="mt-1.5 text-xs text-red-600 font-medium flex items-center gap-1">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                            {{ $message }}
                        </p>
                    @enderror
                </div>
            </div>

            {{-- Tombol Aksi --}}
            <div class="flex items-center justify-end gap-3 mt-8 pt-6 border-t border-slate-100">
                <a href="{{ route('penyedia.kendaraan.index') }}"
                   class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs sm:text-sm font-semibold border border-slate-200 transition">
                    Batal
                </a>
                <button type="submit"
                        class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-700 hover:to-emerald-700 text-white text-xs sm:text-sm font-semibold shadow-md shadow-teal-600/20 hover:shadow-lg transition flex items-center gap-2 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    Simpan Data Kendaraan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
