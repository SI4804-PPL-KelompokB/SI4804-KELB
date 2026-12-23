@extends('layouts.dashboard')

@section('title', 'Pelaporan Obat Bermasalah & Retur - MedStock.id')

@section('dashboard_content')
<div class="space-y-6">
    <!-- Header -->
    <div class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200/80 shadow-2xs relative overflow-hidden">
        <div class="absolute inset-y-0 right-0 w-72 bg-gradient-to-l from-teal-50/90 to-transparent pointer-events-none"></div>
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 relative">
            <div>
                <div class="text-xs font-semibold uppercase tracking-wider text-teal-600 mb-1">Penanganan Masalah &amp; Retur</div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Pelaporan Obat Bermasalah &amp; Retur</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">
                    Laporkan obat rusak, kadaluarsa, atau tidak sesuai dari berita acara final, serta pantau status penanganannya hingga retur selesai.
                </p>
            </div>
            <div class="flex items-center gap-3 shrink-0">
                <a
                    href="{{ route('berita-acara.index') }}"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white border border-slate-200 hover:border-teal-300 text-slate-700 text-xs sm:text-sm font-semibold transition"
                >
                    Riwayat Berita Acara
                </a>
                @if ($user->role === 'faskes')
                    <button
                        id="btn-buka-modal"
                        type="button"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs sm:text-sm font-semibold transition cursor-pointer"
                    >
                        + Buat Laporan Baru
                    </button>
                @endif
            </div>
        </div>
    </div>

    <!-- Pesan -->
    <div id="pesan" class="hidden rounded-xl border px-4 py-3 text-xs sm:text-sm" role="alert"></div>

    <!-- Ringkasan -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-2xs">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Laporan</div>
            <div id="stat-total" class="text-2xl font-extrabold text-slate-900 mt-1">0</div>
        </div>
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-2xs">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Belum Ditanggapi</div>
            <div id="stat-dilaporkan" class="text-2xl font-extrabold text-amber-600 mt-1">0</div>
        </div>
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-2xs">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Ditanggapi / Proses Retur</div>
            <div id="stat-proses" class="text-2xl font-extrabold text-teal-700 mt-1">0</div>
        </div>
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-2xs">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Retur Selesai</div>
            <div id="stat-selesai" class="text-2xl font-extrabold text-emerald-700 mt-1">0</div>
        </div>
    </div>

    <!-- Filter -->
    <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-2xs">
        <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
            <div class="sm:col-span-2">
                <label for="filter-search" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1.5">Cari No. Laporan / Obat / BAP / Surat Jalan</label>
                <input
                    id="filter-search"
                    type="text"
                    placeholder="Contoh: LPR-2026..., Epinefrin, BAP-2026..."
                    class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-xs sm:text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-teal-500"
                >
            </div>
            <div>
                <label for="filter-kategori" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1.5">Kategori Masalah</label>
                <select id="filter-kategori" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-xs sm:text-sm text-slate-700 bg-white focus:outline-none focus:ring-2 focus:ring-teal-500">
                    <option value="">Semua Kategori</option>
                    <option value="rusak">Rusak</option>
                    <option value="kadaluarsa">Kadaluarsa</option>
                    <option value="tidak_sesuai">Tidak Sesuai</option>
                </select>
            </div>
            <div>
                <label for="filter-status" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1.5">Status Penanganan</label>
                <select id="filter-status" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-xs sm:text-sm text-slate-700 bg-white focus:outline-none focus:ring-2 focus:ring-teal-500">
                    <option value="">Semua Status</option>
                    <option value="dilaporkan">Belum Ditanggapi</option>
                    <option value="ditanggapi">Ditanggapi</option>
                    <option value="proses_retur">Proses Retur</option>
                    <option value="selesai">Retur Selesai</option>
                </select>
            </div>
        </div>
    </div>

    <!-- Tabel Laporan -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="px-5 py-3.5">No. Laporan</th>
                        <th class="px-5 py-3.5">Berita Acara &amp; Rute</th>
                        <th class="px-5 py-3.5">Obat Bermasalah</th>
                        <th class="px-5 py-3.5">Kategori</th>
                        <th class="px-5 py-3.5">Foto Bukti</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody id="tabel-body" class="divide-y divide-slate-100 text-xs sm:text-sm">
                    <tr>
                        <td colspan="7" class="px-5 py-10 text-center text-slate-400">Memuat daftar laporan obat bermasalah...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Buat Laporan (khusus Faskes) -->
