@extends('layouts.dashboard')

@section('title', 'Berita Acara Penerimaan - MedStock.id')

@section('dashboard_content')
<div class="space-y-6 surat-jalan-print">
    <!-- Header -->
    <div class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200/80 shadow-2xs relative overflow-hidden print-card print:p-4">
        <div class="absolute inset-y-0 right-0 w-72 bg-gradient-to-l from-teal-50/90 to-transparent pointer-events-none print:hidden"></div>
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 relative">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <span class="text-xs font-semibold uppercase tracking-wider text-teal-600">Berita Acara Penerimaan</span>
                    <span id="header-badge" class="hidden px-2.5 py-0.5 rounded-full text-[11px] font-semibold"></span>
                </div>
                <h1 id="judul-bap" class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Pengiriman #{{ $pengirimanId }}</h1>
                <p id="subjudul-bap" class="text-xs sm:text-sm text-slate-500 mt-1 print:hidden">
                    Memuat data surat jalan dan berita acara penerimaan...
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5 shrink-0 print:hidden">
                <a
                    href="{{ route('pengiriman.tracking', $pengirimanId) }}"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white border border-slate-200 hover:border-teal-300 text-slate-700 text-xs sm:text-sm font-semibold transition"
                >
                    Kembali ke Tracking
                </a>
                <a
                    href="{{ route('berita-acara.index') }}"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white border border-slate-200 hover:border-teal-300 text-slate-700 text-xs sm:text-sm font-semibold transition"
                >
                    Riwayat Berita Acara
                </a>
                <button
                    id="btn-cetak"
                    type="button"
                    onclick="window.print()"
                    class="hidden inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs sm:text-sm font-semibold transition cursor-pointer"
                >
                    Cetak Dokumen
                </button>
                <a
                    id="btn-lapor-bermasalah"
                    href="{{ route('laporan-bermasalah.index') }}"
                    class="hidden inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs sm:text-sm font-semibold transition"
                >
                    Laporkan Obat Bermasalah
                </a>
            </div>
        </div>
    </div>

    <!-- Pesan -->
    <div id="pesan" class="hidden rounded-xl border px-4 py-3 text-xs sm:text-sm print:hidden" role="alert"></div>

    <!-- Ringkasan Kuantitas -->
    <div id="panel-ringkasan" class="hidden grid grid-cols-2 lg:grid-cols-4 gap-4 print:grid-cols-4 print-card">
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-2xs">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Dikirim</div>
            <div id="sum-dikirim" class="text-2xl font-extrabold text-slate-900 mt-1">0</div>
        </div>
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-2xs">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Diterima</div>
            <div id="sum-diterima" class="text-2xl font-extrabold text-teal-700 mt-1">0</div>
        </div>
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-2xs">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Kondisi Baik</div>
            <div id="sum-baik" class="text-2xl font-extrabold text-emerald-700 mt-1">0</div>
        </div>
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-2xs">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Kondisi Rusak</div>
            <div id="sum-rusak" class="text-2xl font-extrabold text-red-600 mt-1">0</div>
        </div>
    </div>

    <!-- Info Surat Jalan -->
    <div id="panel-info" class="hidden bg-white rounded-2xl p-6 border border-slate-200/80 shadow-2xs print-card print:p-4">
        <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-4">Informasi Surat Jalan</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 text-xs sm:text-sm print:grid-cols-3">
            <div><span class="text-slate-400 block text-[11px]">No. Surat Jalan</span><span id="info-sj" class="font-bold font-mono text-slate-900">-</span></div>
            <div><span class="text-slate-400 block text-[11px]">Penyedia (Dari)</span><span id="info-dari" class="font-bold text-slate-800">-</span></div>
            <div><span class="text-slate-400 block text-[11px]">Faskes Peminta (Menuju)</span><span id="info-menuju" class="font-bold text-slate-800">-</span></div>
            <div><span class="text-slate-400 block text-[11px]">Kurir &amp; Kendaraan</span><span id="info-kurir" class="text-slate-700">-</span></div>
            <div><span class="text-slate-400 block text-[11px]">Tanggal Kirim</span><span id="info-tgl-kirim" class="text-slate-700 font-mono">-</span></div>
        </div>
    </div>

    <!-- Status Belum Tersedia -->
    <div id="panel-belum-siap" class="hidden bg-amber-50 border border-amber-200 rounded-2xl p-6 text-amber-800 text-xs sm:text-sm">
        <div class="font-bold mb-1">Berita Acara Belum Tersedia</div>
        <p id="teks-belum-siap"></p>
    </div>

    <!-- Form / Detail Berita Acara -->
    <div id="panel-konten" class="hidden space-y-6">
        <!-- Metadata Penerimaan (Layar / Interaktif) -->
        <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-2xs space-y-4 print:hidden">
            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400">Detail Dokumen Penerimaan</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="input-tgl" class="block text-xs font-semibold text-slate-600 mb-1.5">Tanggal &amp; Waktu Penerimaan (kosongkan = sekarang)</label>
                    <input
                        id="input-tgl"
                        type="datetime-local"
                        class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-xs sm:text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-teal-500 disabled:bg-slate-50 disabled:text-slate-500"
                    >
                </div>
                <div>
                    <label for="input-lampiran" class="block text-xs font-semibold text-slate-600 mb-1.5">Lampiran Pendukung (PDF / JPG / PNG, maks. 5 MB, opsional)</label>
                    <div id="lampiran-existing" class="hidden mb-2 flex flex-wrap items-center gap-3 text-xs">
                        <a id="link-lampiran-lihat" href="#" target="_blank" rel="noopener" class="font-semibold text-teal-700 hover:underline">Lihat Lampiran</a>
                        <a id="link-lampiran-unduh" href="#" class="font-semibold text-slate-600 hover:underline">Unduh</a>
                        <span id="nama-lampiran" class="text-slate-400 truncate max-w-xs"></span>
                        <label id="wrap-hapus-lampiran" class="hidden inline-flex items-center gap-1.5 text-red-600 cursor-pointer">
                            <input id="chk-hapus-lampiran" type="checkbox" class="rounded border-slate-300 text-red-600">
                            <span>Hapus lampiran</span>
                        </label>
                    </div>
                    <input
                        id="input-lampiran"
                        type="file"
                        accept=".pdf,.jpg,.jpeg,.png"
                        class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-teal-50 file:text-teal-700 hover:file:bg-teal-100"
                    >
                    <p id="lampiran-kosong" class="hidden text-xs text-slate-400">Tidak ada file lampiran.</p>
                </div>
            </div>
            <div>
                <label for="input-catatan" class="block text-xs font-semibold text-slate-600 mb-1.5">Catatan Penerimaan (opsional)</label>
                <textarea
                    id="input-catatan"
                    rows="2"
                    maxlength="1000"
                    placeholder="Contoh: Diterima oleh petugas instalasi farmasi dalam keadaan tersegel..."
                    class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-xs sm:text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-teal-500 disabled:bg-slate-50 disabled:text-slate-500"
                ></textarea>
            </div>
        </div>

        <!-- Metadata Penerimaan (Khusus Cetak) -->
        <div class="hidden print:block bg-white rounded-2xl p-4 border border-slate-200 print-card">
            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">Detail Dokumen Penerimaan</h2>
            <div class="grid grid-cols-3 gap-4 text-xs">
                <div>
                    <span class="text-slate-400 block text-[11px]">Tanggal &amp; Waktu Penerimaan</span>
                    <span id="print-tgl" class="font-semibold font-mono text-slate-900">-</span>
                </div>
                <div>
                    <span class="text-slate-400 block text-[11px]">Lampiran Pendukung</span>
                    <span id="print-lampiran" class="font-semibold text-slate-800 break-all">-</span>
                </div>
                <div>
                    <span class="text-slate-400 block text-[11px]">Dicatat Oleh</span>
                    <span id="print-oleh" class="font-semibold text-slate-800">-</span>
                </div>
            </div>
            <div class="mt-3 pt-3 border-t border-slate-100 text-xs">
                <span class="text-slate-400 block text-[11px]">Catatan Penerimaan</span>
                <p id="print-catatan" class="text-slate-800 mt-0.5">-</p>
            </div>
        </div>

        <!-- Daftar Item Obat -->
        <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-2xs space-y-4 print-card print:p-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400">Daftar Item Obat Diterima</h2>
                    <p class="text-xs text-slate-500 mt-0.5 print:hidden">
                        Jika ada item yang sebagian rusak, gunakan tombol <strong>Split Rusak</strong> untuk memecah menjadi baris Baik dan baris Rusak.
                    </p>
                </div>
                <button
                    id="btn-tambah-baris"
                    type="button"
                    class="hidden inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-teal-50 hover:bg-teal-100 text-teal-700 text-xs font-semibold transition print:hidden"
                >
                    + Tambah Baris Item
                </button>
            </div>

            <div class="overflow-x-auto print:hidden">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 border-y border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="px-3 py-3">Nama Obat</th>
                            <th class="px-3 py-3 w-28">Satuan</th>
                            <th class="px-3 py-3 w-28">Qty Dikirim</th>
                            <th class="px-3 py-3 w-28">Qty Diterima</th>
                            <th class="px-3 py-3 w-32">Kondisi</th>
                            <th class="px-3 py-3">Catatan Item</th>
                            <th id="th-aksi" class="px-3 py-3 w-28 text-right print:hidden">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="items-body" class="divide-y divide-slate-100 text-xs sm:text-sm"></tbody>
                </table>
            </div>

            <!-- Tabel Item Khusus Cetak (teks penuh tanpa kotak input) -->
            <table class="hidden print:table w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-y border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="px-3 py-2.5">Nama Obat</th>
                        <th class="px-3 py-2.5">Satuan</th>
                        <th class="px-3 py-2.5 text-right">Qty Dikirim</th>
                        <th class="px-3 py-2.5 text-right">Qty Diterima</th>
                        <th class="px-3 py-2.5">Kondisi</th>
                        <th class="px-3 py-2.5">Catatan Item</th>
                    </tr>
                </thead>
                <tbody id="items-body-print" class="divide-y divide-slate-100 text-xs"></tbody>
            </table>
        </div>

        <!-- Kolom Tanda Tangan (Khusus Cetak) -->
        <div class="hidden print:grid grid-cols-2 gap-8 pt-6 mt-4 print-card text-xs text-slate-700">
            <div class="text-center">
                <p class="text-slate-500">Pihak Pengirim (Penyedia)</p>
                <p id="print-ttd-dari" class="font-semibold text-slate-900 mt-0.5">-</p>
                <div class="h-16"></div>
                <div class="border-t border-slate-300 w-48 mx-auto pt-1 text-[11px] text-slate-500">Nama &amp; Tanda Tangan</div>
            </div>
            <div class="text-center">
                <p class="text-slate-500">Pihak Penerima (Faskes Peminta)</p>
                <p id="print-ttd-menuju" class="font-semibold text-slate-900 mt-0.5">-</p>
                <div class="h-16"></div>
                <div id="print-ttd-petugas" class="border-t border-slate-300 w-48 mx-auto pt-1 text-[11px] text-slate-700 font-semibold">Nama &amp; Tanda Tangan</div>
            </div>
        </div>

        <!-- Bar Aksi -->
        <div id="panel-aksi" class="hidden flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 bg-white rounded-2xl p-5 border border-slate-200/80 shadow-2xs print:hidden">
            <div class="flex flex-wrap items-center gap-3">
                <button
                    id="btn-simpan"
                    type="button"
                    class="px-5 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs sm:text-sm font-semibold transition disabled:opacity-60"
                >
                    Simpan Draft
                </button>
                <button
                    id="btn-finalkan"
                    type="button"
                    class="hidden px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-semibold transition disabled:opacity-60"
                >
                    Finalkan Berita Acara
                </button>
            </div>
            <button
                id="btn-hapus"
                type="button"
                class="hidden px-5 py-2.5 rounded-xl border border-red-200 bg-red-50 hover:bg-red-100 text-red-700 text-xs sm:text-sm font-semibold transition disabled:opacity-60"
            >
                Hapus Draft
            </button>
        </div>
    </div>
