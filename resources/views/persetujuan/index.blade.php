@extends('layouts.dashboard')

@section('title', 'Persetujuan Bantuan - MedStock.id')

@section('dashboard_content')
<div class="space-y-6">

    {{-- ===== PAGE HEADER ===== --}}
    <div class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200/80 shadow-2xs relative overflow-hidden">
        <div class="absolute inset-y-0 right-0 w-72 bg-gradient-to-l from-emerald-50/90 to-transparent pointer-events-none"></div>

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 relative">
            <div>
                <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-teal-600 mb-1">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span class="text-slate-500 normal-case font-medium">Tanggapan &amp; Persetujuan Bantuan Penyedia</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                    Persetujuan Bantuan Obat
                </h1>
                <p class="text-sm text-slate-500 mt-1 max-w-2xl">
                    Nyatakan kesediaan atau penolakan untuk menyuplai obat darurat berdasarkan rekomendasi distribusi Dinas Kesehatan, kelola catatan kesediaan, dan teruskan ke penerbitan surat jalan.
                </p>
            </div>

            <div class="shrink-0 flex items-center gap-2">
                <a
                    href="{{ route('pengiriman.index') }}"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs sm:text-sm font-semibold border border-slate-200 transition"
                >
                    <span>Surat Jalan Pengiriman &rarr;</span>
                </a>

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
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Menunggu Tanggapan</p>
                <p id="stat-menunggu" class="text-2xl font-extrabold text-slate-900">0</p>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-2xs flex items-center gap-4">
            <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
            </div>
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Bantuan Disetujui</p>
                <p id="stat-disetujui" class="text-2xl font-extrabold text-emerald-700">0</p>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-2xs flex items-center gap-4">
            <div class="w-11 h-11 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </div>
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Ditolak</p>
                <p id="stat-ditolak" class="text-2xl font-extrabold text-rose-700">0</p>
            </div>
        </div>
    </div>

    {{-- ===== REKOMENDASI MENUNGGU PERSETUJUAN ===== --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold text-slate-800">Rekomendasi Menunggu Tanggapan</h2>
                <p class="text-xs text-slate-400">Daftar penunjukan distribusi dari Dinkes yang perlu ditanggapi kesediaannya.</p>
            </div>
            <span id="pending-count-badge" class="text-xs text-slate-400">(Memuat...)</span>
        </div>

        <div id="pending-container" class="p-6 space-y-4">
            <p class="text-sm text-slate-500 text-center py-6">Memuat daftar rekomendasi...</p>
        </div>
    </div>

    {{-- ===== RIWAYAT PERSETUJUAN BANTUAN ===== --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold text-slate-800">Riwayat Tanggapan &amp; Persetujuan Bantuan</h2>
                <p class="text-xs text-slate-400">Riwayat form kesediaan, edit catatan, pembatalan, dan status penerbitan surat jalan.</p>
            </div>
            <div class="flex items-center gap-2">
                <select id="filter-status" onchange="loadPersetujuan()" class="px-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500">
                    <option value="">Semua Status</option>
                    <option value="disetujui">Disetujui</option>
                    <option value="ditolak">Ditolak</option>
                </select>
                <input
                    type="text"
                    id="filter-search"
                    placeholder="Cari faskes / catatan..."
                    onkeydown="if(event.key==='Enter'){loadPersetujuan()}"
                    class="px-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500"
                >
                <button type="button" onclick="loadPersetujuan()" class="px-3 py-1.5 rounded-xl bg-slate-800 text-white text-xs font-semibold cursor-pointer">
                    Cari
                </button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200/80 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="px-5 py-3.5">Permintaan &amp; Peminta</th>
                        <th class="px-5 py-3.5">Penyedia &amp; Obat</th>
                        <th class="px-5 py-3.5">Catatan Kesediaan</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5">Surat Jalan</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody id="persetujuan-table-body" class="divide-y divide-slate-100 text-sm">
                    <tr>
                        <td colspan="6" class="px-5 py-10 text-center text-slate-400 text-xs">Memuat riwayat persetujuan...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- ===== MODAL: BUAT TANGGAPAN PERSETUJUAN (CREATE) ===== --}}
<div id="modal-create-persetujuan" class="fixed inset-0 z-50 flex items-center justify-center p-4 hidden" role="dialog" aria-modal="true">
    <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-xs" onclick="closeCreateModal()"></div>
    <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-md border border-slate-200">
        <div class="flex items-center justify-between px-6 pt-6 pb-4 border-b border-slate-100">
            <div>
                <h2 class="text-base font-bold text-slate-900">Form Tanggapan Kesediaan Bantuan</h2>
                <p id="create-modal-subtitle" class="text-xs text-slate-500 mt-0.5">-</p>
            </div>
            <button type="button" onclick="closeCreateModal()" class="p-1.5 rounded-lg hover:bg-slate-100 text-slate-500 cursor-pointer">&times;</button>
        </div>

        <form onsubmit="submitCreatePersetujuan(event)" class="px-6 py-5 space-y-4">
            <input type="hidden" id="create-rekomendasi_id">
            <div>
                <label for="create-status" class="block text-xs font-semibold text-slate-700 mb-1.5">Keputusan Kesediaan <span class="text-red-500">*</span></label>
                <select id="create-status" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500">
                    <option value="disetujui">Setujui &amp; Siap Menyuplai Obat</option>
                    <option value="ditolak">Tolak Rekomendasi (Stok Tidak Siap)</option>
                </select>
            </div>

            <div>
                <label for="create-catatan" class="block text-xs font-semibold text-slate-700 mb-1.5">Catatan Kesediaan</label>
                <textarea id="create-catatan" rows="3" maxlength="1000" placeholder="Contoh: Stok siap dikemas, dapat dikirim hari ini pukul 10.00 WIB..." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500 resize-none"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeCreateModal()" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 text-xs font-semibold cursor-pointer">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold cursor-pointer">Simpan Tanggapan</button>
            </div>
        </form>
    </div>
</div>

{{-- ===== MODAL: EDIT CATATAN PERSETUJUAN (UPDATE) ===== --}}
<div id="modal-edit-persetujuan" class="fixed inset-0 z-50 flex items-center justify-center p-4 hidden" role="dialog" aria-modal="true">
    <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-xs" onclick="closeEditModal()"></div>
    <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-md border border-slate-200">
        <div class="flex items-center justify-between px-6 pt-6 pb-4 border-b border-slate-100">
            <div>
                <h2 class="text-base font-bold text-slate-900">Edit Catatan Persetujuan</h2>
                <p id="edit-modal-subtitle" class="text-xs text-slate-500 mt-0.5">-</p>
            </div>
            <button type="button" onclick="closeEditModal()" class="p-1.5 rounded-lg hover:bg-slate-100 text-slate-500 cursor-pointer">&times;</button>
        </div>

        <form onsubmit="submitEditPersetujuan(event)" class="px-6 py-5 space-y-4">
            <input type="hidden" id="edit-persetujuan_id">
            <div>
                <label for="edit-catatan" class="block text-xs font-semibold text-slate-700 mb-1.5">Catatan Kesediaan</label>
                <textarea id="edit-catatan" rows="4" maxlength="1000" placeholder="Perbarui catatan kesiapan suplai obat..." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500 resize-none"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeEditModal()" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 text-xs font-semibold cursor-pointer">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold cursor-pointer">Perbarui Catatan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const USER_ROLE = @json(strtolower(auth()->user()->role ?? ''));
    const USER_FASKES_ID = @json(auth()->user()->faskes_id);
    const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    let persetujuanCache = [];
    let pendingCountInitialized = false;
    let previousPendingCount = 0;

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
        await Promise.all([loadPendingRekomendasi(), loadPersetujuan()]);
    }

    async function loadPendingRekomendasi() {
        const container = document.getElementById('pending-container');
        try {
            const res = await fetch('/api/rekomendasi?status=menunggu_persetujuan', { headers: { 'Accept': 'application/json' } });
            const json = await res.json();
            if (!res.ok || json.status !== 'success') {
                container.innerHTML = `<p class="text-xs text-red-600 text-center py-6">${escapeHtml(json.message || 'Gagal memuat rekomendasi.')}</p>`;
                return;
            }

            const rows = (json.data || []).filter(r => !r.latest_persetujuan);
            document.getElementById('stat-menunggu').textContent = rows.length;
            document.getElementById('pending-count-badge').textContent = `(${rows.length} menunggu)`;
            if (pendingCountInitialized && rows.length > previousPendingCount) {
                const newRequests = rows.length - previousPendingCount;
                showAlert('success', `${newRequests} permintaan bantuan baru masuk. Silakan periksa dan berikan tanggapan.`);
            }
            previousPendingCount = rows.length;
            pendingCountInitialized = true;

            if (rows.length === 0) {
                container.innerHTML = `<p class="text-xs text-slate-400 text-center py-6">Tidak ada rekomendasi distribusi yang sedang menunggu tanggapan.</p>`;
                return;
            }

            container.innerHTML = rows.map(r => {
                const canDecide = ['faskes', 'penyedia'].includes(USER_ROLE) && USER_FASKES_ID && USER_FASKES_ID === r.penyedia_faskes_id;
                const itemsText = (r.permintaan?.items || []).map(it => `${escapeHtml(it.nama_obat)} (${it.qty} ${escapeHtml(it.satuan)})`).join(', ') || 'Tidak ada item';
                const actionButtons = canDecide
                    ? `<div class="flex items-center gap-2 shrink-0">
                           <button type="button" onclick="openCreateModal(${r.id}, 'disetujui', '${escapeHtml(r.permintaan?.faskes?.nama_faskes || '')}')" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold cursor-pointer">Setujui Bantuan</button>
                           <button type="button" onclick="openCreateModal(${r.id}, 'ditolak', '${escapeHtml(r.permintaan?.faskes?.nama_faskes || '')}')" class="px-3.5 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-semibold cursor-pointer">Tolak</button>
                       </div>`
                    : `<span class="text-[11px] font-medium text-slate-400">Menunggu respon penyedia</span>`;

                return `
                    <div class="rounded-xl border border-slate-200 p-4 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-xs font-bold text-slate-400">Rekomendasi #${r.id}</span>
                                <span class="font-bold text-slate-900 text-sm">${escapeHtml(r.permintaan?.faskes?.nama_faskes || '-')}</span>
                                <span class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200 text-[10px] font-bold">${escapeHtml(r.permintaan?.urgensi?.nama_level || '-')}</span>
                            </div>
                            <p class="text-xs text-slate-600">Penyedia ditunjuk: <span class="font-semibold">${escapeHtml(r.penyedia_faskes?.nama_faskes || '-')}</span> &bull; Skor: <span class="font-bold text-teal-700">${r.skor_kecocokan ?? 0}</span></p>
                            <p class="text-xs text-slate-500">Kebutuhan: ${itemsText}</p>
                        </div>
                        ${actionButtons}
                    </div>
                `;
            }).join('');
        } catch (e) {
            container.innerHTML = `<p class="text-xs text-red-600 text-center py-6">Terjadi kesalahan jaringan.</p>`;
        }
    }

    async function loadPersetujuan() {
        const tbody = document.getElementById('persetujuan-table-body');
        const params = new URLSearchParams();
        const status = document.getElementById('filter-status').value;
        const search = document.getElementById('filter-search').value.trim();
        if (status) params.set('status', status);
        if (search) params.set('search', search);

        try {
            const res = await fetch(`/api/persetujuan${params.toString() ? '?' + params.toString() : ''}`, { headers: { 'Accept': 'application/json' } });
            const json = await res.json();
            if (!res.ok || json.status !== 'success') {
                tbody.innerHTML = `<tr><td colspan="6" class="px-5 py-8 text-center text-red-600 text-xs">${escapeHtml(json.message || 'Gagal memuat persetujuan.')}</td></tr>`;
                return;
            }

            const rows = json.data || [];
            persetujuanCache = rows;
            document.getElementById('stat-disetujui').textContent = rows.filter(r => r.status === 'disetujui').length;
            document.getElementById('stat-ditolak').textContent = rows.filter(r => r.status === 'ditolak').length;

            if (rows.length === 0) {
                tbody.innerHTML = `<tr><td colspan="6" class="px-5 py-10 text-center text-slate-400 text-xs">Belum ada riwayat tanggapan persetujuan bantuan.</td></tr>`;
                return;
            }

            tbody.innerHTML = rows.map(item => {
                const rek = item.rekomendasi || {};
                const perm = rek.permintaan || {};
                const hasShipment = Array.isArray(item.pengiriman) && item.pengiriman.length > 0;
                const shipment = hasShipment ? item.pengiriman[0] : null;
                const canMutate = ['faskes', 'penyedia'].includes(USER_ROLE) && USER_FASKES_ID && USER_FASKES_ID === rek.penyedia_faskes_id;

                const statusBadge = item.status === 'disetujui'
                    ? `<span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Disetujui</span>`
                    : `<span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200">Ditolak</span>`;

                const shipmentCell = shipment
                    ? `<a href="/pengiriman/${shipment.id}" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-teal-50 text-teal-700 border border-teal-200 text-xs font-semibold hover:bg-teal-100">${escapeHtml(shipment.no_surat_jalan)}</a>`
                    : (item.status === 'disetujui' && USER_FASKES_ID === rek.penyedia_faskes_id
                        ? `<a href="/pengiriman" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-teal-50 text-teal-700 border border-teal-200 text-xs font-semibold hover:bg-teal-100">Buat Surat Jalan &rarr;</a>`
                        : `<span class="text-xs text-slate-400">-</span>`);

                const actions = canMutate
                    ? `<button type="button" onclick="openEditModal(${item.id})" class="px-2.5 py-1 rounded-lg bg-teal-50 hover:bg-teal-100 text-teal-700 border border-teal-200 text-xs font-semibold cursor-pointer">Edit Catatan</button>
                       ${!hasShipment ? `<button type="button" onclick="hapusPersetujuan(${item.id})" class="px-2.5 py-1 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 text-xs font-semibold cursor-pointer">Batalkan</button>` : ''}`
                    : `<span class="text-xs text-slate-400">Lihat Saja</span>`;

                return `
                    <tr class="hover:bg-slate-50/70 transition">
                        <td class="px-5 py-3.5">
                            <p class="font-bold text-slate-900">Permintaan #${perm.id ?? '-'}</p>
                            <p class="text-xs text-slate-500">${escapeHtml(perm.faskes?.nama_faskes || '-')}</p>
                        </td>
                        <td class="px-5 py-3.5">
                            <p class="font-semibold text-slate-800">${escapeHtml(rek.penyedia_faskes?.nama_faskes || '-')}</p>
                            <p class="text-xs text-slate-500">${escapeHtml(rek.penawaran_item?.obat?.nama_obat || '-')}</p>
                        </td>
                        <td class="px-5 py-3.5 text-xs text-slate-600 max-w-xs">${escapeHtml(item.catatan || '-')}</td>
                        <td class="px-5 py-3.5">${statusBadge}<div class="mt-1"><a href="/persetujuan/${item.id}/surat" class="text-[11px] font-semibold text-teal-700 hover:underline">Pratinjau surat</a></div></td>
                        <td class="px-5 py-3.5">${shipmentCell}</td>
                        <td class="px-5 py-3.5 text-right space-x-1.5 whitespace-nowrap">${actions}</td>
                    </tr>
                `;
            }).join('');
        } catch (e) {
            tbody.innerHTML = `<tr><td colspan="6" class="px-5 py-8 text-center text-red-600 text-xs">Gagal menghubungi server.</td></tr>`;
        }
    }

    function openCreateModal(rekomendasiId, defaultStatus, targetFaskes) {
        document.getElementById('create-rekomendasi_id').value = rekomendasiId;
        document.getElementById('create-status').value = defaultStatus || 'disetujui';
        document.getElementById('create-catatan').value = '';
        document.getElementById('create-modal-subtitle').textContent = `Rekomendasi #${rekomendasiId} untuk ${targetFaskes || 'Faskes Peminta'}`;
        document.getElementById('modal-create-persetujuan').classList.remove('hidden');
    }

    function closeCreateModal() {
        document.getElementById('modal-create-persetujuan').classList.add('hidden');
    }

    async function submitCreatePersetujuan(e) {
        e.preventDefault();
        const rekomendasiId = Number(document.getElementById('create-rekomendasi_id').value);
        const status = document.getElementById('create-status').value;
        const catatan = document.getElementById('create-catatan').value.trim();

        try {
            const res = await fetch('/api/persetujuan', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                },
                body: JSON.stringify({
                    rekomendasi_id: rekomendasiId,
                    status,
                    catatan: catatan || null,
                }),
            });
            const json = await res.json();
            if (!res.ok || json.status !== 'success') {
                showAlert('error', json.message || 'Gagal menyimpan tanggapan persetujuan.');
                return;
            }
            closeCreateModal();
            const persetujuanId = json.data?.id;
            if (persetujuanId) {
                const container = document.getElementById('api-alert-container');
                const safeMessage = escapeHtml(json.message || 'Tanggapan berhasil disimpan.');
                container.className = 'p-4 rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-800 text-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3';
                container.innerHTML = `<span>${safeMessage}</span><a href="/persetujuan/${persetujuanId}/surat" class="inline-flex items-center justify-center px-4 py-2 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold">Pratinjau Surat Keterangan</a>`;
                container.classList.remove('hidden');
            } else {
                showAlert('success', json.message);
            }
            await muatSemuaData();
        } catch (err) {
            showAlert('error', 'Gagal menghubungi server.');
        }
    }

    function openEditModal(id) {
        const item = persetujuanCache.find(p => p.id === id);
        if (!item) return;
        document.getElementById('edit-persetujuan_id').value = id;
        document.getElementById('edit-catatan').value = item.catatan || '';
        document.getElementById('edit-modal-subtitle').textContent = `Persetujuan #${id} (${item.status})`;
        document.getElementById('modal-edit-persetujuan').classList.remove('hidden');
    }

    function closeEditModal() {
        document.getElementById('modal-edit-persetujuan').classList.add('hidden');
    }

    async function submitEditPersetujuan(e) {
        e.preventDefault();
        const id = Number(document.getElementById('edit-persetujuan_id').value);
        const catatan = document.getElementById('edit-catatan').value.trim();

        try {
            const res = await fetch(`/api/persetujuan/${id}`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                },
                body: JSON.stringify({ catatan: catatan || null }),
            });
            const json = await res.json();
            if (!res.ok || json.status !== 'success') {
                showAlert('error', json.message || 'Gagal memperbarui catatan.');
                return;
            }
            closeEditModal();
            showAlert('success', json.message);
            await muatSemuaData();
        } catch (err) {
            showAlert('error', 'Gagal menghubungi server.');
        }
    }

    async function hapusPersetujuan(id) {
        if (!confirm('Batalkan dan hapus tanggapan persetujuan ini?')) return;
        try {
            const res = await fetch(`/api/persetujuan/${id}`, {
                method: 'DELETE',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                },
            });
            const json = await res.json();
            if (!res.ok || json.status !== 'success') {
                showAlert('error', json.message || 'Gagal membatalkan persetujuan.');
                return;
            }
            showAlert('success', json.message);
            await muatSemuaData();
        } catch (err) {
            showAlert('error', 'Gagal menghubungi server.');
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        muatSemuaData();
        // Rekomendasi baru dari Dinkes akan muncul otomatis saat halaman terbuka.
        window.setInterval(loadPendingRekomendasi, 10000);
    });
</script>
@endpush