@if ($user->role === 'faskes')
<div id="modal-buat" class="fixed inset-0 z-50 hidden items-center justify-center p-4" role="dialog" aria-modal="true">
    <div id="modal-backdrop" class="absolute inset-0 bg-slate-900/60 backdrop-blur-xs"></div>
    <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-xl border border-slate-200 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100 sticky top-0 bg-white z-10">
            <div>
                <h2 class="text-base font-bold text-slate-900">Buat Laporan Obat Bermasalah</h2>
                <p class="text-xs text-slate-500 mt-0.5">Pilih Berita Acara Penerimaan yang sudah berstatus Final.</p>
            </div>
            <button id="btn-tutup-modal" type="button" class="p-1.5 rounded-lg hover:bg-slate-100 text-slate-500 text-lg leading-none cursor-pointer">&times;</button>
        </div>

        <form id="form-buat" class="p-6 space-y-4">
            <div id="modal-error" class="hidden rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs text-red-700"></div>

            <div>
                <label for="input-bap" class="block text-xs font-semibold text-slate-700 mb-1.5">Berita Acara Penerimaan (Final) <span class="text-red-500">*</span></label>
                <select id="input-bap" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-xs sm:text-sm bg-white focus:outline-none focus:ring-2 focus:ring-teal-500">
                    <option value="">-- Memuat berita acara final --</option>
                </select>
                <p id="hint-bap-kosong" class="hidden text-xs text-amber-700 mt-1">
                    Belum ada Berita Acara berstatus Final. Finalkan Berita Acara terlebih dahulu di menu Berita Acara Penerimaan.
                </p>
            </div>

            <div id="wrap-pilih-item" class="hidden">
                <label for="input-bap-item" class="block text-xs font-semibold text-slate-700 mb-1.5">Pilih Item dari Berita Acara (opsional)</label>
                <select id="input-bap-item" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-xs sm:text-sm bg-white focus:outline-none focus:ring-2 focus:ring-teal-500">
                    <option value="">-- Isi manual / pilih item --</option>
                </select>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="sm:col-span-2">
                    <label for="input-nama-obat" class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Obat <span class="text-red-500">*</span></label>
                    <input id="input-nama-obat" type="text" required maxlength="150" placeholder="Contoh: Epinefrin 1 mg/mL" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-teal-500">
                </div>
                <div>
                    <label for="input-satuan" class="block text-xs font-semibold text-slate-700 mb-1.5">Satuan</label>
                    <input id="input-satuan" type="text" maxlength="50" value="Box" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-teal-500">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="input-jumlah" class="block text-xs font-semibold text-slate-700 mb-1.5">Jumlah Bermasalah <span class="text-red-500">*</span></label>
                    <input id="input-jumlah" type="number" min="1" required value="1" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-xs sm:text-sm font-mono focus:outline-none focus:ring-2 focus:ring-teal-500">
                </div>
                <div>
                    <label for="input-kategori" class="block text-xs font-semibold text-slate-700 mb-1.5">Kategori Masalah <span class="text-red-500">*</span></label>
                    <select id="input-kategori" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-xs sm:text-sm bg-white focus:outline-none focus:ring-2 focus:ring-teal-500">
                        <option value="rusak">Rusak</option>
                        <option value="kadaluarsa">Kadaluarsa</option>
                        <option value="tidak_sesuai">Tidak Sesuai</option>
                    </select>
                </div>
            </div>

            <div>
                <label for="input-deskripsi" class="block text-xs font-semibold text-slate-700 mb-1.5">Deskripsi / Kronologi Masalah <span class="text-red-500">*</span></label>
                <textarea id="input-deskripsi" rows="3" required maxlength="2000" placeholder="Jelaskan kerusakan, tanggal kadaluarsa, atau ketidaksesuaian obat..." class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-teal-500"></textarea>
            </div>

            <div>
                <label for="input-foto" class="block text-xs font-semibold text-slate-700 mb-1.5">Foto Bukti (JPG / JPEG / PNG, maks. 5 MB, opsional)</label>
                <input id="input-foto" type="file" accept=".jpg,.jpeg,.png" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-teal-50 file:text-teal-700 hover:file:bg-teal-100">
            </div>

            <div class="flex justify-end gap-2.5 pt-2">
                <button id="btn-batal-modal" type="button" class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 text-xs sm:text-sm font-semibold cursor-pointer">Batal</button>
                <button id="btn-submit-buat" type="submit" class="px-5 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs sm:text-sm font-semibold transition disabled:opacity-60 cursor-pointer">Kirim Laporan</button>
            </div>
        </form>
    </div>
