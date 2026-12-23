@extends('layouts.dashboard')

@section('title', 'Pelacakan Pengiriman - MedStock.id')

@section('dashboard_content')
<div class="space-y-6">
    <!-- Header -->
    <div class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200/80 shadow-2xs relative overflow-hidden">
        <div class="absolute inset-y-0 right-0 w-72 bg-gradient-to-l from-teal-50/90 to-transparent pointer-events-none"></div>
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 relative">
            <div>
                <div class="text-xs font-semibold uppercase tracking-wider text-teal-600 mb-1">Pelacakan Pengiriman</div>
                <h1 id="judul-pengiriman" class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Pengiriman #{{ $pengirimanId }}</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">
                    Timeline status distribusi obat, dari permintaan disetujui hingga barang diterima.
                </p>
            </div>
            <div class="flex items-center gap-3 shrink-0">
                <a
                    href="{{ route('pengiriman.show', $pengirimanId) }}"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-white border border-slate-200 hover:border-teal-300 text-slate-700 text-xs sm:text-sm font-semibold transition"
                >
                    Lihat Surat Jalan
                </a>
                <a
                    href="{{ route('pengiriman.index') }}"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-white border border-slate-200 hover:border-teal-300 text-slate-700 text-xs sm:text-sm font-semibold transition"
                >
                    Daftar Pengiriman
                </a>
            </div>
        </div>
    </div>

    <!-- Pesan sukses / galat -->
    <div id="pesan" class="hidden rounded-xl border px-4 py-3 text-xs sm:text-sm" role="alert"></div>

    <!-- Banner status terakhir -->
    <div class="bg-teal-900 rounded-2xl p-6 text-white">
        <div class="text-[11px] uppercase tracking-wider text-teal-200">Status saat ini</div>
        <div id="banner-status" class="text-xl sm:text-2xl font-bold mt-1">Memuat...</div>
        <div id="banner-berikutnya" class="text-xs text-teal-200 mt-1"></div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Timeline -->
        <div class="lg:col-span-2 bg-white rounded-2xl p-6 border border-slate-200/80 shadow-2xs">
            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-5">Status Pengiriman</h2>
            <ol id="timeline" class="space-y-0"></ol>
        </div>

        <!-- Panel samping -->
        <div class="space-y-6">
            <!-- Informasi surat jalan -->
            <div id="panel-info" class="hidden bg-white rounded-2xl p-6 border border-slate-200/80 shadow-2xs">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-4">Informasi Pengiriman</h3>
                <div class="space-y-3 text-xs sm:text-sm">
                    <div><span class="text-slate-400 block text-[11px]">Dari:</span><span id="info-dari" class="font-bold text-slate-800">-</span></div>
                    <div><span class="text-slate-400 block text-[11px]">Menuju:</span><span id="info-menuju" class="font-bold text-slate-800">-</span></div>
                    <div><span class="text-slate-400 block text-[11px]">Kurir:</span><span id="info-kurir" class="text-slate-700">-</span></div>
                    <div><span class="text-slate-400 block text-[11px]">Kendaraan:</span><span id="info-kendaraan" class="text-slate-700 font-mono">-</span></div>
                    <div><span class="text-slate-400 block text-[11px]">Estimasi tiba:</span><span id="info-estimasi" class="text-slate-700 font-mono">-</span></div>
                </div>
            </div>

            <!-- Form tambah status (hanya bila pengguna berhak) -->
            <div id="panel-tambah" class="hidden bg-white rounded-2xl p-6 border border-slate-200/80 shadow-2xs">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-4">Catat Status Baru</h3>
                <p class="text-xs text-slate-500 mb-4">
                    Tahap berikutnya:
                    <span id="label-berikutnya" class="font-bold text-teal-700"></span>
                </p>
                <div class="space-y-3">
                    <div>
                        <label for="input-waktu" class="block text-[11px] font-semibold text-slate-500 mb-1">Waktu pembaruan (kosongkan = sekarang)</label>
                        <input id="input-waktu" type="datetime-local" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs sm:text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-teal-500">
                    </div>
                    <div>
                        <label for="input-keterangan" class="block text-[11px] font-semibold text-slate-500 mb-1">Keterangan (opsional)</label>
                        <textarea id="input-keterangan" rows="3" maxlength="500" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs sm:text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-teal-500"></textarea>
                    </div>
                    <button id="btn-tambah" type="button" class="w-full px-5 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs sm:text-sm font-semibold transition disabled:opacity-60 cursor-pointer">
                        Simpan Status
                    </button>
                </div>
            </div>

            <!-- Kotak Berita Acara Penerimaan (PBI-17) -->
            <div id="panel-bap" class="hidden bg-white rounded-2xl p-6 border border-slate-200/80 shadow-2xs">
                <div class="flex items-center justify-between gap-2 mb-3">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">Berita Acara Penerimaan</h3>
                    <span id="bap-badge" class="hidden px-2.5 py-0.5 rounded-full text-[11px] font-semibold"></span>
                </div>
                <p id="bap-info" class="text-xs text-slate-500 mb-4">Menunggu barang diterima.</p>
                <a
                    id="btn-bap"
                    href="{{ route('berita-acara.pengiriman', $pengirimanId) }}"
                    aria-disabled="true"
                    class="block text-center w-full px-5 py-2.5 rounded-xl bg-slate-100 text-slate-400 text-xs sm:text-sm font-semibold pointer-events-none"
                >
                    Buat Berita Acara Penerimaan
                </a>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
