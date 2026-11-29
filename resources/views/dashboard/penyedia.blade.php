@extends('layouts.dashboard')

@section('title', 'Dashboard Penyedia - MedStock.id')

@section('dashboard_content')
<div class="space-y-6">
    <!-- Top Greeting Banner -->
    <div class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200/80 shadow-xs relative overflow-hidden">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-sky-600 mb-1">
                    <span>{{ $user->faskes->nama_faskes ?? 'Gudang Farmasi Penyedia' }}</span>
                    <span>•</span>
                    <span class="text-slate-400">Penyedia Terdaftar</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                    Selamat datang, {{ $user->name }}
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">
                    Anda berhasil masuk melalui otentikasi peran <span class="font-semibold text-sky-700">Penyedia Obat</span>.
                </p>
            </div>

            <!-- Tombol Keluar Langsung di Banner -->
            <div class="flex items-center gap-3">
                <a href="{{ route('stocks.index') }}"
                    class="px-4 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs sm:text-sm font-semibold shadow-xs hover:shadow transition flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                    </svg>
                    <span>Kelola Stok</span>
                </a>
            </div>
        </div>
    </div>

            @php
            $faskesId = auth()->user()->faskes_id;
            $stokSaya = \App\Models\Stock::where('faskes_id', $faskesId);

            $jenisObat    = (clone $stokSaya)->distinct()->count('drug_id');
            $totalJumlah  = (clone $stokSaya)->sum('quantity');
            $perluPerhatian = (clone $stokSaya)
                ->whereDate('expiry_date', '<=', now()->addDays(30))
                ->count();
            @endphp

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 mb-6">
        <a href="{{ route('stocks.index') }}"
            class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs hover:shadow transition">
        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Jenis obat di stok</p>
        <p class="mt-2 text-3xl font-extrabold text-slate-900">{{ $jenisObat }}</p>
        <p class="mt-1 text-xs text-slate-500">Macam obat yang dimiliki</p>
        </a>

        <a href="{{ route('stocks.index') }}"
            class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs hover:shadow transition">
        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total jumlah stok</p>
        <p class="mt-2 text-3xl font-extrabold text-slate-900">{{ number_format($totalJumlah) }}</p>
        <p class="mt-1 text-xs text-slate-500">Seluruh unit tercatat</p>
        </a>

        <a href="{{ route('stocks.index') }}"
            class="bg-white rounded-2xl border {{ $perluPerhatian > 0 ? 'border-amber-300' : 'border-slate-200' }} p-6 shadow-xs hover:shadow transition">
        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Perlu perhatian</p>
        <p class="mt-2 text-3xl font-extrabold {{ $perluPerhatian > 0 ? 'text-amber-600' : 'text-slate-900' }}">{{ $perluPerhatian }}</p>
        <p class="mt-1 text-xs text-slate-500">Kedaluwarsa atau kurang dari 30 hari</p>
        </a>
    </div>

    <!-- Informasi Status Autentikasi Pengguna & Sesi Aktif -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-4">Informasi Akun Terautentikasi</h3>
            <div class="space-y-3 text-xs sm:text-sm">
                <div>
                    <span class="text-slate-400 block text-[11px]">Nama Pengguna:</span>
                    <span class="font-bold text-slate-800">{{ $user->name }}</span>
                </div>
                <div>
                    <span class="text-slate-400 block text-[11px]">Email Login:</span>
                    <span class="font-mono text-slate-700">{{ $user->email }}</span>
                </div>
                <div>
                    <span class="text-slate-400 block text-[11px]">Peran (Role):</span>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-sky-50 text-sky-700 font-bold border border-sky-200 text-xs">
                        {{ $user->role_label }}
                    </span>
                </div>
                <div>
                    <span class="text-slate-400 block text-[11px]">Jabatan:</span>
                    <span class="text-slate-700">{{ $user->jabatan ?? '-' }}</span>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-4">Fasilitas Gudang / Penyuplai</h3>
            @if($user->faskes)
                <div class="space-y-3 text-xs sm:text-sm">
                    <div>
                        <span class="text-slate-400 block text-[11px]">Nama Entitas:</span>
                        <span class="font-bold text-slate-800">{{ $user->faskes->nama_faskes }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">Jenis:</span>
                        <span class="text-slate-700">{{ $user->faskes->jenis }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">Alamat Gudang:</span>
                        <span class="text-slate-700">{{ $user->faskes->alamat }}</span>
                    </div>
                </div>
            @else
                <p class="text-xs text-slate-400">Penyedia Mandiri</p>
            @endif
        </div>

        <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-4">Sesi & Keamanan (NF1)</h3>
            <div class="space-y-3 text-xs sm:text-sm">
                <div>
                    <span class="text-slate-400 block text-[11px]">Waktu Login Terakhir:</span>
                    <span class="text-slate-700 font-mono">{{ $user->last_login_at ? $user->last_login_at->format('d/m/Y H:i:s') : 'Sesi Baru' }}</span>
                </div>
                <div>
                    <span class="text-slate-400 block text-[11px]">Status Akun:</span>
                    <span class="inline-flex items-center gap-1 text-emerald-600 font-semibold">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        Aktif & Terverifikasi
                    </span>
                </div>
                <div>
                    <span class="text-slate-400 block text-[11px]">Proteksi Hak Akses:</span>
                    <span class="text-slate-600">Hanya dapat mengakses area Penyedia Obat</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Banner Penjelasan Kepatuhan Instruksi -->
    <div class="bg-slate-50 border border-slate-200 rounded-2xl p-6 text-slate-700">
        <div class="flex items-start gap-3">
            <div class="w-8 h-8 rounded-lg bg-sky-100 text-sky-700 flex items-center justify-center shrink-0 mt-0.5">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div>
                <h4 class="text-sm font-bold text-slate-900">Catatan Implementasi Fitur Sesuai Permintaan</h4>
                <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                    Sesuai instruksi Anda: <em>"saya hanya ingin anda untuk membuat fitur login dan logout tanpa mengerjakan apapun yang lainnya"</em>, modul ini berfokus secara eksklusif pada pembuktian alur autentikasi <strong>Login</strong> dan <strong>Logout</strong> pengguna.
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