</div>

@push('scripts')
<script>
(function () {
    const PENGIRIMAN_ID = @json($pengirimanId);
    const API_BASE = @json(url('/api/berita-acara'));
    const LOGIN_URL = @json(route('login'));
    const TRACKING_URL = @json(route('pengiriman.tracking', $pengirimanId));

    let state = null;
    let rows = [];
    let isEditable = false;

    const $ = (id) => document.getElementById(id);

    function getCsrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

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

    function toInput(s) {
        return s ? s.replace(' ', 'T').slice(0, 16) : '';
    }

    function nowInput() {
        const d = new Date();
        const pad = (n) => String(n).padStart(2, '0');
        return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()) + 'T' + pad(d.getHours()) + ':' + pad(d.getMinutes());
    }

    function tampilPesan(teks, sukses) {
        const el = $('pesan');
        el.className = 'rounded-xl border px-4 py-3 text-xs sm:text-sm ' + (sukses
            ? 'bg-emerald-50 border-emerald-200 text-emerald-700'
            : 'bg-red-50 border-red-200 text-red-700');
        el.textContent = teks;
        el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    async function apiFetch(method, url, body, isFormData) {
        const headers = {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': getCsrfToken(),
            'X-Requested-With': 'XMLHttpRequest',
        };
        if (!isFormData && body !== undefined) {
            headers['Content-Type'] = 'application/json';
        }

        const res = await fetch(url, {
            method: method,
            credentials: 'same-origin',
            headers: headers,
            body: body === undefined ? undefined : (isFormData ? body : JSON.stringify(body)),
        });

        if (res.status === 401) {
            window.location.href = LOGIN_URL;
            throw new Error('Sesi berakhir. Mengalihkan ke login...');
        }

        const json = await res.json().catch(function () { return {}; });

        if (!res.ok) {
            let msg = json.message || 'Terjadi kesalahan pada server.';
            if (json.errors) {
                const first = Object.values(json.errors)[0];
                if (first && first[0]) msg = first[0];
            }
            throw new Error(msg);
        }

        return json;
    }

    async function muat() {
        try {
            const json = await apiFetch('GET', API_BASE + '/pengiriman/' + PENGIRIMAN_ID);
            state = json.data;
            renderAll();
        } catch (e) {
            $('subjudul-bap').textContent = 'Tidak dapat memuat data berita acara.';
            tampilPesan(e.message, false);
        }
    }

    function hitungRingkasan() {
        let totalDikirim = 0, totalDiterima = 0, totalBaik = 0, totalRusak = 0;
        rows.forEach(function (r) {
            const dk = Math.max(0, parseInt(r.qty_dikirim, 10) || 0);
            const dt = Math.max(0, parseInt(r.qty_diterima, 10) || 0);
            totalDikirim += dk;
            totalDiterima += dt;
            if (r.kondisi === 'rusak') totalRusak += dt;
            else totalBaik += dt;
        });
        $('sum-dikirim').textContent = totalDikirim;
        $('sum-diterima').textContent = totalDiterima;
        $('sum-baik').textContent = totalBaik;
        $('sum-rusak').textContent = totalRusak;
    }

    function renderAll() {
        const info = state.info || {};
        const bap = state.berita_acara;
        const izin = state.izin || {};

        // Info surat jalan
        $('info-sj').textContent = info.no_surat_jalan || ('Pengiriman #' + PENGIRIMAN_ID);
        $('info-dari').textContent = info.dari || '-';
        $('info-menuju').textContent = info.menuju || '-';
        $('info-kurir').textContent = info.kurir
            ? info.kurir.nama + ' (' + info.kurir.jenis_kendaraan + ' ' + info.kurir.plat_nomor + ')'
            : '-';
        $('info-tgl-kirim').textContent = fmt(info.tgl_kirim);
        $('panel-info').classList.remove('hidden');

        // Header & status badge
        const badge = $('header-badge');
        if (bap) {
            const isFinal = bap.status === 'final';
            $('judul-bap').textContent = bap.no_berita_acara;
            $('subjudul-bap').textContent = isFinal
                ? 'Dokumen telah difinalkan pada ' + fmt(bap.finalized_at) + ' dan terkunci.'
                : 'Berstatus Draft. Faskes peminta masih dapat mengubah kondisi, jumlah diterima, lampiran, atau menghapus draft ini.';
            badge.textContent = bap.status_label;
            badge.className = 'px-2.5 py-0.5 rounded-full text-[11px] font-semibold ' + (isFinal
                ? 'bg-emerald-100 text-emerald-700'
                : 'bg-amber-100 text-amber-700');
            $('btn-cetak').classList.remove('hidden');
        } else {
            $('judul-bap').textContent = 'Buat Berita Acara - ' + (info.no_surat_jalan || ('Pengiriman #' + PENGIRIMAN_ID));
            $('subjudul-bap').textContent = 'Catat jumlah obat yang benar-benar diterima serta kondisinya (Baik/Rusak).';
            badge.textContent = 'Belum Dibuat';
            badge.className = 'px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-600';
            $('btn-cetak').classList.add('hidden');
        }

        // Jika belum ada BAP dan user tidak boleh membuat
        if (!bap && !izin.boleh_buat) {
            $('panel-konten').classList.add('hidden');
            $('panel-ringkasan').classList.add('hidden');
            $('panel-belum-siap').classList.remove('hidden');
            $('teks-belum-siap').textContent = !state.barang_diterima
                ? 'Berita acara penerimaan baru dapat dibuat setelah status tracking pengiriman mencapai "Barang Diterima".'
                : 'Belum ada berita acara penerimaan yang dibuat oleh faskes peminta untuk pengiriman ini.';
            return;
        }

        $('panel-belum-siap').classList.add('hidden');
        $('panel-konten').classList.remove('hidden');
        $('panel-ringkasan').classList.remove('hidden');

        isEditable = Boolean(izin.boleh_buat || izin.boleh_ubah);

        // Isi metadata (kosongkan tanggal saat buat baru agar memakai waktu server, sama seperti PBI-16)
        $('input-tgl').value = bap ? toInput(bap.tgl_penerimaan) : '';
        $('input-tgl').disabled = !isEditable;
        $('input-catatan').value = bap ? (bap.catatan || '') : '';
        $('input-catatan').disabled = !isEditable;

        // Lampiran
        const lampiran = bap ? bap.lampiran : null;
        $('input-lampiran').value = '';
        $('chk-hapus-lampiran').checked = false;
        if (lampiran) {
            $('lampiran-existing').classList.remove('hidden');
            $('link-lampiran-lihat').href = lampiran.url;
            $('link-lampiran-unduh').href = lampiran.download_url;
            $('nama-lampiran').textContent = lampiran.nama;
            $('wrap-hapus-lampiran').classList.toggle('hidden', !isEditable);
            $('lampiran-kosong').classList.add('hidden');
        } else {
            $('lampiran-existing').classList.add('hidden');
            $('lampiran-kosong').classList.toggle('hidden', isEditable);
        }
        $('input-lampiran').classList.toggle('hidden', !isEditable);

        // Baris item
        if (bap && Array.isArray(bap.items)) {
            rows = bap.items.map(function (it) {
                return {
                    permintaan_item_id: it.permintaan_item_id,
                    nama_obat: it.nama_obat,
                    satuan: it.satuan,
                    qty_dikirim: it.qty_dikirim,
                    qty_diterima: it.qty_diterima,
                    kondisi: it.kondisi,
                    catatan: it.catatan || '',
                };
            });
        } else {
            rows = (state.default_items || []).map(function (it) { return Object.assign({}, it); });
            if (!rows.length) {
                rows.push({ permintaan_item_id: null, nama_obat: '', satuan: 'Box', qty_dikirim: 0, qty_diterima: 0, kondisi: 'baik', catatan: '' });
            }
        }

        // Isi metadata cetak
        $('print-tgl').textContent = bap ? fmt(bap.tgl_penerimaan) : '-';
        $('print-lampiran').textContent = lampiran ? lampiran.nama : 'Tidak ada lampiran';
        $('print-oleh').textContent = (bap && bap.dibuat_oleh) ? bap.dibuat_oleh.name : '-';
        $('print-catatan').textContent = (bap && bap.catatan) ? bap.catatan : '-';
        $('print-ttd-dari').textContent = info.dari || '-';
        $('print-ttd-menuju').textContent = info.menuju || '-';
        $('print-ttd-petugas').textContent = (bap && bap.dibuat_oleh) ? bap.dibuat_oleh.name : 'Nama & Tanda Tangan';

        // Kontrol tombol
        const btnLapor = $('btn-lapor-bermasalah');
        if (bap && bap.izin && bap.izin.boleh_lapor_bermasalah) {
            btnLapor.href = @json(route('laporan-bermasalah.index')) + '?berita_acara_id=' + bap.id;
            btnLapor.classList.remove('hidden');
        } else {
            btnLapor.classList.add('hidden');
        }
        $('btn-tambah-baris').classList.toggle('hidden', !isEditable);
        $('th-aksi').classList.toggle('hidden', !isEditable);
        $('panel-aksi').classList.toggle('hidden', !isEditable);
        $('btn-simpan').textContent = bap ? 'Simpan Perubahan Draft' : 'Simpan Sebagai Draft';
        $('btn-finalkan').classList.toggle('hidden', !izin.boleh_finalkan);
        $('btn-hapus').classList.toggle('hidden', !izin.boleh_hapus);

        renderRows();
    }

    function renderRows() {
        const tbody = $('items-body');
        if (!isEditable) {
            tbody.innerHTML = rows.map(function (r) {
                const badge = r.kondisi === 'rusak'
                    ? '<span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-red-100 text-red-700">Rusak</span>'
                    : '<span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-700">Baik</span>';
                return '<tr>' +
                    '<td class="px-3 py-3 font-semibold text-slate-900">' + esc(r.nama_obat) + '</td>' +
                    '<td class="px-3 py-3 text-slate-600">' + esc(r.satuan) + '</td>' +
                    '<td class="px-3 py-3 font-mono text-slate-700">' + esc(r.qty_dikirim) + '</td>' +
                    '<td class="px-3 py-3 font-mono font-bold text-slate-900">' + esc(r.qty_diterima) + '</td>' +
                    '<td class="px-3 py-3">' + badge + '</td>' +
                    '<td class="px-3 py-3 text-slate-600">' + esc(r.catatan || '-') + '</td>' +
                '</tr>';
            }).join('');
            hitungRingkasan();
            renderPrintRows();
            return;
        }

        tbody.innerHTML = rows.map(function (r, idx) {
            return '<tr>' +
                '<td class="px-2 py-2.5"><input type="text" data-idx="' + idx + '" data-field="nama_obat" value="' + esc(r.nama_obat) + '" placeholder="Nama obat" class="w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs focus:outline-none focus:ring-2 focus:ring-teal-500"></td>' +
                '<td class="px-2 py-2.5"><input type="text" data-idx="' + idx + '" data-field="satuan" value="' + esc(r.satuan) + '" placeholder="Box" class="w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs focus:outline-none focus:ring-2 focus:ring-teal-500"></td>' +
                '<td class="px-2 py-2.5"><input type="number" min="0" data-idx="' + idx + '" data-field="qty_dikirim" value="' + esc(r.qty_dikirim) + '" class="w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-mono focus:outline-none focus:ring-2 focus:ring-teal-500"></td>' +
                '<td class="px-2 py-2.5"><input type="number" min="0" data-idx="' + idx + '" data-field="qty_diterima" value="' + esc(r.qty_diterima) + '" class="w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-mono focus:outline-none focus:ring-2 focus:ring-teal-500"></td>' +
                '<td class="px-2 py-2.5">' +
                    '<select data-idx="' + idx + '" data-field="kondisi" class="w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs bg-white focus:outline-none focus:ring-2 focus:ring-teal-500">' +
                        '<option value="baik"' + (r.kondisi === 'baik' ? ' selected' : '') + '>Baik</option>' +
                        '<option value="rusak"' + (r.kondisi === 'rusak' ? ' selected' : '') + '>Rusak</option>' +
                    '</select>' +
                '</td>' +
                '<td class="px-2 py-2.5"><input type="text" data-idx="' + idx + '" data-field="catatan" value="' + esc(r.catatan) + '" placeholder="Keterangan (opsional)" class="w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs focus:outline-none focus:ring-2 focus:ring-teal-500"></td>' +
                '<td class="px-2 py-2.5 text-right whitespace-nowrap print:hidden">' +
                    '<button type="button" data-aksi="split" data-idx="' + idx + '" class="text-[11px] font-semibold text-teal-700 hover:underline mr-2 cursor-pointer" title="Tambah baris kondisi Rusak untuk obat yang sama">Split Rusak</button>' +
                    (rows.length > 1
                        ? '<button type="button" data-aksi="hapus-baris" data-idx="' + idx + '" class="text-[11px] font-semibold text-red-600 hover:underline">Hapus</button>'
                        : '') +
                '</td>' +
            '</tr>';
        }).join('');

        hitungRingkasan();
        renderPrintRows();
    }

    function renderPrintRows() {
        const tbodyPrint = $('items-body-print');
        if (!tbodyPrint) return;
        tbodyPrint.innerHTML = rows.map(function (r) {
            const kondisi = r.kondisi === 'rusak'
                ? '<span class="font-semibold text-red-700">Rusak</span>'
                : '<span class="font-semibold text-emerald-700">Baik</span>';
            return '<tr>' +
                '<td class="px-3 py-2.5 font-semibold text-slate-900">' + esc(r.nama_obat || '-') + '</td>' +
                '<td class="px-3 py-2.5 text-slate-700">' + esc(r.satuan || '-') + '</td>' +
                '<td class="px-3 py-2.5 text-right font-mono text-slate-700">' + esc(r.qty_dikirim) + '</td>' +
                '<td class="px-3 py-2.5 text-right font-mono font-bold text-slate-900">' + esc(r.qty_diterima) + '</td>' +
                '<td class="px-3 py-2.5">' + kondisi + '</td>' +
                '<td class="px-3 py-2.5 text-slate-700">' + esc(r.catatan || '-') + '</td>' +
            '</tr>';
        }).join('');
    }

    $('items-body').addEventListener('input', function (ev) {
        const el = ev.target;
        if (!el.dataset.field) return;
        const idx = parseInt(el.dataset.idx, 10);
        const field = el.dataset.field;
        rows[idx][field] = (field === 'qty_dikirim' || field === 'qty_diterima')
            ? parseInt(el.value, 10) || 0
            : el.value;
        hitungRingkasan();
        renderPrintRows();
    });

    $('items-body').addEventListener('change', function (ev) {
        const el = ev.target;
        if (el.dataset.field === 'kondisi') {
            rows[parseInt(el.dataset.idx, 10)].kondisi = el.value;
            hitungRingkasan();
            renderPrintRows();
        }
    });

    $('items-body').addEventListener('click', function (ev) {
        const btn = ev.target.closest('button[data-aksi]');
        if (!btn) return;
        const idx = parseInt(btn.dataset.idx, 10);

        if (btn.dataset.aksi === 'split') {
            const asal = rows[idx];
            rows.splice(idx + 1, 0, {
                permintaan_item_id: asal.permintaan_item_id,
                nama_obat: asal.nama_obat,
                satuan: asal.satuan,
                qty_dikirim: 0,
                qty_diterima: 0,
                kondisi: 'rusak',
                catatan: '',
            });
            renderRows();
        } else if (btn.dataset.aksi === 'hapus-baris' && rows.length > 1) {
            rows.splice(idx, 1);
            renderRows();
        }
    });

    $('btn-tambah-baris').addEventListener('click', function () {
        rows.push({
            permintaan_item_id: null,
            nama_obat: '',
            satuan: 'Box',
            qty_dikirim: 0,
            qty_diterima: 0,
            kondisi: 'baik',
            catatan: '',
        });
        renderRows();
    });

    // Simpan Draft (POST untuk baru, POST + _method=PUT untuk ubah agar mendukung upload lampiran)
    $('btn-simpan').addEventListener('click', async function () {
        const btn = this;
        btn.disabled = true;
        try {
            const bap = state.berita_acara;
            const fd = new FormData();
            if (!bap) {
                fd.append('pengiriman_id', String(PENGIRIMAN_ID));
            } else {
                fd.append('_method', 'PUT');
                if ($('chk-hapus-lampiran').checked) {
                    fd.append('hapus_lampiran', '1');
                }
            }

            if ($('input-tgl').value) fd.append('tgl_penerimaan', $('input-tgl').value);
            fd.append('catatan', $('input-catatan').value || '');
            fd.append('items', JSON.stringify(rows));

            const fileInput = $('input-lampiran');
            if (fileInput.files && fileInput.files[0]) {
                fd.append('lampiran', fileInput.files[0]);
            }

            const url = bap ? (API_BASE + '/' + bap.id) : API_BASE;
            const res = await apiFetch('POST', url, fd, true);
            tampilPesan(res.message || 'Draft berita acara berhasil disimpan.', true);
            await muat();
        } catch (e) {
            tampilPesan(e.message, false);
        } finally {
            btn.disabled = false;
        }
    });

    // Finalkan Berita Acara
    $('btn-finalkan').addEventListener('click', async function () {
        const bap = state.berita_acara;
        if (!bap) return;
        if (!confirm('Finalkan berita acara ini? Setelah final, data akan terkunci dan tidak dapat diubah maupun dihapus.')) return;

        const btn = this;
        btn.disabled = true;
        try {
            const res = await apiFetch('PATCH', API_BASE + '/' + bap.id + '/finalkan');
            tampilPesan(res.message || 'Berita acara berhasil difinalkan.', true);
            await muat();
        } catch (e) {
            tampilPesan(e.message, false);
        } finally {
            btn.disabled = false;
        }
    });

    // Hapus Draft
    $('btn-hapus').addEventListener('click', async function () {
        const bap = state.berita_acara;
        if (!bap) return;
        if (!confirm('Hapus draft berita acara ini? Tindakan tidak dapat dibatalkan.')) return;

        const btn = this;
        btn.disabled = true;
        try {
            const res = await apiFetch('DELETE', API_BASE + '/' + bap.id);
            tampilPesan(res.message || 'Draft berita acara berhasil dihapus.', true);
            setTimeout(function () { window.location.href = TRACKING_URL; }, 800);
        } catch (e) {
            tampilPesan(e.message, false);
            btn.disabled = false;
        }
    });

    muat();
})();
</script>
@endpush
@endsection
