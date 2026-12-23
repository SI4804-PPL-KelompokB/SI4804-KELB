@extends('layouts.dashboard')

@section('title', 'Detail Laporan Obat Bermasalah - MedStock.id')

@section('dashboard_content')
<div class="space-y-6">
    <!-- Header -->
    <div class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200/80 shadow-2xs relative overflow-hidden">
        <div class="absolute inset-y-0 right-0 w-72 bg-gradient-to-l from-teal-50/90 to-transparent pointer-events-none"></div>
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 relative">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <span class="text-xs font-semibold uppercase tracking-wider text-teal-600">Laporan Obat Bermasalah &amp; Retur</span>
                    <span id="badge-status" class="hidden px-2.5 py-0.5 rounded-full text-[11px] font-semibold"></span>
                </div>
                <h1 id="judul-laporan" class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Laporan #{{ $laporanId }}</h1>
                <p id="subjudul-laporan" class="text-xs sm:text-sm text-slate-500 mt-1">Memuat detail laporan...</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <a
                    id="link-tracking"
                    href="{{ route('pengiriman.index') }}"
                    class="hidden inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white border border-slate-200 hover:border-teal-300 text-slate-700 text-xs sm:text-sm font-semibold transition"
                >
                    Lacak Pengiriman
                </a>
                <a
                    id="link-bap"
                    href="{{ route('berita-acara.index') }}"
                    class="hidden inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white border border-slate-200 hover:border-teal-300 text-slate-700 text-xs sm:text-sm font-semibold transition"
                >
                    Lihat Berita Acara
                </a>
                <a
                    href="{{ route('laporan-bermasalah.index') }}"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white border border-slate-200 hover:border-teal-300 text-slate-700 text-xs sm:text-sm font-semibold transition"
                >
                    &larr; Daftar Laporan
                </a>
            </div>
        </div>
    </div>

    <!-- Pesan -->
    <div id="pesan" class="hidden rounded-xl border px-4 py-3 text-xs sm:text-sm" role="alert"></div>

    <!-- Progress 4 Tahap -->
    <div id="panel-progress" class="hidden bg-white rounded-2xl p-6 border border-slate-200/80 shadow-2xs">
        <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-4">Progres Penanganan Retur</h2>
        <ol id="langkah-progress" class="grid grid-cols-2 sm:grid-cols-4 gap-3"></ol>
    </div>

    <div id="panel-utama" class="hidden grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Kolom Kiri: Detail Laporan & Form Ubah -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Info Distribusi -->
            <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-2xs">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-4">Referensi Distribusi</h2>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs sm:text-sm">
                    <div><span class="text-slate-400 block text-[11px]">No. Berita Acara</span><span id="info-bap" class="font-bold font-mono text-slate-900">-</span></div>
                    <div><span class="text-slate-400 block text-[11px]">No. Surat Jalan</span><span id="info-sj" class="font-bold font-mono text-slate-800">-</span></div>
                    <div><span class="text-slate-400 block text-[11px]">Penyedia</span><span id="info-dari" class="font-semibold text-slate-800">-</span></div>
                    <div><span class="text-slate-400 block text-[11px]">Faskes Peminta</span><span id="info-menuju" class="font-semibold text-slate-800">-</span></div>
                </div>
            </div>

            <!-- Detail Laporan (Mode Baca / Edit) -->
            <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-2xs space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400">Rincian Obat Bermasalah</h2>
                    <span id="badge-kategori" class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border"></span>
                </div>

                <!-- Mode Baca -->
                <div id="view-detail" class="space-y-4 text-xs sm:text-sm">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="sm:col-span-2">
                            <span class="text-slate-400 block text-[11px]">Nama Obat</span>
                            <span id="det-obat" class="font-bold text-slate-900 text-base">-</span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[11px]">Jumlah Bermasalah</span>
                            <span id="det-jumlah" class="font-bold font-mono text-red-700 text-base">-</span>
                        </div>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">Deskripsi / Kronologi</span>
                        <p id="det-deskripsi" class="text-slate-700 mt-1 whitespace-pre-line">-</p>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px] mb-1.5">Foto Bukti</span>
                        <div id="det-foto-wrap" class="hidden space-y-2">
                            <img id="det-foto-img" src="" alt="Foto bukti obat bermasalah" class="max-h-72 rounded-xl border border-slate-200 object-contain bg-slate-50">
                            <div class="flex items-center gap-3 text-xs">
                                <a id="det-foto-lihat" href="#" target="_blank" rel="noopener" class="font-semibold text-teal-700 hover:underline">Buka Ukuran Penuh</a>
                                <a id="det-foto-unduh" href="#" class="font-semibold text-slate-600 hover:underline">Unduh Foto</a>
                                <span id="det-foto-nama" class="text-slate-400"></span>
                            </div>
                        </div>
                        <p id="det-foto-kosong" class="text-xs text-slate-400">Tidak ada foto bukti yang diunggah.</p>
                    </div>
                </div>

                <!-- Form Edit (khusus Faskes Peminta saat status masih "dilaporkan") -->
                <form id="form-edit" class="hidden space-y-4 pt-4 border-t border-slate-100">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-teal-700">Ubah Laporan / Ganti Foto Bukti</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="sm:col-span-2">
                            <label for="edit-obat" class="block text-xs font-semibold text-slate-700 mb-1">Nama Obat</label>
                            <input id="edit-obat" type="text" required maxlength="150" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-teal-500">
                        </div>
                        <div>
                            <label for="edit-satuan" class="block text-xs font-semibold text-slate-700 mb-1">Satuan</label>
                            <input id="edit-satuan" type="text" maxlength="50" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-teal-500">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="edit-jumlah" class="block text-xs font-semibold text-slate-700 mb-1">Jumlah Bermasalah</label>
                            <input id="edit-jumlah" type="number" min="1" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-xs sm:text-sm font-mono focus:outline-none focus:ring-2 focus:ring-teal-500">
                        </div>
                        <div>
                            <label for="edit-kategori" class="block text-xs font-semibold text-slate-700 mb-1">Kategori Masalah</label>
                            <select id="edit-kategori" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-xs sm:text-sm bg-white focus:outline-none focus:ring-2 focus:ring-teal-500">
                                <option value="rusak">Rusak</option>
                                <option value="kadaluarsa">Kadaluarsa</option>
                                <option value="tidak_sesuai">Tidak Sesuai</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label for="edit-deskripsi" class="block text-xs font-semibold text-slate-700 mb-1">Deskripsi / Kronologi</label>
                        <textarea id="edit-deskripsi" rows="3" required maxlength="2000" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-teal-500"></textarea>
                    </div>
                    <div>
                        <label for="edit-foto" class="block text-xs font-semibold text-slate-700 mb-1">Ganti / Unggah Foto Bukti (JPG / JPEG / PNG, maks. 5 MB)</label>
                        <input id="edit-foto" type="file" accept=".jpg,.jpeg,.png" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-teal-50 file:text-teal-700">
                        <label id="wrap-hapus-foto" class="hidden inline-flex items-center gap-1.5 text-xs text-red-600 mt-2 cursor-pointer">
                            <input id="chk-hapus-foto" type="checkbox" class="rounded border-slate-300 text-red-600">
                            <span>Hapus foto bukti saat ini</span>
                        </label>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                        <button id="btn-simpan-edit" type="submit" class="px-5 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs sm:text-sm font-semibold transition disabled:opacity-60 cursor-pointer">
                            Simpan Perubahan
                        </button>
                        <button id="btn-batalkan" type="button" class="px-5 py-2.5 rounded-xl border border-red-200 bg-red-50 hover:bg-red-100 text-red-700 text-xs sm:text-sm font-semibold transition disabled:opacity-60 cursor-pointer">
                            Batalkan Laporan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Kolom Kanan: Tanggapan Penyedia / Dinkes -->
        <div class="space-y-6">
            <!-- Status Tanggapan Saat Ini -->
            <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-2xs space-y-3">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400">Tanggapan Penanganan</h2>
                <div id="tanggapan-terisi" class="hidden space-y-2 text-xs sm:text-sm">
                    <p id="det-tanggapan" class="text-slate-800 bg-slate-50 rounded-xl p-3.5 border border-slate-100 whitespace-pre-line"></p>
                    <div class="text-[11px] text-slate-500">
                        Ditanggapi oleh <span id="det-penanggap" class="font-semibold text-slate-700">-</span>
                        <span id="det-ditanggapi-at" class="font-mono"></span>
                    </div>
                    <div id="det-selesai-wrap" class="hidden text-[11px] text-emerald-700 font-semibold">
                        Retur selesai pada <span id="det-selesai-at" class="font-mono"></span>
                    </div>
                </div>
                <p id="tanggapan-kosong" class="text-xs text-slate-400">
                    Belum ada tanggapan dari Penyedia maupun Dinas Kesehatan.
                </p>
            </div>

            <!-- Form Tanggapi (khusus Penyedia terkait & Dinkes/Admin sebelum selesai) -->
            <form id="form-tanggapi" class="hidden bg-white rounded-2xl p-6 border border-slate-200/80 shadow-2xs space-y-4">
                <h3 class="text-xs font-bold uppercase tracking-wider text-teal-700">Tanggapi &amp; Perbarui Status Retur</h3>
                <div>
                    <label for="input-status-tindak" class="block text-xs font-semibold text-slate-700 mb-1.5">Tahap Penanganan Berikutnya</label>
                    <select id="input-status-tindak" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-xs sm:text-sm bg-white focus:outline-none focus:ring-2 focus:ring-teal-500"></select>
                </div>
                <div>
                    <label for="input-tanggapan" class="block text-xs font-semibold text-slate-700 mb-1.5">Catatan Tanggapan <span class="text-red-500">*</span></label>
                    <textarea id="input-tanggapan" rows="4" required maxlength="2000" placeholder="Contoh: Laporan diterima. Kurir akan menjemput obat rusak dan mengirim pengganti besok pukul 09.00..." class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-teal-500"></textarea>
                </div>
                <button id="btn-submit-tanggapi" type="submit" class="w-full px-5 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs sm:text-sm font-semibold transition disabled:opacity-60 cursor-pointer">
                    Simpan Tanggapan &amp; Status
                </button>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
