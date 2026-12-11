@extends('layouts.dashboard')

@section('title', 'Surat Jalan & Pengiriman - MedStock.id')

@section('dashboard_content')
<div class="space-y-6">

    {{-- ===== PAGE HEADER ===== --}}
    <div class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200/80 shadow-2xs relative overflow-hidden">
        <div class="absolute inset-y-0 right-0 w-72 bg-gradient-to-l from-sky-50/90 to-transparent pointer-events-none"></div>

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 relative">
            <div>
                <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-sky-600 mb-1">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span>PBI-15</span>
                    <span class="text-slate-300">&bull;</span>
                    <span class="text-slate-500 normal-case font-medium">Surat Jalan &amp; Pengiriman Obat Darurat (F16)</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                    Surat Jalan &amp; Pengiriman
                </h1>
                <p class="text-sm text-slate-500 mt-1 max-w-2xl">
                    Terbitkan surat jalan resmi untuk persetujuan bantuan yang siap dikirim, tugaskan kurir/kendaraan internal aktif, dan pantau dokumen pengiriman.
                </p>
            </div>

            <div class="shrink-0 flex items-center gap-2">
                @if ($canCreate)
                    <a
                        href="{{ route('penyedia.kendaraan.index') }}"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs sm:text-sm font-semibold border border-slate-200 transition"
                    >
                        <span>Kelola Kurir</span>
                    </a>
                @endif
                <button
                    type="button"
                    onclick="muatSemuaData()"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs sm:text-sm font-semibold shadow-xs transition cursor-pointer"
                >
                    <span>Muat Ulang</span>
                </button>
            </div>
        </div>
    </div>

    {{-- ===== ALERT CONTAINER ===== --}}
    <div id="api-alert-container" class="hidden"></div>

    {{-- ===== STATS SUMMARY ===== --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-2xs flex items-center gap-4">
            <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                </svg>
            </div>
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Siap Terbit Surat Jalan</p>
                <p id="stat-siap-kirim" class="text-2xl font-extrabold text-slate-900">0</p>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-2xs flex items-center gap-4">
            <div class="w-11 h-11 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                </svg>
            </div>
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Total Surat Jalan</p>
                <p id="stat-total-surat" class="text-2xl font-extrabold text-sky-700">0</p>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-2xs flex items-center gap-4">
            <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Dalam Pengiriman</p>
                <p id="stat-dikirim" class="text-2xl font-extrabold text-emerald-700">0</p>
            </div>
        </div>
    </div>

    {{-- ===== PERSETUJUAN SIAP DITERBITKAN SURAT JALAN (KHUSUS PENYEDIA / FASKES PENYUPLAI) ===== --}}
    @if ($canCreate)
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-bold text-slate-800">Persetujuan Bantuan Siap Dikirim</h2>
                    <p class="text-xs text-slate-400">Persetujuan berstatus Disetujui yang belum memiliki Surat Jalan.</p>
                </div>
                <span id="ready-count-badge" class="text-xs text-slate-400">(Memuat...)</span>
            </div>

            <div id="ready-container" class="p-6 space-y-4">
                <p class="text-sm text-slate-500 text-center py-6">Memuat persetujuan siap kirim...</p>
            </div>
        </div>
    @endif

    {{-- ===== DAFTAR SURAT JALAN PENGIRIMAN ===== --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold text-slate-800">Daftar Surat Jalan Pengiriman</h2>
                <p class="text-xs text-slate-400">Seluruh surat jalan pengiriman beserta rincian kurir dan instruksi pengiriman.</p>
            </div>
            <div class="flex items-center gap-2">
                <select id="filter-status" onchange="loadPengiriman()" class="px-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500">
                    <option value="">Semua Status</option>
                    <option value="disiapkan">Disiapkan</option>
                    <option value="dikirim">Dikirim</option>
                    <option value="dalam_perjalanan">Dalam Perjalanan</option>
                    <option value="diterima">Diterima</option>
                </select>
                <input
                    type="text"
                    id="filter-search"
                    placeholder="Cari no surat / kurir / faskes..."
                    onkeydown="if(event.key==='Enter'){loadPengiriman()}"
                    class="px-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500"
                >
                <button type="button" onclick="loadPengiriman()" class="px-3 py-1.5 rounded-xl bg-slate-800 text-white text-xs font-semibold cursor-pointer">
                    Cari
                </button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200/80 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="px-5 py-3.5">No. Surat Jalan</th>
                        <th class="px-5 py-3.5">Rute Distribusi</th>
                        <th class="px-5 py-3.5">Kurir / Armada</th>
                        <th class="px-5 py-3.5">Instruksi</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody id="pengiriman-table-body" class="divide-y divide-slate-100 text-sm">
                    <tr>
                        <td colspan="6" class="px-5 py-10 text-center text-slate-400 text-xs">Memuat surat jalan pengiriman...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- ===== MODAL: TERBITKAN SURAT JALAN (CREATE) ===== --}}
@if ($canCreate)
<div id="modal-create-pengiriman" class="fixed inset-0 z-50 flex items-center justify-center p-4 hidden" role="dialog" aria-modal="true">
    <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-xs" onclick="closeCreateModal()"></div>
    <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-lg border border-slate-200">
        <div class="flex items-center justify-between px-6 pt-6 pb-4 border-b border-slate-100">
            <div>
                <h2 class="text-base font-bold text-slate-900">Terbitkan Surat Jalan Pengiriman</h2>
                <p id="create-modal-subtitle" class="text-xs text-slate-500 mt-0.5">-</p>
            </div>
            <button type="button" onclick="closeCreateModal()" class="p-1.5 rounded-lg hover:bg-slate-100 text-slate-500 cursor-pointer">&times;</button>
        </div>

        <form onsubmit="submitCreatePengiriman(event)" class="px-6 py-5 space-y-4">
            <input type="hidden" id="create-persetujuan_id">

            <div>
                <label for="create-kurir_id" class="block text-xs font-semibold text-slate-700 mb-1.5">Pilih Kurir / Kendaraan Aktif <span class="text-red-500">*</span></label>
                <select id="create-kurir_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500">
                    <option value="">-- Memuat daftar kurir aktif --</option>
                </select>
                <p id="kurir-empty-hint" class="hidden text-xs text-amber-700 mt-1">
                    Belum ada kurir berstatus aktif. <a href="{{ route('penyedia.kendaraan.create') }}" class="underline font-semibold">Tambah kurir terlebih dahulu</a>.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="create-tgl_kirim" class="block text-xs font-semibold text-slate-700 mb-1.5">Waktu Berangkat</label>
                    <input type="datetime-local" id="create-tgl_kirim" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500">
                </div>
                <div>
                    <label for="create-estimasi_tiba" class="block text-xs font-semibold text-slate-700 mb-1.5">Estimasi Tiba</label>
                    <input type="datetime-local" id="create-estimasi_tiba" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500">
                </div>
            </div>

            <div>
                <label for="create-instruksi" class="block text-xs font-semibold text-slate-700 mb-1.5">Instruksi Pengiriman</label>
                <textarea id="create-instruksi" rows="3" maxlength="1000" placeholder="Contoh: Jaga suhu rantai dingin 2-8°C, serahkan ke petugas IGD/Farmasi..." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500 resize-none"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeCreateModal()" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 text-xs font-semibold cursor-pointer">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold cursor-pointer">Terbitkan Surat Jalan</button>
            </div>
        </form>
    </div>
</div>

{{-- ===== MODAL: EDIT INSTRUKSI SURAT JALAN (UPDATE) ===== --}}
<div id="modal-edit-pengiriman" class="fixed inset-0 z-50 flex items-center justify-center p-4 hidden" role="dialog" aria-modal="true">
    <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-xs" onclick="closeEditModal()"></div>
    <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-md border border-slate-200">
        <div class="flex items-center justify-between px-6 pt-6 pb-4 border-b border-slate-100">
            <div>
                <h2 class="text-base font-bold text-slate-900">Edit Instruksi Surat Jalan</h2>
                <p id="edit-modal-subtitle" class="text-xs text-slate-500 mt-0.5">-</p>
            </div>
            <button type="button" onclick="closeEditModal()" class="p-1.5 rounded-lg hover:bg-slate-100 text-slate-500 cursor-pointer">&times;</button>
        </div>

        <form onsubmit="submitEditPengiriman(event)" class="px-6 py-5 space-y-4">
            <input type="hidden" id="edit-pengiriman_id">
            <div>
                <label for="edit-instruksi" class="block text-xs font-semibold text-slate-700 mb-1.5">Instruksi Pengiriman</label>
                <textarea id="edit-instruksi" rows="4" maxlength="1000" placeholder="Perbarui instruksi pengiriman untuk kurir..." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500 resize-none"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeEditModal()" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 text-xs font-semibold cursor-pointer">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-semibold cursor-pointer">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
    const CAN_CREATE = @json($canCreate);
    const USER_FASKES_ID = @json(auth()->user()->faskes_id);
    const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    let pengirimanCache = [];
    let kurirAktifCache = [];

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text ?? '';
        return div.innerHTML;
    }

    function showAlert(type, message) {
        const container = document.getElementById('api-alert-container');
        container.className = `p-4 rounded-xl border text-sm flex items-center justify-between ${
            type === 'success'
                ? 'bg-emerald-50 border-emerald-200 text-emerald-800'
                : 'bg-red-50 border-red-200 text-red-800'
        }`;
        container.innerHTML = `
            <span>${escapeHtml(message)}</span>
            <button type="button" onclick="this.parentElement.classList.add('hidden')" class="font-bold cursor-pointer">&times;</button>
        `;
        container.classList.remove('hidden');
    }

    async function muatSemuaData() {
        const tasks = [loadPengiriman()];
        if (CAN_CREATE) {
            tasks.push(loadReadyPersetujuan(), loadKurirAktif());
        }
        await Promise.all(tasks);
    }

    async function loadKurirAktif() {
        try {
            const res = await fetch('/api/kurir?status=aktif', { headers: { 'Accept': 'application/json' } });
            const json = await res.json();
            if (res.ok && json.status === 'success') {
                kurirAktifCache = json.data || [];
                const select = document.getElementById('create-kurir_id');
                const hint = document.getElementById('kurir-empty-hint');
                if (kurirAktifCache.length === 0) {
                    select.innerHTML = `<option value="">-- Tidak ada kurir aktif --</option>`;
                    hint.classList.remove('hidden');
                } else {
                    hint.classList.add('hidden');
                    select.innerHTML = `<option value="">-- Pilih Kurir / Kendaraan --</option>` +
                        kurirAktifCache.map(k => `<option value="${k.id}">${escapeHtml(k.nama_kurir)} (${escapeHtml(k.jenis_kendaraan)} • ${escapeHtml(k.plat_nomor)})</option>`).join('');
                }
            }
        } catch (e) {}
    }

    async function loadReadyPersetujuan() {
        const container = document.getElementById('ready-container');
        try {
            const res = await fetch('/api/persetujuan?status=disetujui', { headers: { 'Accept': 'application/json' } });
            const json = await res.json();
            if (!res.ok || json.status !== 'success') {
                container.innerHTML = `<p class="text-xs text-red-600 text-center py-6">${escapeHtml(json.message || 'Gagal memuat data.')}</p>`;
                return;
            }

            const rows = (json.data || []).filter(p =>
                p.rekomendasi?.penyedia_faskes_id === USER_FASKES_ID &&
                (!p.pengiriman || p.pengiriman.length === 0)
            );
            document.getElementById('stat-siap-kirim').textContent = rows.length;
            document.getElementById('ready-count-badge').textContent = `(${rows.length} siap kirim)`;

            if (rows.length === 0) {
                container.innerHTML = `<p class="text-xs text-slate-400 text-center py-6">Tidak ada persetujuan bantuan yang menunggu penerbitan surat jalan.</p>`;
                return;
            }

            container.innerHTML = rows.map(p => {
                const rek = p.rekomendasi || {};
                const perm = rek.permintaan || {};
                const itemsText = (perm.items || []).map(it => `${escapeHtml(it.nama_obat)} (${it.qty} ${escapeHtml(it.satuan)})`).join(', ') || '-';
                return `
                    <div class="rounded-xl border border-slate-200 p-4 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-xs font-bold text-slate-400">Persetujuan #${p.id}</span>
                                <span class="font-bold text-slate-900 text-sm">Tujuan: ${escapeHtml(perm.faskes?.nama_faskes || '-')}</span>
                                <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold">Disetujui</span>
                            </div>
                            <p class="text-xs text-slate-600">Obat: ${itemsText}</p>
                            ${p.catatan ? `<p class="text-xs text-slate-400">Catatan kesediaan: ${escapeHtml(p.catatan)}</p>` : ''}
                        </div>
                        <button type="button" onclick="openCreateModal(${p.id}, '${escapeHtml(perm.faskes?.nama_faskes || '')}')" class="px-4 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold shrink-0 cursor-pointer">
                            Terbitkan Surat Jalan
                        </button>
                    </div>
                `;
            }).join('');
        } catch (e) {
            container.innerHTML = `<p class="text-xs text-red-600 text-center py-6">Terjadi kesalahan jaringan.</p>`;
        }
    }

    async function loadPengiriman() {
        const tbody = document.getElementById('pengiriman-table-body');
        const params = new URLSearchParams();
        const status = document.getElementById('filter-status').value;
        const search = document.getElementById('filter-search').value.trim();
        if (status) params.set('status', status);
        if (search) params.set('search', search);

        try {
            const res = await fetch(`/api/pengiriman${params.toString() ? '?' + params.toString() : ''}`, { headers: { 'Accept': 'application/json' } });
            const json = await res.json();
            if (!res.ok || json.status !== 'success') {
                tbody.innerHTML = `<tr><td colspan="6" class="px-5 py-8 text-center text-red-600 text-xs">${escapeHtml(json.message || 'Gagal memuat surat jalan.')}</td></tr>`;
                return;
            }

            const rows = json.data || [];
            pengirimanCache = rows;
            document.getElementById('stat-total-surat').textContent = rows.length;
            document.getElementById('stat-dikirim').textContent = rows.filter(r => ['dikirim', 'dalam_perjalanan'].includes(r.status)).length;

            if (rows.length === 0) {
                tbody.innerHTML = `<tr><td colspan="6" class="px-5 py-10 text-center text-slate-400 text-xs">Belum ada surat jalan pengiriman yang diterbitkan.</td></tr>`;
                return;
            }

            tbody.innerHTML = rows.map(item => {
                const rek = item.persetujuan?.rekomendasi || {};
                const asal = rek.penyedia_faskes?.nama_faskes || '-';
                const tujuan = rek.permintaan?.faskes?.nama_faskes || '-';
                const kurir = item.kurir || {};
                const isOwner = CAN_CREATE && USER_FASKES_ID === rek.penyedia_faskes_id;

                const statusColors = {
                    disiapkan: 'bg-amber-50 text-amber-700 border-amber-200',
                    dikirim: 'bg-sky-50 text-sky-700 border-sky-200',
                    dalam_perjalanan: 'bg-indigo-50 text-indigo-700 border-indigo-200',
                    diterima: 'bg-emerald-50 text-emerald-700 border-emerald-200',
                };
                const statusClass = statusColors[item.status] || 'bg-slate-100 text-slate-700 border-slate-200';
                const statusLabel = (item.status || '-').replace('_', ' ').replace(/\b\w/g, c => c.toUpperCase());

                const editDeleteBtns = isOwner && item.status !== 'diterima'
                    ? `<button type="button" onclick="openEditModal(${item.id})" class="px-2.5 py-1 rounded-lg bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-200 text-xs font-semibold cursor-pointer">Edit Instruksi</button>
                       <button type="button" onclick="hapusPengiriman(${item.id})" class="px-2.5 py-1 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 text-xs font-semibold cursor-pointer">Hapus</button>`
                    : '';

                return `
                    <tr class="hover:bg-slate-50/70 transition">
                        <td class="px-5 py-3.5">
                            <a href="/pengiriman/${item.id}" class="font-mono font-bold text-teal-700 hover:underline">${escapeHtml(item.no_surat_jalan)}</a>
                            <p class="text-[11px] text-slate-400">Permintaan #${rek.permintaan_id ?? '-'}</p>
                        </td>
                        <td class="px-5 py-3.5">
                            <p class="text-xs text-slate-500">Dari: <span class="font-semibold text-slate-800">${escapeHtml(asal)}</span></p>
                            <p class="text-xs text-slate-500">Ke: <span class="font-semibold text-slate-800">${escapeHtml(tujuan)}</span></p>
                        </td>
                        <td class="px-5 py-3.5">
                            <p class="font-semibold text-slate-800 text-xs">${escapeHtml(kurir.nama_kurir || '-')}</p>
                            <p class="text-[11px] text-slate-500 font-mono">${escapeHtml(kurir.jenis_kendaraan || '')} &bull; ${escapeHtml(kurir.plat_nomor || '-')}</p>
                        </td>
                        <td class="px-5 py-3.5 text-xs text-slate-600 max-w-xs">${escapeHtml(item.instruksi || '-')}</td>
                        <td class="px-5 py-3.5">
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-bold border ${statusClass}">${escapeHtml(statusLabel)}</span>
                        </td>
                        <td class="px-5 py-3.5 text-right space-x-1.5 whitespace-nowrap">
                            <a href="/pengiriman/${item.id}" class="inline-block px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 text-xs font-semibold">Lihat Surat</a>
                            ${editDeleteBtns}
                        </td>
                    </tr>
                `;
            }).join('');
        } catch (e) {
            tbody.innerHTML = `<tr><td colspan="6" class="px-5 py-8 text-center text-red-600 text-xs">Gagal menghubungi server.</td></tr>`;
        }
    }

    function openCreateModal(persetujuanId, tujuanFaskes) {
        document.getElementById('create-persetujuan_id').value = persetujuanId;
        document.getElementById('create-instruksi').value = '';
        document.getElementById('create-modal-subtitle').textContent = `Persetujuan #${persetujuanId} • Tujuan: ${tujuanFaskes || '-'}`;
        document.getElementById('modal-create-pengiriman').classList.remove('hidden');
    }

    function closeCreateModal() {
        document.getElementById('modal-create-pengiriman').classList.add('hidden');
    }

    async function submitCreatePengiriman(e) {
        e.preventDefault();
        const persetujuanId = Number(document.getElementById('create-persetujuan_id').value);
        const kurirId = Number(document.getElementById('create-kurir_id').value);
        const tglKirim = document.getElementById('create-tgl_kirim').value;
        const estimasiTiba = document.getElementById('create-estimasi_tiba').value;
        const instruksi = document.getElementById('create-instruksi').value.trim();

        try {
            const res = await fetch('/api/pengiriman', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                },
                body: JSON.stringify({
                    persetujuan_id: persetujuanId,
                    kurir_id: kurirId,
                    tgl_kirim: tglKirim || null,
                    estimasi_tiba: estimasiTiba || null,
                    instruksi: instruksi || null,
                }),
            });
            const json = await res.json();
            if (!res.ok || json.status !== 'success') {
                showAlert('error', json.message || 'Gagal menerbitkan surat jalan.');
                return;
            }
            closeCreateModal();
            showAlert('success', json.message);
            await muatSemuaData();
        } catch (err) {
            showAlert('error', 'Gagal menghubungi server.');
        }
    }

    function openEditModal(id) {
        const item = pengirimanCache.find(p => p.id === id);
        if (!item) return;
        document.getElementById('edit-pengiriman_id').value = id;
        document.getElementById('edit-instruksi').value = item.instruksi || '';
        document.getElementById('edit-modal-subtitle').textContent = `Surat Jalan ${item.no_surat_jalan}`;
        document.getElementById('modal-edit-pengiriman').classList.remove('hidden');
    }

    function closeEditModal() {
        document.getElementById('modal-edit-pengiriman').classList.add('hidden');
    }

    async function submitEditPengiriman(e) {
        e.preventDefault();
        const id = Number(document.getElementById('edit-pengiriman_id').value);
        const instruksi = document.getElementById('edit-instruksi').value.trim();

        try {
            const res = await fetch(`/api/pengiriman/${id}`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                },
                body: JSON.stringify({ instruksi: instruksi || null }),
            });
            const json = await res.json();
            if (!res.ok || json.status !== 'success') {
                showAlert('error', json.message || 'Gagal memperbarui instruksi.');
                return;
            }
            closeEditModal();
            showAlert('success', json.message);
            await muatSemuaData();
        } catch (err) {
            showAlert('error', 'Gagal menghubungi server.');
        }
    }

    async function hapusPengiriman(id) {
        if (!confirm('Hapus surat jalan pengiriman ini? Status permintaan akan dikembalikan ke Disetujui.')) return;
        try {
            const res = await fetch(`/api/pengiriman/${id}`, {
                method: 'DELETE',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                },
            });
            const json = await res.json();
            if (!res.ok || json.status !== 'success') {
                showAlert('error', json.message || 'Gagal menghapus surat jalan.');
                return;
            }
            showAlert('success', json.message);
            await muatSemuaData();
        } catch (err) {
            showAlert('error', 'Gagal menghubungi server.');
        }
    }

    document.addEventListener('DOMContentLoaded', muatSemuaData);
</script>
@endpush
