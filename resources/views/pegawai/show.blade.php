@extends('layouts.dashboard')

@section('title', 'Detail Pegawai / PIC Faskes')

@section('dashboard_content')
<div class="space-y-6">

    {{-- ===== HEADER PROFIL PIC ===== --}}
    <div class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200/80 shadow-xs relative overflow-hidden">
        <div class="absolute inset-y-0 right-0 w-64 bg-gradient-to-l from-teal-50 to-transparent pointer-events-none"></div>

        <div class="flex flex-col md:flex-row md:items-center justify-between gap-5 relative">
            <div class="flex items-start sm:items-center gap-4">
                <div class="w-14 h-14 rounded-2xl bg-teal-50 text-teal-700 border border-teal-200 flex items-center justify-center font-extrabold text-lg shrink-0">
                    {{ strtoupper(substr($pegawai->nama_lengkap, 0, 2)) }}
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2 text-xs font-semibold uppercase tracking-wider text-teal-600 mb-1">
                        <a href="{{ route('pegawai.index') }}" class="hover:underline">Pegawai / PIC Faskes</a>
                        <span class="text-slate-300">/</span>
                        <span class="text-slate-500 normal-case font-medium">Detail Profil</span>
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                        {{ $pegawai->nama_lengkap }}
                    </h1>
                    <div class="flex flex-wrap items-center gap-2 mt-2">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-teal-50 text-teal-700 border border-teal-200">
                            {{ $pegawai->user?->role_label ?? 'Pengguna' }}
                        </span>
                        @if ($pegawai->status_aktif)
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                Aktif
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                Nonaktif
                            </span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <a
                    href="{{ route('pegawai.index') }}"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs sm:text-sm font-semibold transition"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    Kembali ke Daftar
                </a>
            </div>
        </div>
    </div>

    {{-- ===== 3 KARTU DETAIL: PROFIL PIC, INFO FASKES, AKUN LOGIN ===== --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        {{-- Kartu 1: Profil PIC --}}
        <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs space-y-3">
            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400">Profil Pegawai / PIC</h2>
            <div class="space-y-3 text-sm">
                <div>
                    <span class="block text-[11px] text-slate-400">Nama Lengkap</span>
                    <span class="font-bold text-slate-800">{{ $pegawai->nama_lengkap }}</span>
                </div>
                <div>
                    <span class="block text-[11px] text-slate-400">NIP</span>
                    <span class="font-mono text-slate-700">{{ $pegawai->nip ?? '—' }}</span>
                </div>
                <div>
                    <span class="block text-[11px] text-slate-400">Jabatan</span>
                    <span class="text-slate-700">{{ $pegawai->jabatan }}</span>
                </div>
                <div>
                    <span class="block text-[11px] text-slate-400">Nomor Telepon</span>
                    <span class="font-mono text-slate-700">{{ $pegawai->telepon ?? '—' }}</span>
                </div>
                <div>
                    <span class="block text-[11px] text-slate-400">Catatan</span>
                    <span class="text-slate-600 text-xs">{{ $pegawai->catatan ?? 'Tidak ada catatan.' }}</span>
                </div>
            </div>
        </div>

        {{-- Kartu 2: Fasilitas Kesehatan --}}
        <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs space-y-3">
            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400">Fasilitas Kesehatan Terkait</h2>
            @if ($pegawai->faskes)
                <div class="space-y-3 text-sm">
                    <div>
                        <span class="block text-[11px] text-slate-400">Nama Faskes</span>
                        <span class="font-bold text-slate-800">{{ $pegawai->faskes->nama_faskes }}</span>
                    </div>
                    <div>
                        <span class="block text-[11px] text-slate-400">Jenis</span>
                        <span class="text-slate-700">{{ $pegawai->faskes->jenis }}</span>
                    </div>
                    <div>
                        <span class="block text-[11px] text-slate-400">Wilayah / Kota</span>
                        <span class="text-slate-700">
                            {{ $pegawai->faskes->wilayah?->nama_wilayah ?? '—' }}
                            @if ($pegawai->faskes->kota)
                                &bull; {{ $pegawai->faskes->kota }}
                            @endif
                        </span>
                    </div>
                    <div>
                        <span class="block text-[11px] text-slate-400">Alamat</span>
                        <span class="text-slate-600 text-xs">{{ $pegawai->faskes->alamat ?? '—' }}</span>
                    </div>
                    <div>
                        <span class="block text-[11px] text-slate-400">Kontak Faskes</span>
                        <span class="font-mono text-slate-700">{{ $pegawai->faskes->telepon ?? '—' }}</span>
                    </div>
                </div>
            @else
                <p class="text-xs text-slate-500">Akun ini merupakan otoritas terpusat dan tidak terikat ke satu fasilitas kesehatan.</p>
            @endif
        </div>

        {{-- Kartu 3: Akun Login --}}
        <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs space-y-3">
            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400">Informasi Akun Login</h2>
            <div class="space-y-3 text-sm">
                <div>
                    <span class="block text-[11px] text-slate-400">Email Login</span>
                    <span class="font-mono text-slate-800">{{ $pegawai->user?->email ?? '—' }}</span>
                </div>
                <div>
                    <span class="block text-[11px] text-slate-400">Peran Akses</span>
                    <span class="font-semibold text-teal-700">{{ $pegawai->user?->role_label ?? '—' }}</span>
                </div>
                <div>
                    <span class="block text-[11px] text-slate-400">Status Login</span>
                    <span class="font-semibold {{ $pegawai->user?->is_active ? 'text-emerald-600' : 'text-rose-600' }}">
                        {{ $pegawai->user?->is_active ? 'Diizinkan Masuk' : 'Akun Dinonaktifkan' }}
                    </span>
                </div>
                <div>
                    <span class="block text-[11px] text-slate-400">Login Terakhir</span>
                    <span class="font-mono text-xs text-slate-700">
                        {{ $pegawai->user?->last_login_at ? $pegawai->user->last_login_at->format('d/m/Y H:i:s') : 'Belum pernah login' }}
                    </span>
                </div>
                <div>
                    <span class="block text-[11px] text-slate-400">Terdaftar Sejak</span>
                    <span class="font-mono text-xs text-slate-700">
                        {{ $pegawai->created_at?->format('d/m/Y H:i') ?? '—' }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    {{-- ===== LOG AKTIVITAS TERKAIT PIC ===== --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-800">Riwayat Log Aktivitas</h2>
            <span class="text-xs text-slate-400">15 aktivitas terbaru</span>
        </div>

        @if ($logs->isEmpty())
            <div class="py-12 px-6 text-center text-xs text-slate-400">
                Belum ada catatan log aktivitas untuk pegawai / PIC ini.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="bg-slate-50/70 border-b border-slate-100 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                            <th class="text-left px-6 py-3">Waktu</th>
                            <th class="text-left px-6 py-3">Aktivitas</th>
                            <th class="text-left px-6 py-3">Deskripsi</th>
                            <th class="text-left px-6 py-3">Pelaku</th>
                            <th class="text-left px-6 py-3">IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @foreach ($logs as $log)
                            <tr class="hover:bg-slate-50/50">
                                <td class="px-6 py-3.5 font-mono text-slate-500 whitespace-nowrap">
                                    {{ $log->created_at?->format('d/m/Y H:i:s') }}
                                </td>
                                <td class="px-6 py-3.5 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-teal-50 text-teal-700 border border-teal-200 font-semibold">
                                        {{ $log->aktivitas }}
                                    </span>
                                </td>
                                <td class="px-6 py-3.5 text-slate-700">{{ $log->deskripsi }}</td>
                                <td class="px-6 py-3.5 text-slate-500">{{ $log->user?->name ?? 'Sistem' }}</td>
                                <td class="px-6 py-3.5 font-mono text-slate-400">{{ $log->ip_address ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

</div>
@endsection
