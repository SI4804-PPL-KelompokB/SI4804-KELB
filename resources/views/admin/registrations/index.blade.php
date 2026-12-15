
@extends('layouts.dashboard')

@section('title', 'Pengajuan Akun')

@section('dashboard_content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-sm text-slate-500 mb-2">
                <span>Dashboard</span>
                <span>/</span>
                <span class="text-teal-700 font-semibold">Pengajuan Akun</span>
            </div>

            <h1 class="text-2xl font-extrabold text-slate-900">
                Pengajuan Pendaftaran Akun
            </h1>

            <p class="text-sm text-slate-500 mt-1">
                Kelola dan verifikasi pendaftaran institusi yang masuk ke MedStock.id.
            </p>
        </div>

        <div class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-teal-50 border border-teal-100 text-teal-700 text-sm font-semibold">
            <span class="w-2 h-2 rounded-full bg-teal-500"></span>
            {{ $counts['pending'] }} Pengajuan Menunggu
        </div>
    </div>

    {{-- Statistik --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-slate-500 font-medium">Menunggu Verifikasi</p>
                    <h2 class="text-3xl font-extrabold text-amber-600 mt-2">
                        {{ $counts['pending'] }}
                    </h2>
                </div>
                <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <circle cx="12" cy="12" r="9" stroke-width="2"/>
                        <path stroke-width="2" stroke-linecap="round" d="M12 7v5l3 2"/>
                    </svg>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-slate-500 font-medium">Disetujui</p>
                    <h2 class="text-3xl font-extrabold text-emerald-600 mt-2">
                        {{ $counts['approved'] }}
                    </h2>
                </div>
                <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" d="M5 12l4 4L19 6"/>
                    </svg>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-slate-500 font-medium">Ditolak</p>
                    <h2 class="text-3xl font-extrabold text-red-600 mt-2">
                        {{ $counts['rejected'] }}
                    </h2>
                </div>
                <div class="w-12 h-12 rounded-xl bg-red-50 text-red-600 flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </div>
            </div>
        </div>

    </div>

    {{-- Tabel Pengajuan --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">

        <div class="p-5 border-b border-slate-100">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div>
                    <h2 class="font-bold text-slate-900">Daftar Pendaftar</h2>
                    <p class="text-xs text-slate-500 mt-1">
                        Informasi seluruh pengajuan pendaftaran institusi.
                    </p>
                </div>

                <form method="GET" action="{{ route('admin.registrations.index') }}"
                      class="flex flex-col sm:flex-row gap-2">

                    <input
                        type="text"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Cari nama, email, institusi..."
                        class="w-full sm:w-64 px-3 py-2.5 text-sm rounded-xl border border-slate-200 focus:border-teal-500 focus:ring-2 focus:ring-teal-100 outline-none"
                    >

                    <select
                        name="status"
                        class="px-3 py-2.5 text-sm rounded-xl border border-slate-200 focus:border-teal-500 outline-none"
                    >
                        <option value="">Semua Status</option>
                        <option value="pending" @selected(request('status') === 'pending')>Menunggu</option>
                        <option value="approved" @selected(request('status') === 'approved')>Disetujui</option>
                        <option value="rejected" @selected(request('status') === 'rejected')>Ditolak</option>
                    </select>

                    <button type="submit"
                            class="px-4 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold transition">
                        Cari
                    </button>

                    @if(request()->filled('search') || request()->filled('status'))
                        <a href="{{ route('admin.registrations.index') }}"
                           class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-sm font-semibold text-center">
                            Reset
                        </a>
                    @endif
                </form>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wide">
                    <tr>
                        <th class="px-5 py-4">Pendaftar</th>
                        <th class="px-5 py-4">Institusi</th>
                        <th class="px-5 py-4">Role</th>
                        <th class="px-5 py-4">Kode Pendaftaran</th>
                        <th class="px-5 py-4">Tanggal</th>
                        <th class="px-5 py-4">Status</th>
                        <th class="px-5 py-4 text-right">Aksi</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    @forelse($registrations as $registration)
                        <tr class="hover:bg-slate-50/70 transition">

                            <td class="px-5 py-4">
                                <p class="font-bold text-slate-800">
                                    {{ $registration->nama_lengkap }}
                                </p>
                                <p class="text-xs text-slate-500 mt-1">
                                    {{ $registration->email }}
                                </p>
                            </td>

                            <td class="px-5 py-4">
                                <p class="font-semibold text-slate-700">
                                    {{ $registration->nama_institusi }}
                                </p>
                                <p class="text-xs text-slate-500 mt-1">
                                    {{ $registration->jenis_institusi ?: 'Instansi Dinkes' }}
                                </p>
                            </td>

                            <td class="px-5 py-4">
                                <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 text-xs font-semibold">
                                    {{ strtoupper($registration->role) }}
                                </span>
                            </td>

                            <td class="px-5 py-4">
                                <span class="font-mono text-xs text-slate-600">
                                    {{ $registration->kode_pendaftaran }}
                                </span>
                            </td>

                            <td class="px-5 py-4 text-slate-600 text-xs">
                                {{ $registration->created_at?->format('d/m/Y H:i') }}
                            </td>

                            <td class="px-5 py-4">
                                @if($registration->status === 'pending')
                                    <span class="inline-flex px-2.5 py-1 rounded-full bg-amber-50 text-amber-700 border border-amber-200 text-xs font-semibold">
                                        Menunggu
                                    </span>
                                @elseif($registration->status === 'approved')
                                    <span class="inline-flex px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-semibold">
                                        Disetujui
                                    </span>
                                @else
                                    <span class="inline-flex px-2.5 py-1 rounded-full bg-red-50 text-red-700 border border-red-200 text-xs font-semibold">
                                        Ditolak
                                    </span>
                                @endif
                            </td>

                            <td class="px-5 py-4 text-right">
                                <a href="{{ route('admin.registrations.show', $registration) }}"
                                   class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-teal-50 hover:bg-teal-100 text-teal-700 text-xs font-bold transition">
                                    Detail
                                    <span>→</span>
                                </a>
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-14 text-center">
                                <div class="text-slate-300 text-4xl mb-3">📋</div>
                                <p class="font-bold text-slate-700">Belum ada pengajuan</p>
                                <p class="text-xs text-slate-500 mt-1">
                                    Data pendaftaran akan muncul di halaman ini.
                                </p>
                            </td>
                        </tr>
                    @endforelse

                </tbody>
            </table>
        </div>

        <div class="p-5 border-t border-slate-100">
            {{ $registrations->links() }}
        </div>
    </div>

</div>
@endsection
