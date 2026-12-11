@extends('layouts.dashboard')

@section('title', 'Manajemen Pegawai / PIC Faskes')

@section('dashboard_content')
<div class="space-y-6">

    {{-- ===== PAGE HEADER ===== --}}
    <div class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200/80 shadow-xs relative overflow-hidden">
        <div class="absolute inset-y-0 right-0 w-64 bg-gradient-to-l from-teal-50 to-transparent pointer-events-none"></div>

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 relative">
            <div>
                <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-teal-600 mb-1">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                    <span>PBI-03</span>
                    <span class="text-slate-300">&bull;</span>
                    <span class="text-slate-500 normal-case font-medium">Pengelolaan Data Pegawai / PIC Faskes</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                    Pegawai / PIC Faskes
                </h1>
                <p class="text-sm text-slate-500 mt-1">
                    {{ $canManage
                        ? 'Kelola akun penanggung jawab fasilitas kesehatan, peran akses, serta status keaktifannya.'
                        : 'Pantau daftar pegawai dan penanggung jawab operasional pada fasilitas kesehatan Anda.' }}
                </p>
            </div>

            @if ($canManage)
            <div class="shrink-0">
                <button
                    type="button"
                    id="btn-open-modal-tambah"
                    onclick="openModalTambah()"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold shadow-sm hover:shadow-md transition-all cursor-pointer"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                    </svg>
                    Tambah Pegawai
                </button>
            </div>
            @endif
        </div>
    </div>

    {{-- ===== STATS SUMMARY ===== --}}
    @include('pegawai.partials._stats')

    {{-- ===== TABEL & FILTER DAFTAR PEGAWAI ===== --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-4">
            <h2 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                <span>Daftar Pegawai / PIC Faskes</span>
                <span class="text-xs font-normal text-slate-400">
                    ({{ $pegawai->total() }} pegawai{{ $hasFilter ? ' sesuai filter' : ' terdaftar' }})
                </span>
            </h2>
            @if ($canManage)
            <span class="text-[11px] text-slate-400 font-medium">
                Anda memiliki akses kelola pegawai
            </span>
            @else
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-slate-100 text-slate-500 border border-slate-200 text-[11px] font-medium">
                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                </svg>
                Hanya Lihat (Terbatas Faskes Anda)
            </span>
            @endif
        </div>

        @include('pegawai.partials._filters')
        @include('pegawai.partials._table')
    </div>

</div>

@if ($canManage)
    @include('pegawai.partials._modals')
@endif
@endsection
