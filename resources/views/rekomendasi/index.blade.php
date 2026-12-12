@extends('layouts.dashboard')

@section('title', 'Rekomendasi Distribusi Obat - MedStock.id')

@section('dashboard_content')
<div class="space-y-6">

    {{-- ===== PAGE HEADER ===== --}}
    <div class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200/80 shadow-2xs relative overflow-hidden">
        <div class="absolute inset-y-0 right-0 w-72 bg-gradient-to-l from-teal-50/90 to-transparent pointer-events-none"></div>

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 relative">
            <div>
                <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-teal-600 mb-1">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                    </svg>
                    <span>PBI-12</span>
                    <span class="text-slate-300">&bull;</span>
                    <span class="text-slate-500 normal-case font-medium">Rekomendasi &amp; Pencocokan Distribusi Obat</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                    Rekomendasi Distribusi Obat
                </h1>
                <p class="text-sm text-slate-500 mt-1 max-w-2xl">
                    Pencocokan otomatis permintaan darurat dengan stok surplus tersedia berdasarkan tingkat urgensi, kedekatan wilayah, kecukupan stok, dan prioritas kedaluwarsa terdekat (FEFO).
                </p>
            </div>

            <div class="shrink-0 flex items-center gap-2">
                @if (! $canManage)
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-slate-100 text-slate-600 border border-slate-200 text-xs font-medium">
                        Mode Pantau Faskes
                    </span>
                @endif
                <button
                    type="button"
                    onclick="muatSemuaData()"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold shadow-xs transition-all cursor-pointer"
                >
                    <span>Perbarui Pencocokan</span>
                </button>
            </div>
        </div>
    </div>

    {{-- ===== DYNAMIC API FEEDBACK ALERT ===== --}}
    <div id="api-alert-container" class="hidden"></div>

    {{-- ===== STATS SUMMARY ===== --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-2xs flex items-center gap-4">
            <div class="w-11 h-11 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                </svg>
            </div>
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Permintaan Aktif</p>
                <p id="stat-total-permintaan" class="text-2xl font-extrabold text-slate-900">0</p>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-2xs flex items-center gap-4">
            <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Kandidat Cocok</p>
                <p id="stat-total-kandidat" class="text-2xl font-extrabold text-slate-900">0</p>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-2xs flex items-center gap-4">
            <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Menunggu Persetujuan</p>
                <p id="stat-menunggu" class="text-2xl font-extrabold text-slate-900">0</p>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-2xs flex items-center gap-4">
            <div class="w-11 h-11 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
            </div>
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Disetujui</p>
                <p id="stat-disetujui" class="text-2xl font-extrabold text-slate-900">0</p>
            </div>
        </div>
    </div>

    {{-- ===== FILTER BAR ===== --}}
    <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-2xs">
        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
            <div>
                <label for="filter-urgensi" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Tingkat Urgensi</label>
                <select id="filter-urgensi" onchange="muatSemuaData()" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500">
                    <option value="">Semua Tingkat Urgensi</option>
                    @foreach ($urgensiList as $urgensi)
                        <option value="{{ $urgensi->id }}">{{ $urgensi->nama_level }} ({{ $urgensi->batas_waktu_jam }} Jam)</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="filter-wilayah" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Wilayah / Zona</label>
                <select id="filter-wilayah" onchange="muatSemuaData()" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500">
                    <option value="">Semua Wilayah</option>
                    @foreach ($wilayahList as $wilayah)
                        <option value="{{ $wilayah->id }}">{{ $wilayah->nama_wilayah }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="filter-search" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Cari Faskes / Obat</label>
                <input
                    type="text"
                    id="filter-search"
                    placeholder="Nama faskes atau obat..."
                    onkeydown="if(event.key==='Enter'){muatSemuaData()}"
                    class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500"
                />
            </div>

            <div class="flex items-end gap-2">
                <button
                    type="button"
                    onclick="muatSemuaData()"
                    class="flex-1 px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold transition cursor-pointer"
                >
                    Terapkan Filter
                </button>
                <button
                    type="button"
                    onclick="resetFilter()"
                    class="px-3 py-2 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-600 text-xs font-semibold transition cursor-pointer"
                >
                    Reset
                </button>
            </div>
        </div>
    </div>

    {{-- ===== HASIL PENCOCOKAN & SKOR REKOMENDASI ===== --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold text-slate-800">Hasil Pencocokan Permintaan &amp; Stok Surplus</h2>
                <p class="text-xs text-slate-400">Diurutkan berdasarkan prioritas urgensi, kedekatan wilayah, stok, dan FEFO.</p>
            </div>
            <span id="matching-count-badge" class="text-xs text-slate-400">(Memuat...)</span>
        </div>

        <div id="matching-container" class="p-6 space-y-5">
            <p class="text-sm text-slate-500 text-center py-8">Memuat data pencocokan distribusi...</p>
        </div>
    </div>

    {{-- ===== RIWAYAT REKOMENDASI DITERBITKAN ===== --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold text-slate-800">Daftar Rekomendasi Distribusi Diterbitkan</h2>
                <p class="text-xs text-slate-400">Riwayat alokasi penyedia yang telah dipilih dan status persetujuannya.</p>
            </div>
            <span id="history-count-badge" class="text-xs text-slate-400">(Memuat...)</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200/80 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="px-5 py-3.5">Permintaan &amp; Peminta</th>
                        <th class="px-5 py-3.5">Faskes Penyedia</th>
                        <th class="px-5 py-3.5">Skor</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody id="rekomendasi-table-body" class="divide-y divide-slate-100 text-sm">
                    <tr>
                        <td colspan="5" class="px-5 py-10 text-center text-slate-400 text-xs">Memuat riwayat rekomendasi...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const CAN_MANAGE = @json($canManage);
    const USER_ROLE = @json(strtolower(auth()->user()->role ?? ''));
    const USER_FASKES_ID = @json(auth()->user()->faskes_id);
    const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    function showAlert(type, message) {
        const container = document.getElementById('api-alert-container');
        const isSuccess = type === 'success';
        container.className = `p-4 rounded-xl border text-sm flex items-center justify-between ${
            isSuccess
                ? 'bg-emerald-50 border-emerald-200 text-emerald-800'
                : 'bg-red-50 border-red-200 text-red-800'
        }`;
        container.innerHTML = `
            <span>${escapeHtml(message)}</span>
            <button type="button" onclick="this.parentElement.classList.add('hidden')" class="font-bold cursor-pointer">&times;</button>
        `;
        container.classList.remove('hidden');
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text ?? '';
        return div.innerHTML;
    }

    function buildFilterQuery() {
        const params = new URLSearchParams();
        const urgensi = document.getElementById('filter-urgensi').value;
        const wilayah = document.getElementById('filter-wilayah').value;
        const search = document.getElementById('filter-search').value.trim();

        if (urgensi) params.set('urgensi_id', urgensi);
        if (wilayah) params.set('wilayah_id', wilayah);
        if (search) params.set('search', search);
        return params.toString();
    }

    function resetFilter() {
        document.getElementById('filter-urgensi').value = '';
        document.getElementById('filter-wilayah').value = '';
        document.getElementById('filter-search').value = '';
        muatSemuaData();
    }

    async function muatSemuaData() {
        await Promise.all([loadPencocokan(), loadRiwayatRekomendasi()]);
    }

    async function loadPencocokan() {
        const container = document.getElementById('matching-container');
        const query = buildFilterQuery();
        const url = `/api/rekomendasi-distribusi${query ? '?' + query : ''}`;

        try {
            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
            const json = await res.json();

            if (!res.ok || json.status !== 'success') {
                container.innerHTML = `<p class="text-sm text-red-600 text-center py-8">${escapeHtml(json.message || 'Gagal memuat pencocokan.')}</p>`;
                return;
            }

            const list = json.data || [];
            document.getElementById('stat-total-permintaan').textContent = list.length;
            const totalKandidat = list.reduce((sum, item) => sum + (item.total_kandidat || 0), 0);
            document.getElementById('stat-total-kandidat').textContent = totalKandidat;
            document.getElementById('matching-count-badge').textContent = `(${list.length} permintaan)`;

            if (list.length === 0) {
                container.innerHTML = `<p class="text-sm text-slate-400 text-center py-8">Tidak ada permintaan darurat aktif yang sesuai dengan filter.</p>`;
                return;
            }

            container.innerHTML = list.map(entry => {
                const p = entry.permintaan;
                const itemsHtml = (p.items || []).map(it =>
                    `<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 text-xs font-semibold">${escapeHtml(it.nama_obat)} &bull; ${it.qty} ${escapeHtml(it.satuan)}</span>`
                ).join(' ');

                const kandidatHtml = (entry.kandidat || []).length === 0
                    ? `<div class="p-4 rounded-xl bg-slate-50 border border-dashed border-slate-200 text-xs text-slate-500">Belum ada stok surplus yang belum kedaluwarsa dan mencukupi untuk item permintaan ini.</div>`
                    : `<div class="grid grid-cols-1 md:grid-cols-2 gap-3">${entry.kandidat.map(k => renderKandidatCard(p.id, k)).join('')}</div>`;

                return `
                    <div class="rounded-2xl border border-slate-200/90 p-5 space-y-4 bg-slate-50/40">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-xs font-bold text-slate-400">#${p.id}</span>
                                    <h3 class="text-base font-extrabold text-slate-900">${escapeHtml(p.faskes?.nama_faskes || '-')}</h3>
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                        ${escapeHtml(p.urgensi?.nama_level || '-')} (${p.urgensi?.batas_waktu_jam ?? '-'} Jam)
                                    </span>
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-slate-100 text-slate-600 border border-slate-200">
                                        ${escapeHtml(p.faskes?.nama_wilayah || '-')}
                                    </span>
                                </div>
                                <div class="mt-2 flex flex-wrap gap-1.5">${itemsHtml || '<span class="text-xs text-slate-400">Belum ada item obat</span>'}</div>
                            </div>
                            <div class="text-left sm:text-right shrink-0">
                                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Kandidat Cocok</span>
                                <p class="text-lg font-extrabold text-teal-700">${entry.total_kandidat} Penyedia</p>
                            </div>
                        </div>
                        ${kandidatHtml}
                    </div>
                `;
            }).join('');
        } catch (err) {
            container.innerHTML = `<p class="text-sm text-red-600 text-center py-8">Terjadi kesalahan jaringan saat memuat pencocokan.</p>`;
        }
    }

    function renderKandidatCard(permintaanId, k) {
        const wilayahBadge = k.satu_wilayah
            ? `<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Satu Wilayah</span>`
            : `<span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-600 border border-slate-200">${escapeHtml(k.nama_wilayah)}</span>`;

        const actionBtn = CAN_MANAGE
            ? (k.sudah_direkomendasikan
                ? `<span class="inline-flex items-center px-3 py-1.5 rounded-xl bg-teal-50 text-teal-700 border border-teal-200 text-xs font-semibold">Sudah Direkomendasikan</span>`
                : `<button type="button" onclick="terbitkanRekomendasi(${permintaanId}, ${k.penyedia_faskes_id}, ${k.penawaran_item_id})" class="px-3.5 py-1.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold transition cursor-pointer">Pilih &amp; Terbitkan</button>`)
            : '';

        return `
            <div class="bg-white rounded-xl border border-slate-200 p-4 flex flex-col justify-between gap-3">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-bold text-slate-900">${escapeHtml(k.nama_faskes)}</p>
                        <p class="text-xs text-slate-500">${escapeHtml(k.jenis_faskes)} &bull; ${escapeHtml(k.kota || '-')}</p>
                        <div class="mt-1.5 flex flex-wrap items-center gap-1.5">${wilayahBadge}</div>
                    </div>
                    <div class="text-right shrink-0">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Skor</span>
                        <p class="text-xl font-extrabold text-teal-600">${k.skor_kecocokan}</p>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2 text-xs bg-slate-50 rounded-lg p-2.5 border border-slate-100">
                    <div>
                        <span class="text-slate-400 block text-[10px] uppercase font-semibold">Obat &amp; Stok</span>
                        <span class="font-bold text-slate-800">${escapeHtml(k.nama_obat)} (${k.jumlah_tersedia} ${escapeHtml(k.satuan)})</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[10px] uppercase font-semibold">Kedaluwarsa (FEFO)</span>
                        <span class="font-bold text-slate-800">${escapeHtml(k.tgl_kadaluwarsa)} (${k.sisa_hari_kadaluwarsa} hari)</span>
                    </div>
                </div>

                <div class="flex items-center justify-between gap-2 text-[11px] text-slate-500">
                    <span>U:${k.rincian_skor?.urgensi ?? 0} | W:${k.rincian_skor?.wilayah ?? 0} | S:${k.rincian_skor?.stok ?? 0} | F:${k.rincian_skor?.fefo ?? 0}</span>
                    ${actionBtn}
                </div>
            </div>
        `;
    }

    async function terbitkanRekomendasi(permintaanId, penyediaFaskesId, penawaranItemId) {
        try {
            const res = await fetch('/api/rekomendasi', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                },
                body: JSON.stringify({
                    permintaan_id: permintaanId,
                    penyedia_faskes_id: penyediaFaskesId,
                    penawaran_item_id: penawaranItemId,
                }),
            });
            const json = await res.json();
            if (!res.ok || json.status !== 'success') {
                showAlert('error', json.message || 'Gagal menerbitkan rekomendasi.');
                return;
            }
            showAlert('success', json.message);
            await muatSemuaData();
        } catch (err) {
            showAlert('error', 'Gagal menghubungi server saat menerbitkan rekomendasi.');
        }
    }

    async function loadRiwayatRekomendasi() {
        const tbody = document.getElementById('rekomendasi-table-body');
        const query = buildFilterQuery();
        const url = `/api/rekomendasi${query ? '?' + query : ''}`;

        try {
            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
            const json = await res.json();

            if (!res.ok || json.status !== 'success') {
                tbody.innerHTML = `<tr><td colspan="5" class="px-5 py-8 text-center text-red-600 text-xs">${escapeHtml(json.message || 'Gagal memuat riwayat.')}</td></tr>`;
                return;
            }

            const rows = json.data || [];
            document.getElementById('history-count-badge').textContent = `(${rows.length} dokumen)`;
            document.getElementById('stat-menunggu').textContent = rows.filter(r => r.status === 'menunggu_persetujuan').length;
            document.getElementById('stat-disetujui').textContent = rows.filter(r => r.status === 'disetujui').length;

            if (rows.length === 0) {
                tbody.innerHTML = `<tr><td colspan="5" class="px-5 py-10 text-center text-slate-400 text-xs">Belum ada rekomendasi distribusi yang diterbitkan.</td></tr>`;
                return;
            }

            tbody.innerHTML = rows.map(r => {
                const statusBadge = r.status === 'disetujui'
                    ? `<span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Disetujui</span>`
                    : (r.status === 'ditolak'
                        ? `<span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-red-50 text-red-700 border border-red-200">Ditolak</span>`
                        : `<span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200">Menunggu Persetujuan</span>`);

                const canDecide = CAN_MANAGE || (USER_ROLE === 'faskes' && USER_FASKES_ID === r.penyedia_faskes_id);
                const decisionBtns = canDecide && r.status === 'menunggu_persetujuan'
                    ? `<button type="button" onclick="ubahStatusRekomendasi(${r.id}, 'disetujui')" class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold cursor-pointer">Setujui</button>
                       <button type="button" onclick="ubahStatusRekomendasi(${r.id}, 'ditolak')" class="px-2.5 py-1 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold cursor-pointer">Tolak</button>`
                    : '';

                const shipmentLink = r.latest_persetujuan?.pengiriman?.id
                    ? `<a href="/pengiriman/${r.latest_persetujuan.pengiriman.id}" class="inline-block px-2.5 py-1 rounded-lg bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-200 text-xs font-semibold">${escapeHtml(r.latest_persetujuan.pengiriman.no_surat_jalan)}</a>`
                    : (r.status === 'disetujui'
                        ? `<a href="/pengiriman" class="inline-block px-2.5 py-1 rounded-lg bg-teal-50 hover:bg-teal-100 text-teal-700 border border-teal-200 text-xs font-semibold">Surat Jalan &rarr;</a>`
                        : '');

                const deleteBtn = CAN_MANAGE
                    ? `<button type="button" onclick="hapusRekomendasi(${r.id})" class="px-2.5 py-1 rounded-lg border border-slate-200 hover:bg-slate-100 text-slate-600 text-xs font-semibold cursor-pointer">Hapus</button>`
                    : '';

                return `
                    <tr class="hover:bg-slate-50/70 transition">
                        <td class="px-5 py-3.5">
                            <p class="font-bold text-slate-900">Permintaan #${r.permintaan_id} &bull; ${escapeHtml(r.permintaan?.faskes?.nama_faskes || '-')}</p>
                            <p class="text-xs text-slate-500">${escapeHtml(r.permintaan?.urgensi?.nama_level || '-')}</p>
                        </td>
                        <td class="px-5 py-3.5">
                            <p class="font-semibold text-slate-800">${escapeHtml(r.penyedia_faskes?.nama_faskes || '-')}</p>
                            <p class="text-xs text-slate-500">${escapeHtml(r.penawaran_item?.obat?.nama_obat || r.catatan || '-')}</p>
                        </td>
                        <td class="px-5 py-3.5 font-extrabold text-teal-700">${r.skor_kecocokan ?? 0}</td>
                        <td class="px-5 py-3.5">${statusBadge}</td>
                        <td class="px-5 py-3.5 text-right space-x-1.5 whitespace-nowrap">${decisionBtns} ${shipmentLink} ${deleteBtn}</td>
                    </tr>
                `;
            }).join('');
        } catch (err) {
            tbody.innerHTML = `<tr><td colspan="5" class="px-5 py-8 text-center text-red-600 text-xs">Gagal menghubungi server.</td></tr>`;
        }
    }

    async function ubahStatusRekomendasi(id, status) {
        try {
            const res = await fetch(`/api/rekomendasi/${id}/status`, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                },
                body: JSON.stringify({ status }),
            });
            const json = await res.json();
            if (!res.ok || json.status !== 'success') {
                showAlert('error', json.message || 'Gagal memperbarui status.');
                return;
            }
            showAlert('success', json.message);
            await muatSemuaData();
        } catch (err) {
            showAlert('error', 'Terjadi kesalahan jaringan.');
        }
    }

    async function hapusRekomendasi(id) {
        if (!confirm('Hapus rekomendasi distribusi ini?')) return;
        try {
            const res = await fetch(`/api/rekomendasi/${id}`, {
                method: 'DELETE',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                },
            });
            const json = await res.json();
            if (!res.ok || json.status !== 'success') {
                showAlert('error', json.message || 'Gagal menghapus rekomendasi.');
                return;
            }
            showAlert('success', json.message);
            await muatSemuaData();
        } catch (err) {
            showAlert('error', 'Terjadi kesalahan jaringan.');
        }
    }

    document.addEventListener('DOMContentLoaded', muatSemuaData);
</script>
@endpush
