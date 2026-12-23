@extends('layouts.dashboard')

@php
    $isDisetujui = $persetujuan->status === \App\Models\Persetujuan::STATUS_DISETUJUI;
    $judulSurat = $isDisetujui
        ? 'Surat Keterangan Bersedia Menyuplai Obat'
        : 'Surat Keterangan Tidak Bersedia Menyuplai Obat';
    $rekomendasi = $persetujuan->rekomendasi;
    $permintaan = $rekomendasi?->permintaan;
    $penyediaFaskes = $rekomendasi?->penyediaFaskes;
    $pemintaFaskes = $permintaan?->faskes;
    $penawaranItem = $rekomendasi?->penawaranItem;
    $obatDitawarkan = $penawaranItem?->obat;
    $shipment = $persetujuan->pengiriman->first();
@endphp

@section('title', $judulSurat . ' ' . $persetujuan->no_surat_keterangan . ' - MedStock.id')

@section('dashboard_content')
<div class="surat-jalan-print space-y-6">
    {{-- Action Bar (disembunyikan saat cetak) --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 print:hidden">
        <div>
            <p class="text-xs text-slate-400 font-medium">
                <a href="{{ route('persetujuan.index') }}" class="hover:text-teal-600">Persetujuan Bantuan</a>
                / Rekomendasi #{{ $rekomendasi?->id ?? '-' }}
                / <span class="text-slate-700 font-semibold">{{ $persetujuan->no_surat_keterangan }}</span>
            </p>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight mt-1">
                {{ $judulSurat }}
            </h1>
            <p class="text-xs text-slate-500 mt-1">
                Diterbitkan {{ $persetujuan->created_at?->format('d M Y, H:i') }} WIB
                @if ($persetujuan->user)
                    &bull; Oleh {{ $persetujuan->user->name }}
                @endif
            </p>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <a
                href="{{ route('persetujuan.index') }}"
                class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold border border-slate-200 transition"
            >
                &larr; Kembali
            </a>
            @if ($isDisetujui)
                <a
                    href="{{ $shipment ? route('pengiriman.show', $shipment->id) : route('pengiriman.index') }}"
                    class="px-4 py-2.5 rounded-xl bg-white hover:border-teal-300 text-slate-700 text-xs font-semibold border border-slate-200 transition"
                >
                    {{ $shipment ? 'Lihat Surat Jalan' : 'Buat Surat Jalan' }}
                </a>
            @endif
            <button
                type="button"
                onclick="window.print()"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold shadow-xs transition cursor-pointer"
            >
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                </svg>
                <span>Cetak Surat Keterangan</span>
            </button>
        </div>
    </div>

    {{-- Dokumen Resmi Surat Keterangan --}}
    <div class="print-card bg-white rounded-2xl border border-slate-200 shadow-2xs p-8 sm:p-10 space-y-6">
        {{-- Kop Surat --}}
        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4 border-b-2 border-slate-900 pb-5">
            <div>
                <p class="text-xs font-bold uppercase tracking-widest text-teal-700">MedStock.id &bull; Jaringan Distribusi Obat Darurat</p>
                <h2 class="text-xl font-extrabold text-slate-900 mt-1">{{ $penyediaFaskes?->nama_faskes ?? 'Fasilitas Penyedia Obat' }}</h2>
                <p class="text-xs text-slate-600 mt-0.5">
                    {{ $penyediaFaskes?->alamat ?? '-' }}
                    @if ($penyediaFaskes?->wilayah?->nama_wilayah)
                        &bull; {{ $penyediaFaskes->wilayah->nama_wilayah }}
                    @endif
                </p>
            </div>
            <div class="sm:text-right shrink-0">
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold border {{ $isDisetujui ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200' }}">
                    {{ $isDisetujui ? 'BERSEDIA / DISETUJUI' : 'TIDAK BERSEDIA / DITOLAK' }}
                </span>
                <p class="font-mono text-xs font-bold text-slate-800 mt-2">No: {{ $persetujuan->no_surat_keterangan }}</p>
                <p class="text-[11px] text-slate-500">Tanggal: {{ $persetujuan->updated_at?->format('d F Y') ?? now()->format('d F Y') }}</p>
            </div>
        </div>

        {{-- Judul Dokumen --}}
        <div class="text-center py-1">
            <h3 class="text-lg font-extrabold uppercase tracking-wide text-slate-900 underline underline-offset-4">
                {{ $judulSurat }}
            </h3>
            <p class="text-xs text-slate-500 mt-1.5">
                Menindaklanjuti Rekomendasi Distribusi Dinas Kesehatan Nomor <span class="font-semibold text-slate-700">#{{ $rekomendasi?->id ?? '-' }}</span>
            </p>
        </div>

        {{-- Pernyataan --}}
        <div class="text-sm text-slate-700 leading-relaxed space-y-3">
            <p>
                Yang bertanda tangan di bawah ini mewakili fasilitas kesehatan penyedia:
            </p>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 bg-slate-50 border border-slate-200/80 rounded-xl p-4 text-xs">
                <div>
                    <p class="text-slate-400 font-semibold uppercase text-[10px]">Nama Petugas / Penanggung Jawab</p>
                    <p class="font-bold text-slate-900 mt-0.5">{{ $persetujuan->user?->name ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-slate-400 font-semibold uppercase text-[10px]">Jabatan / Peran</p>
                    <p class="font-bold text-slate-900 mt-0.5">{{ $persetujuan->user?->jabatan ?? ucfirst($persetujuan->user?->role ?? 'Penyedia') }}</p>
                </div>
                <div>
                    <p class="text-slate-400 font-semibold uppercase text-[10px]">Fasilitas Penyedia</p>
                    <p class="font-bold text-slate-900 mt-0.5">{{ $penyediaFaskes?->nama_faskes ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-slate-400 font-semibold uppercase text-[10px]">Jenis Fasilitas</p>
                    <p class="font-bold text-slate-900 mt-0.5">{{ $penyediaFaskes?->jenis ?? '-' }}</p>
                </div>
            </div>

            <p>
                Dengan ini menyatakan
                @if ($isDisetujui)
                    <strong class="text-emerald-700">BERSEDIA</strong> untuk menyuplai bantuan obat darurat
                @else
                    <strong class="text-rose-700">TIDAK BERSEDIA</strong> untuk menyuplai bantuan obat darurat
                @endif
                kepada fasilitas kesehatan peminta berikut:
            </p>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 bg-slate-50 border border-slate-200/80 rounded-xl p-4 text-xs">
                <div>
                    <p class="text-slate-400 font-semibold uppercase text-[10px]">Fasilitas Kesehatan Peminta</p>
                    <p class="font-bold text-slate-900 mt-0.5">{{ $pemintaFaskes?->nama_faskes ?? '-' }}</p>
                    <p class="text-slate-500">{{ $pemintaFaskes?->alamat ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-slate-400 font-semibold uppercase text-[10px]">Nomor Permintaan &amp; Urgensi</p>
                    <p class="font-bold text-slate-900 mt-0.5">Permintaan #{{ $permintaan?->id ?? '-' }}</p>
                    <p class="text-slate-500">Tingkat Urgensi: {{ $permintaan?->urgensi?->nama_level ?? '-' }}</p>
                </div>
            </div>

            {{-- Tabel Rincian Obat --}}
            <div class="border border-slate-200 rounded-xl overflow-hidden">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="px-4 py-2.5">Nama Obat</th>
                            <th class="px-4 py-2.5">Jumlah Diminta</th>
                            <th class="px-4 py-2.5">Satuan</th>
                            <th class="px-4 py-2.5">Batch / Kedaluwarsa (Sumber)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($permintaan?->items ?? [] as $item)
                            <tr>
                                <td class="px-4 py-2.5 font-semibold text-slate-900">{{ $item->nama_obat }}</td>
                                <td class="px-4 py-2.5">{{ $item->qty }}</td>
                                <td class="px-4 py-2.5">{{ $item->satuan }}</td>
                                <td class="px-4 py-2.5 font-mono text-slate-600">
                                    @if ($obatDitawarkan && mb_strtolower(trim($item->nama_obat)) === mb_strtolower(trim($obatDitawarkan->nama_obat)))
                                        {{ $penawaranItem?->stok?->no_batch ?? '-' }}
                                        / {{ $penawaranItem?->tgl_kadaluwarsa?->format('d M Y') ?? '-' }}
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-3 text-center text-slate-400">Tidak ada rincian item obat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Catatan / Alasan --}}
            <div class="rounded-xl border p-4 text-xs {{ $isDisetujui ? 'bg-emerald-50/60 border-emerald-200' : 'bg-rose-50/60 border-rose-200' }}">
                <p class="font-bold uppercase tracking-wider text-[10px] {{ $isDisetujui ? 'text-emerald-700' : 'text-rose-700' }}">
                    {{ $isDisetujui ? 'Catatan Kesediaan' : 'Alasan Penolakan / Catatan' }}
                </p>
                <p class="text-slate-800 mt-1 whitespace-pre-line">
                    {{ $persetujuan->catatan ?: ($isDisetujui ? 'Stok obat tersedia dan siap disalurkan sesuai rekomendasi Dinas Kesehatan.' : 'Mohon maaf, saat ini stok belum dapat disalurkan.') }}
                </p>
            </div>

            <p class="text-xs text-slate-500">
                Demikian surat keterangan ini dibuat secara otomatis melalui sistem MedStock.id pada {{ $persetujuan->created_at?->format('d F Y, H:i') }} WIB untuk dipergunakan sebagaimana mestinya.
            </p>
        </div>

        {{-- Kolom Tanda Tangan --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-8 pt-6 text-xs text-center">
            <div>
                <p class="text-slate-500">Mengetahui, Dinas Kesehatan</p>
                <div class="h-16"></div>
                <p class="font-bold text-slate-900 underline underline-offset-2">{{ $rekomendasi?->dinkesUser?->name ?? 'Koordinator Distribusi' }}</p>
                <p class="text-slate-500">{{ $rekomendasi?->dinkesUser?->jabatan ?? 'Dinas Kesehatan' }}</p>
            </div>
            <div>
                <p class="text-slate-500">{{ $penyediaFaskes?->nama_faskes ?? 'Fasilitas Penyedia' }}</p>
                <div class="h-16"></div>
                <p class="font-bold text-slate-900 underline underline-offset-2">{{ $persetujuan->user?->name ?? 'Petugas Penyedia' }}</p>
                <p class="text-slate-500">{{ $persetujuan->user?->jabatan ?? 'Penyedia Obat' }}</p>
            </div>
        </div>
    </div>
</div>
@endsection