(function () {
    const LAPORAN_ID = @json($laporanId);
    const API_URL = @json(url('/api/laporan-obat-bermasalah'));
    const INDEX_URL = @json(route('laporan-bermasalah.index'));
    const BASE_PENGIRIMAN_URL = @json(url('/pengiriman'));
    const LOGIN_URL = @json(route('login'));

    let data = null;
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
        const p = s.split(' ');
        const d = p[0].split('-');
        return d[2] + '/' + d[1] + '/' + d[0] + ' ' + (p[1] || '').slice(0, 5);
    }

    function tampilPesan(teks, sukses) {
        const el = $('pesan');
        el.className = 'rounded-xl border px-4 py-3 text-xs sm:text-sm ' + (sukses
            ? 'bg-emerald-50 border-emerald-200 text-emerald-700'
            : 'bg-red-50 border-red-200 text-red-700');
        el.textContent = teks;
        el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    async function muat() {
        try {
            const res = await fetch(API_URL + '/' + LAPORAN_ID, {
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (res.status === 401) { window.location.href = LOGIN_URL; return; }
            const json = await res.json();
            if (!res.ok) throw new Error(json.message || 'Gagal memuat detail laporan.');
            data = json.data;
            render();
        } catch (e) {
            $('subjudul-laporan').textContent = 'Tidak dapat memuat detail laporan.';
            tampilPesan(e.message, false);
        }
    }

    function render() {
        const info = data.info || {};
        const izin = data.izin || {};

        $('judul-laporan').textContent = data.no_laporan;
        $('subjudul-laporan').textContent = 'Dilaporkan pada ' + fmt(data.created_at) + (data.pelapor ? ' oleh ' + data.pelapor.name : '');

        const statusColors = {
            dilaporkan: 'bg-amber-50 text-amber-700 border-amber-200',
            ditanggapi: 'bg-teal-50 text-teal-700 border-teal-200',
            proses_retur: 'bg-indigo-50 text-indigo-700 border-indigo-200',
            selesai: 'bg-emerald-50 text-emerald-700 border-emerald-200',
        };
        const bs = $('badge-status');
        bs.textContent = data.status_label;
        bs.className = 'px-2.5 py-0.5 rounded-full text-[11px] font-semibold border whitespace-nowrap ' + (statusColors[data.status] || 'bg-slate-50 text-slate-700 border-slate-200');

        if (info.pengiriman_id) {
            $('link-tracking').href = BASE_PENGIRIMAN_URL + '/' + info.pengiriman_id + '/tracking';
            $('link-tracking').classList.remove('hidden');
            $('link-bap').href = BASE_PENGIRIMAN_URL + '/' + info.pengiriman_id + '/berita-acara';
            $('link-bap').classList.remove('hidden');
        }

        // Progress 4 tahap
        const urutan = (data.tahapan || []).map(t => t.status);
        const idxSekarang = urutan.indexOf(data.status);
        $('langkah-progress').innerHTML = (data.tahapan || []).map(function (t, i) {
            const selesai = i <= idxSekarang;
            const aktif = i === idxSekarang;
            const cls = aktif
                ? 'border-teal-500 bg-teal-50 text-teal-900'
                : (selesai ? 'border-emerald-200 bg-emerald-50/70 text-emerald-800' : 'border-slate-200 bg-slate-50 text-slate-400');
            return '<li class="rounded-xl border p-3 ' + cls + '">' +
                '<div class="text-[10px] font-bold uppercase tracking-wider">Tahap ' + (i + 1) + '</div>' +
                '<div class="text-xs sm:text-sm font-bold mt-0.5">' + esc(t.label) + '</div>' +
            '</li>';
        }).join('');
        $('panel-progress').classList.remove('hidden');

        // Info distribusi
        $('info-bap').textContent = info.no_berita_acara || '-';
        $('info-sj').textContent = info.no_surat_jalan || '-';
        $('info-dari').textContent = info.dari || '-';
        $('info-menuju').textContent = info.menuju || '-';

        // Kategori badge
        const katColors = {
            rusak: 'bg-red-50 text-red-700 border-red-200',
            kadaluarsa: 'bg-amber-50 text-amber-700 border-amber-200',
            tidak_sesuai: 'bg-indigo-50 text-indigo-700 border-indigo-200',
        };
        const bk = $('badge-kategori');
        bk.textContent = data.kategori_label;
        bk.className = 'px-2.5 py-0.5 rounded-full text-[11px] font-semibold border ' + (katColors[data.kategori_masalah] || 'bg-slate-50 text-slate-700 border-slate-200');

        // Detail
        $('det-obat').textContent = data.nama_obat;
        $('det-jumlah').textContent = data.jumlah_bermasalah + ' ' + data.satuan;
        $('det-deskripsi').textContent = data.deskripsi;

        if (data.foto_bukti) {
            $('det-foto-wrap').classList.remove('hidden');
            $('det-foto-kosong').classList.add('hidden');
            $('det-foto-img').src = data.foto_bukti.url + '?t=' + Date.now();
            $('det-foto-lihat').href = data.foto_bukti.url;
            $('det-foto-unduh').href = data.foto_bukti.download_url;
            $('det-foto-nama').textContent = data.foto_bukti.nama;
        } else {
            $('det-foto-wrap').classList.add('hidden');
            $('det-foto-kosong').classList.remove('hidden');
        }

        // Form Edit (hanya faskes peminta saat status "dilaporkan")
        const formEdit = $('form-edit');
        if (izin.boleh_ubah) {
            formEdit.classList.remove('hidden');
            $('edit-obat').value = data.nama_obat;
            $('edit-satuan').value = data.satuan;
            $('edit-jumlah').value = data.jumlah_bermasalah;
            $('edit-kategori').value = data.kategori_masalah;
            $('edit-deskripsi').value = data.deskripsi;
            $('edit-foto').value = '';
            $('chk-hapus-foto').checked = false;
            $('wrap-hapus-foto').classList.toggle('hidden', !data.foto_bukti);
        } else {
            formEdit.classList.add('hidden');
        }

        // Tanggapan saat ini
        if (data.tanggapan) {
            $('tanggapan-terisi').classList.remove('hidden');
            $('tanggapan-kosong').classList.add('hidden');
            $('det-tanggapan').textContent = data.tanggapan;
            $('det-penanggap').textContent = data.penanggap ? (data.penanggap.name + ' (' + data.penanggap.role + ')') : '-';
            $('det-ditanggapi-at').textContent = data.ditanggapi_at ? ' • ' + fmt(data.ditanggapi_at) : '';
            if (data.selesai_at) {
                $('det-selesai-wrap').classList.remove('hidden');
                $('det-selesai-at').textContent = fmt(data.selesai_at);
            } else {
                $('det-selesai-wrap').classList.add('hidden');
            }
        } else {
            $('tanggapan-terisi').classList.add('hidden');
            $('tanggapan-kosong').classList.remove('hidden');
        }

        // Form Tanggapi (Penyedia terkait & Dinkes/Admin sebelum selesai)
        const formTanggapi = $('form-tanggapi');
        if (izin.boleh_tanggapi && Array.isArray(izin.opsi_status_berikutnya) && izin.opsi_status_berikutnya.length) {
            formTanggapi.classList.remove('hidden');
            $('input-status-tindak').innerHTML = izin.opsi_status_berikutnya.map(function (o) {
                return '<option value="' + esc(o.status) + '">' + esc(o.label) + '</option>';
            }).join('');
            $('input-tanggapan').value = data.tanggapan || '';
        } else {
            formTanggapi.classList.add('hidden');
        }

        $('panel-utama').classList.remove('hidden');
    }

    // 18c: Simpan Perubahan (POST + _method=PUT agar mendukung upload/ganti foto)
    $('form-edit').addEventListener('submit', async function (ev) {
        ev.preventDefault();
        const btn = $('btn-simpan-edit');
        btn.disabled = true;
        try {
            const fd = new FormData();
            fd.append('_method', 'PUT');
            fd.append('nama_obat', $('edit-obat').value.trim());
            fd.append('satuan', $('edit-satuan').value.trim() || 'Box');
            fd.append('jumlah_bermasalah', $('edit-jumlah').value);
            fd.append('kategori_masalah', $('edit-kategori').value);
            fd.append('deskripsi', $('edit-deskripsi').value.trim());
            if ($('chk-hapus-foto').checked) fd.append('hapus_foto_bukti', '1');
            const f = $('edit-foto');
            if (f.files && f.files[0]) fd.append('foto_bukti', f.files[0]);

            const res = await fetch(API_URL + '/' + LAPORAN_ID, {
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
                let msg = json.message || 'Gagal memperbarui laporan.';
                if (json.errors) {
                    const first = Object.values(json.errors)[0];
                    if (first && first[0]) msg = first[0];
                }
                throw new Error(msg);
            }
            tampilPesan(json.message || 'Laporan berhasil diperbarui.', true);
            await muat();
        } catch (e) {
            tampilPesan(e.message, false);
        } finally {
            btn.disabled = false;
        }
    });

    // 18d: Batalkan Laporan
    $('btn-batalkan').addEventListener('click', async function () {
        if (!confirm('Batalkan dan hapus laporan obat bermasalah ini? Tindakan tidak dapat dibatalkan.')) return;
        const btn = this;
        btn.disabled = true;
        try {
            const res = await fetch(API_URL + '/' + LAPORAN_ID, {
                method: 'DELETE',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            const json = await res.json().catch(() => ({}));
            if (!res.ok) throw new Error(json.message || 'Gagal membatalkan laporan.');
            tampilPesan(json.message || 'Laporan berhasil dibatalkan.', true);
            setTimeout(function () { window.location.href = INDEX_URL; }, 800);
        } catch (e) {
            tampilPesan(e.message, false);
            btn.disabled = false;
        }
    });

    // Tanggapi & Perbarui Status Retur (Penyedia / Dinkes)
    $('form-tanggapi').addEventListener('submit', async function (ev) {
        ev.preventDefault();
        const btn = $('btn-submit-tanggapi');
        btn.disabled = true;
        try {
            const res = await fetch(API_URL + '/' + LAPORAN_ID + '/tanggapi', {
                method: 'PATCH',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    status: $('input-status-tindak').value,
                    tanggapan: $('input-tanggapan').value.trim(),
                }),
            });
            const json = await res.json().catch(() => ({}));
            if (!res.ok) {
                let msg = json.message || 'Gagal menyimpan tanggapan.';
                if (json.errors) {
                    const first = Object.values(json.errors)[0];
                    if (first && first[0]) msg = first[0];
                }
                throw new Error(msg);
            }
            tampilPesan(json.message || 'Tanggapan berhasil disimpan.', true);
            await muat();
        } catch (e) {
            tampilPesan(e.message, false);
        } finally {
            btn.disabled = false;
        }
    });

    muat();
})();
</script>
@endpush
@endsection
