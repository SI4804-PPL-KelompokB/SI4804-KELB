
@extends('layouts.dashboard')

@section('title', 'Detail Pengajuan Akun')

@section('dashboard_content')
<div class="max-w-5xl mx-auto space-y-6">

    {{-- Navigasi --}}
    <div>
        <a href="{{ route('admin.registrations.index') }}"
           class="inline-flex items-center gap-2 text-sm text-slate-500 hover:text-teal-700 font-semibold">
            ← Kembali ke Daftar Pengajuan
        </a>
    </div>

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">
                Detail Pengajuan Akun
            </h1>
            <p class="text-sm text-slate-500 mt-1">
                Periksa informasi pendaftar sebelum memberikan keputusan.
            </p>
        </div>

        @if($registration->status === 'pending')
            <span class="inline-flex w-fit px-4 py-2 rounded-full bg-amber-50 text-amber-700 border border-amber-200 text-xs font-bold">
                Menunggu Verifikasi
            </span>
        @elseif($registration->status === 'approved')
            <span class="inline-flex w-fit px-4 py-2 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-bold">
                Pengajuan Disetujui
            </span>
        @else
            <span class="inline-flex w-fit px-4 py-2 rounded-full bg-red-50 text-red-700 border border-red-200 text-xs font-bold">
                Pengajuan Ditolak
            </span>
        @endif
    </div>

    {{-- Informasi Pendaftaran --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">

        <div class="p-5 sm:p-6 border-b border-slate-100">
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-xl bg-teal-50 text-teal-700 flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                              d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2m16-10a4 4 0 110-8m4 18v-2a4 4 0 00-3-3.87M14 3.13a4 4 0 010 7.75"/>
                    </svg>
                </div>
                <div>
                    <h2 class="font-bold text-slate-900">Informasi Pendaftar</h2>
                    <p class="text-xs text-slate-500">Identitas pemohon akun MedStock.id</p>
                </div>
            </div>
        </div>

        <div class="p-5 sm:p-6 grid grid-cols-1 md:grid-cols-2 gap-6">

            <div>
                <p class="text-xs text-slate-400 font-semibold uppercase">Nama Lengkap</p>
                <p class="text-sm font-bold text-slate-800 mt-1">
                    {{ $registration->nama_lengkap }}
                </p>
            </div>

            <div>
                <p class="text-xs text-slate-400 font-semibold uppercase">Email</p>
                <p class="text-sm font-bold text-slate-800 mt-1 break-all">
                    {{ $registration->email }}
                </p>
            </div>

            <div>
                <p class="text-xs text-slate-400 font-semibold uppercase">Nomor Telepon</p>
                <p class="text-sm font-bold text-slate-800 mt-1">
                    {{ $registration->telepon }}
                </p>
            </div>

            <div>
                <p class="text-xs text-slate-400 font-semibold uppercase">Role Pendaftar</p>
                <p class="text-sm font-bold text-slate-800 mt-1">
                    {{ strtoupper($registration->role) }}
                </p>
            </div>

            <div>
                <p class="text-xs text-slate-400 font-semibold uppercase">Jabatan</p>
                <p class="text-sm font-bold text-slate-800 mt-1">
                    {{ $registration->jabatan ?: '-' }}
                </p>
            </div>

            <div>
                <p class="text-xs text-slate-400 font-semibold uppercase">NIP</p>
                <p class="text-sm font-bold text-slate-800 mt-1">
                    {{ $registration->nip ?: '-' }}
                </p>
            </div>

        </div>
    </div>

    {{-- Informasi Institusi --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">

        <div class="p-5 sm:p-6 border-b border-slate-100">
            <h2 class="font-bold text-slate-900">Informasi Institusi</h2>
            <p class="text-xs text-slate-500 mt-1">Identitas fasilitas atau instansi yang didaftarkan.</p>
        </div>

        <div class="p-5 sm:p-6 grid grid-cols-1 md:grid-cols-2 gap-6">

            <div>
                <p class="text-xs text-slate-400 font-semibold uppercase">Nama Institusi</p>
                <p class="text-sm font-bold text-slate-800 mt-1">
                    {{ $registration->nama_institusi }}
                </p>
            </div>

            <div>
                <p class="text-xs text-slate-400 font-semibold uppercase">Jenis Institusi</p>
                <p class="text-sm font-bold text-slate-800 mt-1">
                    {{ $registration->jenis_institusi ?: ($registration->role === 'dinkes' ? 'Dinas Kesehatan' : '-') }}
                </p>
            </div>

            <div class="md:col-span-2">
                <p class="text-xs text-slate-400 font-semibold uppercase">Alamat Institusi</p>
                <p class="text-sm text-slate-700 mt-1 leading-relaxed">
                    {{ $registration->alamat_institusi }}
                </p>
            </div>

            <div>
                <p class="text-xs text-slate-400 font-semibold uppercase">Kode Pendaftaran</p>
                <p class="text-sm font-mono font-bold text-teal-700 mt-1">
                    {{ $registration->kode_pendaftaran }}
                </p>
            </div>

            <div>
                <p class="text-xs text-slate-400 font-semibold uppercase">Tanggal Pengajuan</p>
                <p class="text-sm font-bold text-slate-800 mt-1">
                    {{ $registration->created_at?->format('d F Y, H:i') }}
                </p>
            </div>

        </div>
    </div>

    {{-- Informasi Keputusan --}}
    @if($registration->status !== 'pending')
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 sm:p-6">
            <h2 class="font-bold text-slate-900 mb-4">Informasi Keputusan</h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <p class="text-xs text-slate-400 font-semibold uppercase">Diproses Oleh</p>
                    <p class="text-sm font-bold text-slate-800 mt-1">
                        {{ $registration->reviewer?->name ?? 'Admin' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs text-slate-400 font-semibold uppercase">Tanggal Keputusan</p>
                    <p class="text-sm font-bold text-slate-800 mt-1">
                        {{ $registration->reviewed_at?->format('d F Y, H:i') ?? '-' }}
                    </p>
                </div>
            </div>

            @if($registration->status === 'rejected')
                <div class="mt-5 p-4 rounded-xl bg-red-50 border border-red-200">
                    <p class="text-xs font-bold uppercase text-red-700">Alasan Penolakan</p>
                    <p class="text-sm text-red-800 mt-2 leading-relaxed">
                        {{ $registration->alasan_penolakan }}
                    </p>
                </div>
            @elseif($registration->status === 'approved')
                <div class="mt-5 p-4 rounded-xl bg-emerald-50 border border-emerald-200">
                    <p class="text-sm font-semibold text-emerald-800">
                        Akun sudah berhasil dibuat dan diaktifkan.
                    </p>
                </div>
            @endif
        </div>
    @endif

    {{-- Aksi Admin --}}
    @if($registration->status === 'pending')
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">

            <div class="p-5 sm:p-6 border-b border-slate-100">
                <h2 class="font-bold text-slate-900">Keputusan Admin</h2>
                <p class="text-xs text-slate-500 mt-1">
                    Pilih untuk menyetujui atau menolak pengajuan ini.
                </p>
            </div>

            <div class="p-5 sm:p-6 space-y-6">

                {{-- Form ACC --}}
                <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div>
                            <h3 class="font-bold text-emerald-800">Setujui Pendaftaran</h3>
                            <p class="text-xs text-emerald-700 mt-1">
                                Sistem akan membuat akun dan data institusi pendaftar.
                            </p>
                        </div>

                        <form action="{{ route('admin.registrations.approve', $registration) }}"
                              method="POST"
                              onsubmit="return confirm('Apakah Anda yakin ingin menyetujui pendaftaran ini?')">
                            @csrf
                            @method('PATCH')

                            <button type="submit"
                                    class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold transition">
                                ✓ Setujui Pengajuan
                            </button>
                        </form>
                    </div>
                </div>

                {{-- Form Tolak --}}
                <div class="p-4 rounded-xl bg-red-50 border border-red-200">
                    <h3 class="font-bold text-red-800">Tolak Pendaftaran</h3>
                    <p class="text-xs text-red-700 mt-1">
                        Jika pengajuan tidak memenuhi persyaratan, berikan alasan penolakan.
                    </p>

                    <form action="{{ route('admin.registrations.reject', $registration) }}"
                          method="POST"
                          class="mt-4 space-y-3"
                          onsubmit="return confirm('Apakah Anda yakin ingin menolak pendaftaran ini?')">
                        @csrf
                        @method('PATCH')

                        <textarea
                            name="alasan_penolakan"
                            rows="4"
                            required
                            minlength="10"
                            maxlength="2000"
                            placeholder="Tuliskan alasan penolakan secara jelas..."
                            class="w-full px-4 py-3 rounded-xl border border-red-200 bg-white text-sm text-slate-700 focus:ring-2 focus:ring-red-100 focus:border-red-400 outline-none"
                        >{{ old('alasan_penolakan') }}</textarea>

                        @error('alasan_penolakan')
                            <p class="text-xs text-red-700 font-semibold">{{ $message }}</p>
                        @enderror

                        <button type="submit"
                                class="px-5 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white text-sm font-bold transition">
                            Tolak Pengajuan
                        </button>
                    </form>
                </div>

            </div>
        </div>
    @endif

</div>
@endsection
