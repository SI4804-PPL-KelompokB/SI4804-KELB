@extends('layouts.dashboard')

@section('title', 'Berita Acara Penerimaan - MedStock.id')

@section('dashboard_content')
<div class="space-y-6">
    <!-- Header -->
    <div class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200/80 shadow-2xs relative overflow-hidden">
        <div class="absolute inset-y-0 right-0 w-72 bg-gradient-to-l from-teal-50/90 to-transparent pointer-events-none"></div>
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 relative">
            <div>
                <div class="text-xs font-semibold uppercase tracking-wider text-teal-600 mb-1">Penutup Distribusi</div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Riwayat Berita Acara Penerimaan</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">
                    Daftar dokumen penerimaan obat berdasarkan surat jalan, termasuk kondisi barang (baik/rusak) dan lampiran pendukung.
                </p>
            </div>
            <div class="flex items-center gap-3 shrink-0">
                <a
                    href="{{ route('pengiriman.index') }}"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs sm:text-sm font-semibold transition"
                >
                    Lihat Daftar Pengiriman
                </a>
            </div>
        </div>
    </div>

    <!-- Pesan -->
    <div id="pesan" class="hidden rounded-xl border px-4 py-3 text-xs sm:text-sm" role="alert"></div>

    <!-- Filter & Pencarian -->
    <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-2xs">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="sm:col-span-2">
                <label for="filter-search" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1.5">Cari No. Berita Acara / Surat Jalan</label>
                <input
                    id="filter-search"
                    type="text"
                    placeholder="Contoh: BAP-2026... atau SJ-2026..."
                    class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-xs sm:text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-teal-500"
                >
            </div>
            <div>
                <label for="filter-status" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1.5">Status Dokumen</label>
                <select
                    id="filter-status"
                    class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-xs sm:text-sm text-slate-700 bg-white focus:outline-none focus:ring-2 focus:ring-teal-500"
                >
                    <option value="">Semua Status</option>
                    <option value="draft">Draft</option>
                    <option value="final">Final</option>
                </select>
            </div>
        </div>
    </div>

    <!-- Tabel Riwayat -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="px-5 py-3.5">No. Berita Acara</th>
                        <th class="px-5 py-3.5">Surat Jalan &amp; Rute</th>
                        <th class="px-5 py-3.5">Tgl Penerimaan</th>
                        <th class="px-5 py-3.5">Ringkasan Barang</th>
                        <th class="px-5 py-3.5">Lampiran</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody id="tabel-body" class="divide-y divide-slate-100 text-xs sm:text-sm">
                    <tr>
                        <td colspan="7" class="px-5 py-10 text-center text-slate-400">Memuat riwayat berita acara...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