</div>
@endif

@push('scripts')
<script>
(function () {
    const API_URL = @json(url('/api/laporan-obat-bermasalah'));
    const BASE_WEB_URL = @json(url('/laporan-obat-bermasalah'));
    const LOGIN_URL = @json(route('login'));
    const IS_FASKES = @json($user->role === 'faskes');
    const PREFILL_BAP_ID = @json($prefillBeritaAcaraId ? (int) $prefillBeritaAcaraId : null);

    let bapSiapList = [];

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

    function tampilPesan(teks, sukses) {
        const el = $('pesan');
        el.className = 'rounded-xl border px-4 py-3 text-xs sm:text-sm ' + (sukses
            ? 'bg-emerald-50 border-emerald-200 text-emerald-700'
            : 'bg-red-50 border-red-200 text-red-700');
        el.textContent = teks;
    }

    function badgeStatus(status, label) {
        const map = {
            dilaporkan: 'bg-amber-50 text-amber-700 border-amber-200',
            ditanggapi: 'bg-teal-50 text-teal-700 border-teal-200',
            proses_retur: 'bg-indigo-50 text-indigo-700 border-indigo-200',
            selesai: 'bg-emerald-50 text-emerald-700 border-emerald-200',
        };
        const cls = map[status] || 'bg-slate-50 text-slate-700 border-slate-200';
        return '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border whitespace-nowrap ' + cls + '">' + esc(label) + '</span>';
    }

    function badgeKategori(kat, label) {
        const map = {
            rusak: 'bg-red-50 text-red-700 border-red-200',
            kadaluarsa: 'bg-amber-50 text-amber-700 border-amber-200',
            tidak_sesuai: 'bg-indigo-50 text-indigo-700 border-indigo-200',
        };
        const cls = map[kat] || 'bg-slate-50 text-slate-700 border-slate-200';
        return '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border whitespace-nowrap ' + cls + '">' + esc(label) + '</span>';
    }

    async function muat() {
        const params = new URLSearchParams();
        const search = $('filter-search').value.trim();
        const kategori = $('filter-kategori').value;
        const status = $('filter-status').value;
        if (search) params.set('search', search);
        if (kategori) params.set('kategori_masalah', kategori);
        if (status) params.set('status', status);

        try {
            const url = API_URL + (params.toString() ? '?' + params.toString() : '');
            const res = await fetch(url, {
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (res.status === 401) { window.location.href = LOGIN_URL; return; }
            const json = await res.json();
            if (!res.ok) throw new Error(json.message || 'Gagal memuat daftar laporan.');

            renderTabel(json.data || []);
        } catch (e) {
            tampilPesan(e.message, false);
            $('tabel-body').innerHTML = '<tr><td colspan="7" class="px-5 py-10 text-center text-red-500">Gagal memuat data.</td></tr>';
        }
    }

    function renderTabel(items) {
        $('stat-total').textContent = items.length;
        $('stat-dilaporkan').textContent = items.filter(i => i.status === 'dilaporkan').length;
        $('stat-proses').textContent = items.filter(i => ['ditanggapi', 'proses_retur'].includes(i.status)).length;
        $('stat-selesai').textContent = items.filter(i => i.status === 'selesai').length;

        if (!items.length) {
            $('tabel-body').innerHTML = '<tr><td colspan="7" class="px-5 py-10 text-center text-slate-400">Belum ada laporan obat bermasalah.</td></tr>';
            return;
        }

        $('tabel-body').innerHTML = items.map(function (l) {
            const info = l.info || {};
            const fotoHtml = l.foto_bukti
                ? '<a href="' + esc(l.foto_bukti.url) + '" target="_blank" rel="noopener" class="text-xs font-semibold text-teal-700 hover:underline">Lihat Foto</a>'
                : '<span class="text-xs text-slate-400">-</span>';

            let labelAksi = 'Lihat Detail';
            if (l.izin && l.izin.boleh_tanggapi) labelAksi = 'Tanggapi';
            else if (l.izin && l.izin.boleh_ubah) labelAksi = 'Kelola';

            return '<tr class="hover:bg-slate-50/70 transition">' +
                '<td class="px-5 py-4 align-top whitespace-nowrap">' +
                    '<div class="font-bold text-slate-900 font-mono">' + esc(l.no_laporan) + '</div>' +
                    '<div class="text-[11px] text-slate-400 mt-0.5">Oleh: ' + esc(l.pelapor ? l.pelapor.name : '-') + '</div>' +
                '</td>' +
                '<td class="px-5 py-4 align-top">' +
                    '<div class="font-semibold text-slate-800 font-mono whitespace-nowrap">' + esc(info.no_berita_acara || '-') + '</div>' +
                    '<div class="text-[11px] text-slate-500 mt-0.5">' + esc(info.dari || '-') + ' &rarr; ' + esc(info.menuju || '-') + '</div>' +
                '</td>' +
                '<td class="px-5 py-4 align-top">' +
                    '<div class="font-semibold text-slate-900">' + esc(l.nama_obat) + '</div>' +
                    '<div class="text-xs text-slate-500 mt-0.5 font-mono">' + esc(l.jumlah_bermasalah) + ' ' + esc(l.satuan) + '</div>' +
                '</td>' +
                '<td class="px-5 py-4 align-top">' + badgeKategori(l.kategori_masalah, l.kategori_label) + '</td>' +
                '<td class="px-5 py-4 align-top">' + fotoHtml + '</td>' +
                '<td class="px-5 py-4 align-top">' + badgeStatus(l.status, l.status_label) + '</td>' +
                '<td class="px-5 py-4 align-top text-right whitespace-nowrap">' +
                    '<a href="' + BASE_WEB_URL + '/' + l.id + '" class="inline-block px-3.5 py-1.5 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold transition">' + labelAksi + '</a>' +
                '</td>' +
            '</tr>';
        }).join('');
    }

    // Modal Buat Laporan (khusus faskes)
    async function muatBapSiap() {
        if (!IS_FASKES) return;
        try {
            const res = await fetch(API_URL + '/berita-acara-siap', {
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            const json = await res.json();
            bapSiapList = json.data || [];

            const sel = $('input-bap');
            if (!bapSiapList.length) {
                sel.innerHTML = '<option value="">Tidak ada berita acara final</option>';
                $('hint-bap-kosong').classList.remove('hidden');
                $('btn-submit-buat').disabled = true;
                return;
            }

            $('hint-bap-kosong').classList.add('hidden');
            $('btn-submit-buat').disabled = false;
            sel.innerHTML = '<option value="">-- Pilih Berita Acara Final --</option>' + bapSiapList.map(function (b) {
                return '<option value="' + b.id + '">' + esc(b.no_berita_acara) + ' (' + esc(b.no_surat_jalan || '-') + ' - ' + esc(b.dari || '-') + ')</option>';
            }).join('');

            if (PREFILL_BAP_ID && bapSiapList.some(b => b.id === PREFILL_BAP_ID)) {
                sel.value = String(PREFILL_BAP_ID);
                isiPilihanItem(PREFILL_BAP_ID);
                bukaModal();
            }
        } catch (e) {
            // abaikan diam-diam; akan ditangani saat user membuka modal
        }
    }

    function isiPilihanItem(bapId) {
        const bap = bapSiapList.find(b => b.id === Number(bapId));
        const wrap = $('wrap-pilih-item');
        const sel = $('input-bap-item');
        if (!bap || !bap.items || !bap.items.length) {
            wrap.classList.add('hidden');
            sel.innerHTML = '<option value="">-- Isi manual --</option>';
            return;
        }
        wrap.classList.remove('hidden');
        sel.innerHTML = '<option value="">-- Pilih item untuk isi otomatis --</option>' + bap.items.map(function (it) {
            return '<option value="' + it.id + '">' + esc(it.nama_obat) + ' (' + it.qty_diterima + ' ' + esc(it.satuan) + ' - ' + esc(it.kondisi) + ')</option>';
        }).join('');

        // Jika ada item berkondisi rusak, pilih otomatis item rusak pertama
        const rusak = bap.items.find(it => it.kondisi === 'rusak');
        if (rusak) {
            sel.value = String(rusak.id);
            terapkanItem(rusak);
        }
    }

    function terapkanItem(it) {
        if (!it) return;
        $('input-nama-obat').value = it.nama_obat || '';
        $('input-satuan').value = it.satuan || 'Box';
        $('input-jumlah').value = Math.max(1, it.qty_diterima || 1);
        if (it.kondisi === 'rusak') $('input-kategori').value = 'rusak';
    }

    function bukaModal() {
        const m = $('modal-buat');
        if (!m) return;
        $('modal-error').classList.add('hidden');
        m.classList.remove('hidden');
        m.classList.add('flex');
    }

    function tutupModal() {
        const m = $('modal-buat');
        if (!m) return;
        m.classList.add('hidden');
        m.classList.remove('flex');
    }

    if (IS_FASKES) {
        $('btn-buka-modal').addEventListener('click', bukaModal);
        $('btn-tutup-modal').addEventListener('click', tutupModal);
        $('btn-batal-modal').addEventListener('click', tutupModal);
        $('modal-backdrop').addEventListener('click', tutupModal);

        $('input-bap').addEventListener('change', function () {
            isiPilihanItem(this.value);
        });

        $('input-bap-item').addEventListener('change', function () {
            const bap = bapSiapList.find(b => b.id === Number($('input-bap').value));
            if (!bap) return;
            const it = (bap.items || []).find(i => i.id === Number(this.value));
            terapkanItem(it);
        });

        $('form-buat').addEventListener('submit', async function (ev) {
            ev.preventDefault();
            const btn = $('btn-submit-buat');
            const errBox = $('modal-error');
            errBox.classList.add('hidden');
            btn.disabled = true;

            try {
                const fd = new FormData();
                fd.append('berita_acara_id', $('input-bap').value);
                if ($('input-bap-item').value) fd.append('berita_acara_item_id', $('input-bap-item').value);
                fd.append('nama_obat', $('input-nama-obat').value.trim());
                fd.append('satuan', $('input-satuan').value.trim() || 'Box');
                fd.append('jumlah_bermasalah', $('input-jumlah').value);
                fd.append('kategori_masalah', $('input-kategori').value);
                fd.append('deskripsi', $('input-deskripsi').value.trim());
                const fileInput = $('input-foto');
                if (fileInput.files && fileInput.files[0]) {
                    fd.append('foto_bukti', fileInput.files[0]);
                }

                const res = await fetch(API_URL, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: fd,
                });
                const json = await res.json().catch(() => ({}));
                if (!res.ok) {
                    let msg = json.message || 'Gagal menyimpan laporan.';
                    if (json.errors) {
                        const first = Object.values(json.errors)[0];
                        if (first && first[0]) msg = first[0];
                    }
                    throw new Error(msg);
                }

                tutupModal();
                $('form-buat').reset();
                tampilPesan(json.message || 'Laporan obat bermasalah berhasil dibuat.', true);
                await muat();
            } catch (e) {
                errBox.textContent = e.message;
                errBox.classList.remove('hidden');
            } finally {
                btn.disabled = false;
            }
        });
    }

    let timer = null;
    $('filter-search').addEventListener('input', function () {
        clearTimeout(timer);
        timer = setTimeout(muat, 300);
    });
    $('filter-kategori').addEventListener('change', muat);
    $('filter-status').addEventListener('change', muat);

    muat();
    muatBapSiap();
})();
</script>
@endpush
@endsection