(function () {
    const PENGIRIMAN_ID = @json($pengirimanId);
    const API_URL = @json(url('/api/log-pengiriman'));
    const LOGIN_URL = @json(route('login'));

    let data = null;

    const $ = (id) => document.getElementById(id);

    // Token CSRF diambil dari <meta name="csrf-token"> milik layouts.dashboard
    function getCsrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    function esc(value) {
        if (value === null || value === undefined) return '';
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    // "2026-12-05 10:30:00" -> "05/12/2026 10:30"
    function fmt(s) {
        if (!s) return '-';
        const parts = s.split(' ');
        const d = parts[0].split('-');
        return d[2] + '/' + d[1] + '/' + d[0] + ' ' + (parts[1] || '').slice(0, 5);
    }

    // "2026-12-05 10:30:00" -> "2026-12-05T10:30" (nilai datetime-local)
    function toInput(s) {
        return s ? s.replace(' ', 'T').slice(0, 16) : '';
    }

    function tampilPesan(teks, sukses) {
        const el = $('pesan');
        el.className = 'rounded-xl border px-4 py-3 text-xs sm:text-sm ' + (sukses
            ? 'bg-emerald-50 border-emerald-200 text-emerald-700'
            : 'bg-red-50 border-red-200 text-red-700');
        el.textContent = teks;
    }

    async function api(method, url, body) {
        const res = await fetch(url, {
            method: method,
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: body ? JSON.stringify(body) : undefined,
        });

        if (res.status === 401) {
            window.location.href = LOGIN_URL;
            throw new Error('Sesi Anda telah berakhir. Mengalihkan ke halaman login...');
        }

        const json = await res.json().catch(function () { return {}; });

        if (!res.ok) {
            let pesan = json.message || 'Terjadi kesalahan pada server.';
            if (json.errors) {
                const first = Object.values(json.errors)[0];
                if (first && first[0]) pesan = first[0];
            }
            throw new Error(pesan);
        }

        return json;
    }

    async function muat() {
        try {
            const json = await api('GET', API_URL + '?pengiriman_id=' + PENGIRIMAN_ID);
            data = json.data;
            render();
        } catch (e) {
            $('banner-status').textContent = 'Tidak dapat memuat data';
            $('timeline').innerHTML = '';
            tampilPesan(e.message, false);
        }
    }

    function render() {
        // Informasi surat jalan (dari PBI-15)
        if (data.info) {
            const i = data.info;
            if (i.no_surat_jalan) $('judul-pengiriman').textContent = 'Surat Jalan ' + i.no_surat_jalan;
            $('info-dari').textContent = i.dari || '-';
            $('info-menuju').textContent = i.menuju || '-';
            $('info-kurir').textContent = i.kurir ? i.kurir.nama + (i.kurir.telepon ? ' (' + i.kurir.telepon + ')' : '') : '-';
            $('info-kendaraan').textContent = i.kurir ? i.kurir.jenis_kendaraan + ' ' + i.kurir.plat_nomor : '-';
            $('info-estimasi').textContent = fmt(i.estimasi_tiba);
            $('panel-info').classList.remove('hidden');
        }

        $('banner-status').textContent = data.status_terakhir_label || 'Belum ada status';
        $('banner-berikutnya').textContent = data.status_berikutnya_label
            ? 'Tahap berikutnya: ' + data.status_berikutnya_label
            : 'Seluruh tahap pengiriman telah selesai.';

        // Timeline
        const html = data.tahapan.map(function (t, i) {
            const log = data.timeline.find(function (l) { return l.status === t.status; });
            const akhir = i === data.tahapan.length - 1;
            const garis = akhir ? '' : 'border-l-2 border-slate-200';

            if (!log) {
                const berikutnya = t.status === data.status_berikutnya;
                const warna = berikutnya ? 'bg-amber-400' : 'bg-slate-300';
                return '<li class="relative pl-8 pb-8 ml-3 ' + garis + '">' +
                    '<span class="absolute -left-[9px] top-0 w-4 h-4 rounded-full ' + warna + '"></span>' +
                    '<div class="text-sm font-semibold text-slate-400">' + esc(t.label) + '</div>' +
                    '<div class="text-xs text-slate-400 mt-0.5">' + (berikutnya ? 'Tahap berikutnya' : 'Menunggu') + '</div>' +
                    '</li>';
            }

            const oleh = log.dicatat_oleh ? ' &bull; oleh ' + esc(log.dicatat_oleh.name) : '';
            const ket = log.keterangan
                ? '<div class="text-xs text-slate-600 mt-1">' + esc(log.keterangan) + '</div>' : '';

            let aksi = '';
            if (log.dapat_diubah) {
                aksi += '<button type="button" data-aksi="ubah" data-id="' + log.id + '" class="text-xs font-semibold text-teal-700 hover:underline">Ubah jam</button>';
            }
            if (log.dapat_dihapus) {
                aksi += '<button type="button" data-aksi="hapus" data-id="' + log.id + '" class="text-xs font-semibold text-red-600 hover:underline">Hapus</button>';
            }

            const form = log.dapat_diubah
                ? '<div id="edit-' + log.id + '" class="hidden mt-3 space-y-2">' +
                    '<input id="edit-waktu-' + log.id + '" type="datetime-local" value="' + toInput(log.waktu_update) + '" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-teal-500">' +
                    '<textarea id="edit-ket-' + log.id + '" rows="2" maxlength="500" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-teal-500">' + esc(log.keterangan || '') + '</textarea>' +
                    '<div class="flex gap-3">' +
                        '<button type="button" data-aksi="simpan" data-id="' + log.id + '" class="px-4 py-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold">Simpan</button>' +
                        '<button type="button" data-aksi="batal" data-id="' + log.id + '" class="px-4 py-2 rounded-lg border border-slate-200 text-slate-600 text-xs font-semibold">Batal</button>' +
                    '</div></div>'
                : '';

            return '<li class="relative pl-8 pb-8 ml-3 ' + garis + '">' +
                '<span class="absolute -left-[9px] top-0 w-4 h-4 rounded-full bg-teal-600"></span>' +
                '<div class="text-sm font-bold text-slate-900">' + esc(log.status_label) + '</div>' +
                '<div class="text-xs text-slate-500 mt-0.5 font-mono">' + fmt(log.waktu_update) + oleh + '</div>' +
                ket +
                (aksi ? '<div class="flex gap-4 mt-2">' + aksi + '</div>' : '') +
                form +
                '</li>';
        }).join('');

        $('timeline').innerHTML = html;

        // Panel tambah status
        const boleh = data.izin && data.izin.boleh_tambah;
        $('panel-tambah').classList.toggle('hidden', !boleh);
        if (boleh) $('label-berikutnya').textContent = data.status_berikutnya_label;

        // Kotak berita acara (PBI-17)
        const panelBap = $('panel-bap');
        const btnBap = $('btn-bap');
        const bapBadge = $('bap-badge');
        const bap = data.berita_acara;
        const adalahTujuan = data.izin && data.izin.adalah_faskes_tujuan;

        if (bap) {
            panelBap.classList.remove('hidden');
            bapBadge.classList.remove('hidden');
            const isFinal = bap.status === 'final';
            bapBadge.textContent = bap.status_label;
            bapBadge.className = 'px-2.5 py-0.5 rounded-full text-[11px] font-semibold ' + (isFinal
                ? 'bg-emerald-100 text-emerald-700'
                : 'bg-amber-100 text-amber-700');
            $('bap-info').textContent = 'Dokumen ' + bap.no_berita_acara + (isFinal
                ? ' telah difinalkan dan terkunci.'
                : ' masih berstatus draft.');
            btnBap.textContent = (adalahTujuan && !isFinal)
                ? 'Lanjutkan / Kelola Berita Acara'
                : 'Lihat Berita Acara Penerimaan';
            btnBap.removeAttribute('aria-disabled');
            btnBap.className = 'block text-center w-full px-5 py-2.5 rounded-xl text-xs sm:text-sm font-semibold transition bg-teal-600 hover:bg-teal-700 text-white';
        } else if (adalahTujuan) {
            panelBap.classList.remove('hidden');
            bapBadge.classList.add('hidden');
            const aktif = Boolean(data.barang_diterima);
            $('bap-info').textContent = aktif
                ? 'Barang telah diterima. Berita acara penerimaan dapat dibuat.'
                : 'Menunggu barang diterima.';
            btnBap.textContent = 'Buat Berita Acara Penerimaan';
            if (aktif) {
                btnBap.removeAttribute('aria-disabled');
                btnBap.className = 'block text-center w-full px-5 py-2.5 rounded-xl text-xs sm:text-sm font-semibold transition bg-teal-600 hover:bg-teal-700 text-white';
            } else {
                btnBap.setAttribute('aria-disabled', 'true');
                btnBap.className = 'block text-center w-full px-5 py-2.5 rounded-xl text-xs sm:text-sm font-semibold bg-slate-100 text-slate-400 pointer-events-none';
            }
        } else {
            panelBap.classList.add('hidden');
        }
    }

    // Tambah status baru (C)
    $('btn-tambah').addEventListener('click', async function () {
        const btn = this;
        btn.disabled = true;
        try {
            const waktu = $('input-waktu').value;
            await api('POST', API_URL, {
                pengiriman_id: PENGIRIMAN_ID,
                status: data.status_berikutnya,
                keterangan: $('input-keterangan').value || null,
                waktu_update: waktu || null,
            });
            $('input-waktu').value = '';
            $('input-keterangan').value = '';
            tampilPesan('Status pengiriman berhasil dicatat.', true);
            await muat();
        } catch (e) {
            tampilPesan(e.message, false);
        } finally {
            btn.disabled = false;
        }
    });

    // Ubah / hapus per log (U, D)
    $('timeline').addEventListener('click', async function (ev) {
        const btn = ev.target.closest('button[data-aksi]');
        if (!btn) return;

        const id = btn.dataset.id;
        const aksi = btn.dataset.aksi;

        if (aksi === 'ubah') {
            $('edit-' + id).classList.remove('hidden');
        } else if (aksi === 'batal') {
            $('edit-' + id).classList.add('hidden');
        } else if (aksi === 'simpan') {
            try {
                const logAsal = (data.timeline || []).find(function (l) { return String(l.id) === String(id); });
                const inputWaktu = $('edit-waktu-' + id).value;
                const waktuKirim = (logAsal && inputWaktu === toInput(logAsal.waktu_update))
                    ? logAsal.waktu_update
                    : inputWaktu;
                await api('PUT', API_URL + '/' + id, {
                    waktu_update: waktuKirim,
                    keterangan: $('edit-ket-' + id).value || null,
                });
                tampilPesan('Log status pengiriman berhasil diperbarui.', true);
                await muat();
            } catch (e) {
                tampilPesan(e.message, false);
            }
        } else if (aksi === 'hapus') {
            if (!confirm('Hapus status terakhir ini? Tindakan tidak dapat dibatalkan.')) return;
            try {
                await api('DELETE', API_URL + '/' + id);
                tampilPesan('Log status pengiriman berhasil dihapus.', true);
                await muat();
            } catch (e) {
                tampilPesan(e.message, false);
            }
        }
    });

    muat();
})();
</script>
@endpush
@endsection