@push('scripts')
<script>
(function () {
    const API_URL = @json(url('/api/berita-acara'));
    const LOGIN_URL = @json(route('login'));
    const BASE_PENGIRIMAN_URL = @json(url('/pengiriman'));

    const $ = (id) => document.getElementById(id);

    function esc(v) {
        if (v === null || v === undefined) return '';
        return String(v)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function fmt(s) {
        if (!s) return '-';
        const parts = s.split(' ');
        const d = parts[0].split('-');
        return d[2] + '/' + d[1] + '/' + d[0] + ' ' + (parts[1] || '').slice(0, 5);
    }

    function tampilPesan(teks, sukses) {
        const el = $('pesan');
        el.className = 'rounded-xl border px-4 py-3 text-xs sm:text-sm ' + (sukses
            ? 'bg-emerald-50 border-emerald-200 text-emerald-700'
            : 'bg-red-50 border-red-200 text-red-700');
        el.textContent = teks;
    }

    async function muat() {
        const params = new URLSearchParams();
        const search = $('filter-search').value.trim();
        const status = $('filter-status').value;
        if (search) params.set('search', search);
        if (status) params.set('status', status);

        try {
            const url = API_URL + (params.toString() ? '?' + params.toString() : '');
            const res = await fetch(url, {
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });

            if (res.status === 401) {
                window.location.href = LOGIN_URL;
                return;
            }

            const json = await res.json();
            if (!res.ok) throw new Error(json.message || 'Gagal memuat riwayat berita acara.');

            render(json.data || []);
        } catch (e) {
            tampilPesan(e.message, false);
            $('tabel-body').innerHTML = '<tr><td colspan="7" class="px-5 py-10 text-center text-red-500">Gagal memuat data.</td></tr>';
        }
    }

    function render(items) {
        if (!items.length) {
            $('tabel-body').innerHTML = '<tr><td colspan="7" class="px-5 py-10 text-center text-slate-400">Belum ada berita acara penerimaan yang tercatat.</td></tr>';
            return;
        }

        $('tabel-body').innerHTML = items.map(function (bap) {
            const info = bap.info || {};
            const r = bap.ringkasan || {};
            const isFinal = bap.status === 'final';
            const badge = isFinal
                ? '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border whitespace-nowrap bg-emerald-50 text-emerald-700 border-emerald-200">Final</span>'
                : '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border whitespace-nowrap bg-amber-50 text-amber-700 border-amber-200">Draft</span>';

            const lampiranHtml = bap.lampiran
                ? '<a href="' + esc(bap.lampiran.url) + '" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-xs font-semibold text-teal-700 hover:underline">Lihat File</a>'
                : '<span class="text-xs text-slate-400">-</span>';

            const detailUrl = BASE_PENGIRIMAN_URL + '/' + bap.pengiriman_id + '/berita-acara';
            const trackingUrl = BASE_PENGIRIMAN_URL + '/' + bap.pengiriman_id + '/tracking';
            const labelAksi = (bap.izin && bap.izin.boleh_ubah) ? 'Kelola Draft' : 'Lihat Detail';

            return '<tr class="hover:bg-slate-50/70 transition">' +
                '<td class="px-5 py-4 align-top">' +
                    '<div class="font-bold text-slate-900 font-mono">' + esc(bap.no_berita_acara) + '</div>' +
                    '<div class="text-[11px] text-slate-400 mt-0.5">Oleh: ' + esc(bap.dibuat_oleh ? bap.dibuat_oleh.name : '-') + '</div>' +
                '</td>' +
                '<td class="px-5 py-4 align-top">' +
                    '<div class="font-semibold text-slate-800 font-mono">' + esc(info.no_surat_jalan || ('Pengiriman #' + bap.pengiriman_id)) + '</div>' +
                    '<div class="text-[11px] text-slate-500 mt-0.5">' + esc(info.dari || '-') + ' &rarr; ' + esc(info.menuju || '-') + '</div>' +
                '</td>' +
                '<td class="px-5 py-4 align-top font-mono text-xs text-slate-600">' + fmt(bap.tgl_penerimaan) + '</td>' +
                '<td class="px-5 py-4 align-top text-xs">' +
                    '<div class="text-slate-700 font-semibold">Diterima: ' + (r.total_diterima || 0) + ' / ' + (r.total_dikirim || 0) + '</div>' +
                    '<div class="flex items-center gap-2 mt-1">' +
                        '<span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 font-medium">Baik: ' + (r.total_baik || 0) + '</span>' +
                        '<span class="px-2 py-0.5 rounded bg-red-50 text-red-700 font-medium">Rusak: ' + (r.total_rusak || 0) + '</span>' +
                    '</div>' +
                '</td>' +
                '<td class="px-5 py-4 align-top">' + lampiranHtml + '</td>' +
                '<td class="px-5 py-4 align-top">' + badge + '</td>' +
                '<td class="px-5 py-4 align-top text-right whitespace-nowrap">' +
                    '<div class="inline-flex items-center gap-2">' +
                        '<a href="' + detailUrl + '" class="px-3 py-1.5 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold transition">' + labelAksi + '</a>' +
                        '<a href="' + trackingUrl + '" class="px-3 py-1.5 rounded-lg border border-slate-200 hover:border-teal-300 text-slate-600 text-xs font-semibold transition">Tracking</a>' +
                    '</div>' +
                '</td>' +
            '</tr>';
        }).join('');
    }

    let timer = null;
    $('filter-search').addEventListener('input', function () {
        clearTimeout(timer);
        timer = setTimeout(muat, 300);
    });
    $('filter-status').addEventListener('change', muat);

    muat();
})();
</script>
@endpush
@endsection
