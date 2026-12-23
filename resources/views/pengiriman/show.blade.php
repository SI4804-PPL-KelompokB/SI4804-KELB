@extends('layouts.dashboard')

@section('title', 'Surat Jalan ' . $pengiriman->no_surat_jalan . ' - MedStock.id')

@section('dashboard_content')
@php
    $rekomendasi = $pengiriman->persetujuan?->rekomendasi;
    $permintaan = $rekomendasi?->permintaan;
    $penyediaFaskes = $rekomendasi?->penyediaFaskes;
    $pemintaFaskes = $permintaan?->faskes;
    $kurir = $pengiriman->kurir;
    $penawaranObat = $rekomendasi?->penawaranItem?->obat;
@endphp

<div class="surat-jalan-print space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <p class="text-xs text-slate-400 font-medium">
                <a href="{{ route('pengiriman.index') }}" class="hover:text-teal-600">Pengiriman</a>
                / Permintaan #{{ $permintaan?->id ?? '-' }}
                / <span class="text-slate-700 font-semibold">{{ $pengiriman->no_surat_jalan }}</span>
            </p>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight mt-1">
                Surat Jalan {{ $pengiriman->no_surat_jalan }}
            </h1>
            <p class="text-xs text-slate-500 mt-1">
                Diterbitkan {{ $pengiriman->created_at?->format('d M Y, H:i') }} WIB
                @if ($pengiriman->user)
                    &bull; Oleh {{ $pengiriman->user->name }}
                @endif
            </p>
        </div>

        <div class="flex items-center gap-2 shrink-0 print:hidden">
            <a
                href="{{ route('pengiriman.index') }}"
                class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold border border-slate-200 transition"
            >
                &larr; Kembali
            </a>
            <a
                href="{{ route('pengiriman.tracking', $pengiriman->id) }}"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white hover:border-teal-300 text-slate-700 text-xs font-semibold border border-slate-200 transition"
            >
                Lacak Pengiriman
            </a>
            <button
                type="button"
                onclick="window.print()"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold shadow-xs transition cursor-pointer"
            >
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                </svg>
                <span>Cetak Surat Jalan</span>
            </button>
        </div>
    </div>

    {{-- Dark Hero Route Banner (Mockup 4.5 Page 27) --}}
    <div class="rounded-2xl bg-gradient-to-r from-slate-900 to-teal-950 text-white p-6 sm:p-8 shadow-sm">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-center">
            <div>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-teal-500/20 text-teal-200 border border-teal-400/30 text-xs font-semibold">
                    <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                    {{ ucfirst(str_replace('_', ' ', $pengiriman->status)) }}
                </span>
                <p class="text-2xl sm:text-3xl font-extrabold mt-3">
                    @if ($pengiriman->estimasi_tiba)
                        Estimasi tiba {{ $pengiriman->estimasi_tiba->format('H:i') }} WIB
                    @else
                        Dikirim {{ $pengiriman->tgl_kirim?->format('d M Y, H:i') ?? '-' }} WIB
                    @endif
                </p>
                <p class="text-xs text-slate-300 mt-1">
                    Tanggal Kirim: {{ $pengiriman->tgl_kirim?->format('d M Y, H:i') ?? '-' }} WIB
                    @if ($pengiriman->estimasi_tiba)
                        &bull; Estimasi: {{ $pengiriman->estimasi_tiba->format('d M Y, H:i') }} WIB
                    @endif
                </p>
            </div>

            <div class="bg-white/10 rounded-xl p-4 border border-white/10 space-y-3 text-xs">
                <div>
                    <span class="text-slate-300 uppercase tracking-wider text-[10px] font-bold block">Dari (Penyedia)</span>
                    <span class="font-bold text-sm text-white">{{ $penyediaFaskes?->nama_faskes ?? '-' }}</span>
                    <span class="block text-slate-300">{{ $penyediaFaskes?->alamat ?? '-' }}</span>
                </div>
                <div class="border-t border-white/10 pt-2">
                    <span class="text-slate-300 uppercase tracking-wider text-[10px] font-bold block">Menuju (Faskes Peminta)</span>
                    <span class="font-bold text-sm text-white">{{ $pemintaFaskes?->nama_faskes ?? '-' }}</span>
                    <span class="block text-slate-300">{{ $pemintaFaskes?->alamat ?? '-' }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Detail Grid --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Rincian Obat & Instruksi --}}
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-2xs space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900">Rincian Item Obat Dikirim</h2>
                    @if ($permintaan?->urgensi)
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                            {{ $permintaan->urgensi->nama_level }}
                        </span>
                    @endif
                </div>

                @if ($permintaan && $permintaan->items->isNotEmpty())
                    <div class="divide-y divide-slate-100">
                        @foreach ($permintaan->items as $item)
                            <div class="py-3 flex items-center justify-between gap-4">
                                <div>
                                    <p class="font-bold text-slate-900 text-sm">{{ $item->nama_obat }}</p>
                                    <p class="text-xs text-slate-500">Satuan: {{ $item->satuan }}</p>
                                </div>
                                <span class="px-3 py-1 rounded-lg bg-slate-100 text-slate-800 font-bold text-xs">
                                    {{ $item->qty }} {{ $item->satuan }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @elseif ($penawaranObat)
                    <div class="py-3 flex items-center justify-between gap-4">
                        <div>
                            <p class="font-bold text-slate-900 text-sm">{{ $penawaranObat->nama_obat }}</p>
                            <p class="text-xs text-slate-500">{{ $penawaranObat->komposisi ?? '-' }}</p>
                        </div>
                    </div>
                @else
                    <p class="text-xs text-slate-400">Tidak ada rincian item obat pada dokumen permintaan.</p>
                @endif

                @if ($rekomendasi?->penawaranItem)
                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/70 grid grid-cols-2 gap-4 text-xs">
                        <div>
                            <span class="text-slate-400 block text-[10px] uppercase font-bold">Tanggal Kedaluwarsa Batch</span>
                            <span class="font-bold text-slate-800">{{ $rekomendasi->penawaranItem->tgl_kadaluwarsa?->format('d M Y') ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[10px] uppercase font-bold">Persetujuan Bantuan</span>
                            <span class="font-bold text-emerald-700">#{{ $pengiriman->persetujuan_id }} (Disetujui)</span>
                        </div>
                    </div>
                @endif
            </div>

            <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-2xs space-y-2">
                <h2 class="text-sm font-bold text-slate-900">Instruksi Pengiriman</h2>
                <p class="text-sm text-slate-600 leading-relaxed">
                    {{ $pengiriman->instruksi ?: 'Tidak ada instruksi khusus yang dicatat.' }}
                </p>
                @if ($pengiriman->persetujuan?->catatan)
                    <div class="pt-3 mt-3 border-t border-slate-100">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 block">Catatan Persetujuan Penyedia</span>
                        <p class="text-xs text-slate-600 mt-1">{{ $pengiriman->persetujuan->catatan }}</p>
                    </div>
                @endif
            </div>
        </div>

        {{-- Informasi Kurir / Armada --}}
        <div class="space-y-6">
            <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-2xs space-y-4">
                <h2 class="text-sm font-bold text-slate-900">Informasi Kurir &amp; Armada</h2>
                @if ($kurir)
                    <div class="flex items-center gap-3">
                        <div class="w-11 h-11 rounded-full bg-teal-100 text-teal-800 font-bold flex items-center justify-center text-sm shrink-0">
                            {{ strtoupper(substr($kurir->nama_kurir, 0, 2)) }}
                        </div>
                        <div>
                            <p class="font-bold text-slate-900 text-sm">{{ $kurir->nama_kurir }}</p>
                            <p class="text-xs text-slate-500">Kurir Internal &bull; {{ $penyediaFaskes?->nama_faskes ?? '-' }}</p>
                        </div>
                    </div>

                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 space-y-2 text-xs">
                        <div class="flex items-center justify-between">
                            <span class="text-slate-400">Plat Nomor</span>
                            <span class="font-mono font-bold text-slate-800">{{ $kurir->plat_nomor }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-slate-400">Jenis Kendaraan</span>
                            <span class="font-semibold text-slate-700">{{ $kurir->jenis_kendaraan }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-slate-400">No. Telepon</span>
                            <span class="font-semibold text-slate-700">{{ $kurir->nomor_telepon ?? '-' }}</span>
                        </div>
                    </div>
                @else
                    <p class="text-xs text-slate-400">Data kurir tidak tersedia.</p>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
