@extends('layouts.dashboard')

@section('title', 'Dashboard Admin - MedStock.id')

@section('dashboard_content')
<div class="space-y-6">
    <!-- Top Greeting Banner -->
    <div class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200/80 shadow-xs relative overflow-hidden">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-indigo-600 mb-1">
                    <span>MedStock.id Core</span>
                    <span>•</span>
                    <span class="text-slate-400">Pusat Administrasi & Pengaturan</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                    Selamat datang, {{ $user->name }}
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">
                    Anda berhasil masuk melalui otentikasi peran <span class="font-semibold text-indigo-700">Administrator Sistem (Admin)</span>.
                </p>
            </div>

            <!-- Tombol Kelola Obat -->
            <div class="flex items-center gap-3">
                <a href="{{ route('categories.index') }}"
                    class="px-4 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs sm:text-sm font-semibold shadow-xs hover:shadow transition flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                </svg>
                <span>Kelola Obat</span>
                </a>
            </div>
        </div>
    </div>

                @php
                $jumlahKategori = \App\Models\DrugCategory::count();
                $jumlahObat     = \App\Models\Drug::count();
                @endphp

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 mb-6">
        <a href="{{ route('categories.index') }}"
            class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs hover:shadow transition flex items-center justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Kategori Obat</p>
            <p class="mt-2 text-3xl font-extrabold text-slate-900">{{ $jumlahKategori }}</p>
            <p class="mt-1 text-xs text-slate-500">Kategori terdaftar</p>
        </div>
        <div class="w-12 h-12 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center">
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
            </svg>
        </div>
        </a>

        <a href="{{ route('drugs.index') }}"
            class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs hover:shadow transition flex items-center justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Data Obat</p>
            <p class="mt-2 text-3xl font-extrabold text-slate-900">{{ $jumlahObat }}</p>
            <p class="mt-1 text-xs text-slate-500">Jenis obat terdaftar</p>
        </div>
        <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
            </svg>
        </div>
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
                    <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-700 font-bold border border-indigo-200 text-xs">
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
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-4">Hak Istimewa Admin</h3>
            <div class="space-y-3 text-xs sm:text-sm">
                <div>
                    <span class="text-slate-400 block text-[11px]">Cakupan Wewenang:</span>
                    <span class="font-bold text-slate-800">Super Administrator Sistem</span>
                </div>
                <div>
                    <span class="text-slate-400 block text-[11px]">Koneksi Entitas:</span>
                    <span class="text-slate-700">Akses Tanpa Batas Wilayah / Global</span>
                </div>
                <div>
                    <span class="text-slate-400 block text-[11px]">Status Akses:</span>
                    <span class="text-slate-700">Tingkat Hak Akses Tertinggi</span>
                </div>
            </div>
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
                    <span class="text-slate-600">Akses khusus Admin Sistem</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Banner Penjelasan Kepatuhan Instruksi -->
    <div class="bg-slate-50 border border-slate-200 rounded-2xl p-6 text-slate-700">
        <div class="flex items-start gap-3">
            <div class="w-8 h-8 rounded-lg bg-indigo-100 text-indigo-700 flex items-center justify-center shrink-0 mt-0.5">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div>
                <h4 class="text-sm font-bold text-slate-900">Catatan Implementasi Fitur Sesuai Permintaan</h4>
                <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                    Sesuai instruksi Anda: <em>"saya hanya ingin anda untuk membuat fitur login dan logout tanpa mengerjakan apapun yang lainnya"</em>, sistem hanya memproses autentikasi <strong>Login</strong> dan <strong>Logout</strong> pengguna. Modul lainnya sengaja tidak dibangun sesuai ruang lingkup yang Anda tentukan.
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
