@extends('layouts.dashboard')

@section('title', 'Detail Item Surplus – ' . ($penawaran->judul ?? 'Penawaran #' . $penawaran->id) . ' - MedStock.id')

@section('dashboard_content')
<div class="space-y-6">

    {{-- ===== PAGE HEADER ===== --}}
    <div class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200/80 shadow-2xs relative overflow-hidden">
        <div class="absolute inset-y-0 right-0 w-72 bg-gradient-to-l from-teal-50/90 to-transparent pointer-events-none"></div>

        <div class="relative">
            <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-teal-600 mb-2">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                </svg>
                <span>PBI-10</span>
                <span class="text-slate-300">&bull;</span>
                <span class="text-slate-500 normal-case font-medium">Pengelolaan Detail Item Obat Surplus</span>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <a href="{{ route('penawaran.index') }}" class="text-sm text-teal-600 hover:text-teal-800 font-semibold transition">
                            ← Penawaran Surplus
                        </a>
                        <span class="text-slate-300">/</span>
                        <span class="text-sm text-slate-500 font-medium truncate">
                            {{ $penawaran->judul ?? 'Penawaran Surplus Obat' }}
                        </span>
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight mt-1">
                        Detail Item Obat Surplus
                    </h1>
                    <p class="text-sm text-slate-500 mt-1 max-w-2xl">
                        Kelola daftar item obat surplus beserta jumlah dan tanggal kedaluwarsa pada dokumen penawaran ini.
                        Hanya item dengan tanggal kedaluwarsa yang masih valid yang dapat ditambahkan.
                    </p>
                </div>

                @if ($canManage)
                    <div class="shrink-0">
                        <button
                            type="button"
                            onclick="openAddModal()"
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold shadow-xs hover:shadow transition-all cursor-pointer"
                        >
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" />
                            </svg>
                            <span>Tambah Item Obat</span>
                        </button>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- ===== DYNAMIC API FEEDBACK ALERT ===== --}}
    <div id="api-alert-container" class="hidden"></div>

    {{-- ===== INFO DOKUMEN PENAWARAN ===== --}}
    <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-2xs">
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-sm">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1">ID Dokumen</p>
                <p class="font-mono font-bold text-slate-800">#{{ $penawaran->id }}</p>
            </div>
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1">Status</p>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full border text-xs font-semibold
                    {{ strtolower($penawaran->status) === 'tersedia' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-600 border-slate-200' }}">
                    {{ ucfirst($penawaran->status) }}
                </span>
            </div>
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1">Fasilitas Kesehatan</p>
                <p class="font-semibold text-slate-800 truncate">{{ $penawaran->faskes?->nama_faskes ?? '-' }}</p>
            </div>
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1">Total Item</p>
                <p id="stat-total-item" class="text-2xl font-extrabold text-slate-900">–</p>
            </div>
        </div>
    </div>

    {{-- ===== TABLE ITEM OBAT SURPLUS ===== --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <h2 class="text-sm font-bold text-slate-800">Daftar Item Obat Surplus</h2>
                <span id="table-count-badge" class="text-xs text-slate-400">(Memuat...)</span>
            </div>

            <div class="flex items-center gap-2.5">
                @if (! $canManage)
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-slate-100 text-slate-600 border border-slate-200 text-[11px] font-medium">
                        Mode Lihat Saja
                    </span>
                @endif
                <button
                    type="button"
                    onclick="loadItems()"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-600 text-xs font-semibold transition cursor-pointer"
                >
                    <span>Muat Ulang</span>
                </button>
            </div>
        </div>

        <div id="items-loading-state" class="py-16 px-6 text-center">
            <p class="text-sm font-semibold text-slate-700">Memuat daftar item obat surplus...</p>
        </div>

        <div id="items-error-state" class="hidden py-16 px-6 text-center">
            <h3 class="text-sm font-bold text-slate-800">Gagal Memuat Item Obat</h3>
            <p id="items-error-message" class="text-xs text-slate-500 mt-1 max-w-md mx-auto"></p>
            <button type="button" onclick="loadItems()" class="mt-4 px-4 py-2 rounded-xl bg-teal-600 text-white text-xs font-semibold cursor-pointer">
                Coba Lagi
            </button>
        </div>

        <div id="items-empty-state" class="hidden py-20 px-6 text-center">
            <div class="w-12 h-12 mx-auto mb-3 rounded-xl bg-slate-100 text-slate-400 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                </svg>
            </div>
            <h3 class="text-sm font-bold text-slate-800">Belum ada item obat surplus</h3>
            <p class="text-xs text-slate-400 mt-1 max-w-sm mx-auto">
                {{ $canManage
                    ? 'Tambahkan item obat surplus beserta jumlah dan tanggal kedaluwarsanya.'
                    : 'Belum ada item obat yang tercatat pada dokumen penawaran ini.' }}
            </p>
            @if ($canManage)
                <button
                    type="button"
                    onclick="openAddModal()"
                    class="mt-4 inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold transition cursor-pointer"
                >
                    <span>+ Tambah Item Obat</span>
                </button>
            @endif
        </div>

        <div id="items-table-wrapper" class="hidden overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-100">
                        <th class="text-left px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider text-slate-400 w-16">ID</th>
                        <th class="text-left px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">Nama Obat</th>
                        <th class="text-left px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">Kategori</th>
                        <th class="text-left px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">Satuan</th>
                        <th class="text-right px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">Jumlah</th>
                        <th class="text-left px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">Tgl. Kedaluwarsa</th>
                        <th class="text-left px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">Status Exp</th>
                        @if ($canManage)
                            <th class="text-center px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody id="items-table-body" class="divide-y divide-slate-100"></tbody>
            </table>
        </div>
    </div>
</div>

@if ($canManage)
    {{-- MODAL: TAMBAH ITEM OBAT --}}
    <div id="modal-add-item" role="dialog" aria-modal="true" class="fixed inset-0 z-50 flex items-center justify-center p-4 hidden">
        <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-xs" onclick="closeAddModal()"></div>
        <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-md border border-slate-200">
            <div class="flex items-center justify-between px-6 pt-6 pb-4 border-b border-slate-100">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Tambah Item Obat Surplus</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Pilih obat, jumlah, dan tanggal kedaluwarsa.</p>
                </div>
                <button type="button" onclick="closeAddModal()" class="p-1.5 rounded-lg hover:bg-slate-100 text-slate-500 cursor-pointer">&times;</button>
            </div>
            <form id="form-add-item" onsubmit="submitAddItem(event)" class="px-6 py-5 space-y-4">
                <div>
                    <label for="add-obat-id" class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Obat <span class="text-red-500">*</span></label>
                    <select
                        id="add-obat-id"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:bg-white"
                    >
                        <option value="">-- Pilih Obat --</option>
                        @foreach ($obatList as $obat)
                            <option value="{{ $obat->id }}" data-satuan="{{ $obat->satuan }}">
                                {{ $obat->nama_obat }}{{ $obat->satuan ? ' (' . $obat->satuan . ')' : '' }}
                            </option>
                        @endforeach
                    </select>
                    <p id="add-obat-id-error" class="text-xs text-red-600 mt-1 hidden"></p>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="add-jumlah" class="block text-xs font-semibold text-slate-700 mb-1.5">Jumlah Unit <span class="text-red-500">*</span></label>
                        <input
                            type="number"
                            id="add-jumlah"
                            min="1"
                            placeholder="Contoh: 500"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:bg-white"
                        >
                        <p id="add-jumlah-error" class="text-xs text-red-600 mt-1 hidden"></p>
                    </div>
                    <div>
                        <label for="add-tgl-kadaluwarsa" class="block text-xs font-semibold text-slate-700 mb-1.5">Tgl. Kedaluwarsa <span class="text-red-500">*</span></label>
                        <input
                            type="date"
                            id="add-tgl-kadaluwarsa"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:bg-white"
                        >
                        <p id="add-tgl-error" class="text-xs text-red-600 mt-1 hidden"></p>
                    </div>
                </div>
                <div id="add-form-error" class="hidden p-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs"></div>
                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="button" onclick="closeAddModal()" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 text-sm font-medium cursor-pointer">Batal</button>
                    <button type="submit" id="btn-submit-add" class="px-5 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold shadow-xs cursor-pointer">Simpan Item</button>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL: EDIT ITEM OBAT --}}
    <div id="modal-edit-item" role="dialog" aria-modal="true" class="fixed inset-0 z-50 flex items-center justify-center p-4 hidden">
        <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-xs" onclick="closeEditModal()"></div>
        <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-md border border-slate-200">
            <div class="flex items-center justify-between px-6 pt-6 pb-4 border-b border-slate-100">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Perbarui Item Obat Surplus</h2>
                    <p id="edit-modal-subtitle" class="text-xs text-slate-500 mt-0.5">Perbarui jumlah dan tanggal kedaluwarsa item.</p>
                </div>
                <button type="button" onclick="closeEditModal()" class="p-1.5 rounded-lg hover:bg-slate-100 text-slate-500 cursor-pointer">&times;</button>
            </div>
            <form id="form-edit-item" onsubmit="submitEditItem(event)" class="px-6 py-5 space-y-4">
                <input type="hidden" id="edit-item-id" value="">
                <div>
                    <p class="text-xs font-semibold text-slate-700 mb-1">Nama Obat</p>
                    <p id="edit-nama-obat" class="text-sm font-bold text-slate-900 px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200"></p>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="edit-jumlah" class="block text-xs font-semibold text-slate-700 mb-1.5">Jumlah Unit <span class="text-red-500">*</span></label>
                        <input
                            type="number"
                            id="edit-jumlah"
                            min="1"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:bg-white"
                        >
                        <p id="edit-jumlah-error" class="text-xs text-red-600 mt-1 hidden"></p>
                    </div>
                    <div>
                        <label for="edit-tgl-kadaluwarsa" class="block text-xs font-semibold text-slate-700 mb-1.5">Tgl. Kedaluwarsa <span class="text-red-500">*</span></label>
                        <input
                            type="date"
                            id="edit-tgl-kadaluwarsa"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:bg-white"
                        >
                        <p id="edit-tgl-error" class="text-xs text-red-600 mt-1 hidden"></p>
                    </div>
                </div>
                <div id="edit-form-error" class="hidden p-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs"></div>
                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="button" onclick="closeEditModal()" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 text-sm font-medium cursor-pointer">Batal</button>
                    <button type="submit" id="btn-submit-edit" class="px-5 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold shadow-xs cursor-pointer">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL: HAPUS ITEM --}}
    <div id="modal-delete-item" role="dialog" aria-modal="true" class="fixed inset-0 z-50 flex items-center justify-center p-4 hidden">
        <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-xs" onclick="closeDeleteModal()"></div>
        <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-sm border border-slate-200">
            <div class="p-6 text-center">
                <div class="w-12 h-12 mx-auto mb-3 rounded-full bg-red-50 text-red-500 flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                </div>
                <h2 class="text-base font-bold text-slate-900">Hapus Item Obat Surplus?</h2>
                <p class="text-sm text-slate-500 mt-2">
                    Item <strong id="delete-item-label" class="text-slate-800"></strong> akan dihapus secara permanen dari dokumen penawaran ini.
                </p>
                <div id="delete-form-error" class="hidden mt-3 p-2.5 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs text-left"></div>
            </div>
            <div class="px-6 pb-6 flex gap-3">
                <input type="hidden" id="delete-item-id" value="">
                <button type="button" onclick="closeDeleteModal()" class="flex-1 px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 text-sm font-semibold cursor-pointer">Batal</button>
                <button type="button" id="btn-submit-delete" onclick="submitDeleteItem()" class="flex-1 px-4 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white text-sm font-semibold cursor-pointer">Ya, Hapus</button>
            </div>
        </div>
    </div>
@endif

@push('scripts')
<script>
    const PENAWARAN_ID = @json($penawaran->id);
    const ITEMS_API_URL = @json(url('/api/penawaran/' . $penawaran->id . '/items'));
    const ITEM_BASE_URL = @json(url('/api/penawaran/items'));
    const LOGIN_URL = @json(route('login'));
    const CAN_MANAGE = @json($canManage);

    let itemsCache = [];

    function getCsrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    function escapeHtml(value) {
        if (value === null || value === undefined) return '';
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function formatDate(dateStr) {
        if (!dateStr) return '-';
        const d = new Date(dateStr + 'T00:00:00');
        if (Number.isNaN(d.getTime())) return escapeHtml(dateStr);
        return d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
    }

    function showBannerAlert(type, message) {
        const container = document.getElementById('api-alert-container');
        const cls = type === 'success'
            ? 'bg-emerald-50 border-emerald-200 text-emerald-800'
            : 'bg-red-50 border-red-200 text-red-800';
        container.className = `p-4 rounded-xl border text-sm flex items-center justify-between ${cls}`;
        container.innerHTML = `
            <span>${escapeHtml(message)}</span>
            <button type="button" onclick="this.parentElement.classList.add('hidden')" class="ml-4 font-bold text-base leading-none cursor-pointer">&times;</button>
        `;
        container.classList.remove('hidden');
        container.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    async function apiFetch(url, options = {}) {
        const method = (options.method || 'GET').toUpperCase();
        const headers = {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            ...(options.headers || {}),
        };
        if (method !== 'GET' && method !== 'HEAD') {
            headers['Content-Type'] = 'application/json';
            headers['X-CSRF-TOKEN'] = getCsrfToken();
        }
        const response = await fetch(url, { credentials: 'same-origin', ...options, method, headers });
        if (response.status === 401) {
            window.location.href = LOGIN_URL;
            throw new Error('Sesi berakhir.');
        }
        let payload = null;
        try { payload = await response.json(); } catch (e) { payload = null; }
        if (!response.ok) {
            const err = new Error((payload && payload.message) ? payload.message : `HTTP ${response.status}`);
            err.status = response.status;
            err.payload = payload;
            throw err;
        }
        return payload;
    }

    function renderExpiryBadge(item) {
        const sisaHari = Number(item.sisa_hari_kadaluwarsa ?? 0);
        if (item.is_expired) {
            return `<span class="inline-flex items-center px-2.5 py-0.5 rounded-full border text-xs font-semibold bg-red-50 text-red-700 border-red-200">Kedaluwarsa</span>`;
        }
        if (sisaHari <= 30) {
            return `<span class="inline-flex items-center px-2.5 py-0.5 rounded-full border text-xs font-semibold bg-amber-50 text-amber-700 border-amber-200">Segera (${sisaHari}h)</span>`;
        }
        return `<span class="inline-flex items-center px-2.5 py-0.5 rounded-full border text-xs font-semibold bg-emerald-50 text-emerald-700 border-emerald-200">Aktif (${sisaHari}h)</span>`;
    }

    function renderItemsTable(items) {
        document.getElementById('items-loading-state').classList.add('hidden');
        document.getElementById('items-error-state').classList.add('hidden');

        document.getElementById('stat-total-item').textContent = items.length;
        document.getElementById('table-count-badge').textContent = `(${items.length} item)`;

        const emptyEl = document.getElementById('items-empty-state');
        const tableWrapper = document.getElementById('items-table-wrapper');
        const tbody = document.getElementById('items-table-body');

        if (!items.length) {
            tableWrapper.classList.add('hidden');
            emptyEl.classList.remove('hidden');
            return;
        }

        emptyEl.classList.add('hidden');
        tableWrapper.classList.remove('hidden');

        tbody.innerHTML = items.map(item => {
            const namaObat = item.obat ? escapeHtml(item.obat.nama_obat) : `Obat #${item.obat_id}`;
            const kategori = item.obat && item.obat.kategori ? escapeHtml(item.obat.kategori.name) : '—';
            const satuan   = item.obat ? escapeHtml(item.obat.satuan) : '—';

            let actionCol = '';
            if (CAN_MANAGE) {
                actionCol = `
                    <td class="px-6 py-4">
                        <div class="flex items-center justify-center gap-2">
                            <button type="button" onclick="openEditModal(${Number(item.id)})"
                                class="px-3 py-1.5 rounded-lg bg-teal-50 hover:bg-teal-100 border border-teal-200 text-teal-700 text-xs font-semibold cursor-pointer">
                                Edit
                            </button>
                            <button type="button" onclick="openDeleteModal(${Number(item.id)})"
                                class="px-3 py-1.5 rounded-lg bg-red-50 hover:bg-red-100 border border-red-200 text-red-700 text-xs font-semibold cursor-pointer">
                                Hapus
                            </button>
                        </div>
                    </td>
                `;
            }

            return `
                <tr class="hover:bg-slate-50/70 transition-colors">
                    <td class="px-6 py-4 text-xs font-mono font-semibold text-slate-600">#${escapeHtml(item.id)}</td>
                    <td class="px-6 py-4 font-semibold text-slate-800">${namaObat}</td>
                    <td class="px-6 py-4 text-slate-600 text-xs">${kategori}</td>
                    <td class="px-6 py-4 text-slate-600 text-xs">${satuan}</td>
                    <td class="px-6 py-4 text-right font-mono font-bold text-slate-900">${Number(item.jumlah).toLocaleString('id-ID')}</td>
                    <td class="px-6 py-4 text-xs font-mono text-slate-700 whitespace-nowrap">${formatDate(item.tgl_kadaluwarsa)}</td>
                    <td class="px-6 py-4 whitespace-nowrap">${renderExpiryBadge(item)}</td>
                    ${actionCol}
                </tr>
            `;
        }).join('');
    }

    async function loadItems() {
        document.getElementById('items-loading-state').classList.remove('hidden');
        document.getElementById('items-error-state').classList.add('hidden');
        document.getElementById('items-empty-state').classList.add('hidden');
        document.getElementById('items-table-wrapper').classList.add('hidden');

        try {
            const result = await apiFetch(ITEMS_API_URL);
            itemsCache = Array.isArray(result?.data?.items) ? result.data.items : [];
            renderItemsTable(itemsCache);
        } catch (error) {
            document.getElementById('items-loading-state').classList.add('hidden');
            document.getElementById('items-error-message').textContent = error.message || 'Gagal memuat daftar item obat surplus.';
            document.getElementById('items-error-state').classList.remove('hidden');
        }
    }

    // ===== MODAL ADD =====
    function openAddModal() {
        if (!CAN_MANAGE) return;
        document.getElementById('form-add-item').reset();
        document.getElementById('add-form-error').classList.add('hidden');
        ['add-obat-id-error', 'add-jumlah-error', 'add-tgl-error'].forEach(id => {
            document.getElementById(id).classList.add('hidden');
        });
        document.getElementById('add-tgl-kadaluwarsa').min = new Date().toISOString().split('T')[0];
        document.getElementById('modal-add-item').classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    function closeAddModal() {
        const m = document.getElementById('modal-add-item');
        if (m) m.classList.add('hidden');
        document.body.style.overflow = '';
    }

    async function submitAddItem(event) {
        event.preventDefault();
        const btn = document.getElementById('btn-submit-add');
        btn.disabled = true;

        const obatId = document.getElementById('add-obat-id').value;
        const jumlah = document.getElementById('add-jumlah').value;
        const tgl    = document.getElementById('add-tgl-kadaluwarsa').value;

        document.getElementById('add-form-error').classList.add('hidden');

        try {
            const result = await apiFetch(ITEMS_API_URL, {
                method: 'POST',
                body: JSON.stringify({ obat_id: obatId, jumlah: jumlah, tgl_kadaluwarsa: tgl }),
            });
            closeAddModal();
            showBannerAlert('success', result?.message || 'Item obat surplus berhasil ditambahkan.');
            await loadItems();
        } catch (error) {
            const errEl = document.getElementById('add-form-error');
            if (error.payload?.errors) {
                const msgs = Object.values(error.payload.errors).flat();
                errEl.textContent = msgs.join(' ');
            } else {
                errEl.textContent = error.message || 'Gagal menambahkan item obat.';
            }
            errEl.classList.remove('hidden');
        } finally {
            btn.disabled = false;
        }
    }

    // ===== MODAL EDIT =====
    function openEditModal(id) {
        if (!CAN_MANAGE) return;
        const found = itemsCache.find(i => Number(i.id) === Number(id));
        if (!found) return;

        document.getElementById('edit-item-id').value = id;
        document.getElementById('edit-modal-subtitle').textContent = `Memperbarui item #${id} pada penawaran #${PENAWARAN_ID}.`;
        document.getElementById('edit-nama-obat').textContent = found.obat ? found.obat.nama_obat : `Obat #${found.obat_id}`;
        document.getElementById('edit-jumlah').value = found.jumlah;
        document.getElementById('edit-tgl-kadaluwarsa').value = found.tgl_kadaluwarsa ? found.tgl_kadaluwarsa.substring(0, 10) : '';
        document.getElementById('edit-tgl-kadaluwarsa').min = new Date().toISOString().split('T')[0];
        document.getElementById('edit-form-error').classList.add('hidden');
        ['edit-jumlah-error', 'edit-tgl-error'].forEach(id => {
            document.getElementById(id).classList.add('hidden');
        });
        document.getElementById('modal-edit-item').classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    function closeEditModal() {
        const m = document.getElementById('modal-edit-item');
        if (m) m.classList.add('hidden');
        document.body.style.overflow = '';
    }

    async function submitEditItem(event) {
        event.preventDefault();
        const id  = document.getElementById('edit-item-id').value;
        const btn = document.getElementById('btn-submit-edit');
        btn.disabled = true;

        document.getElementById('edit-form-error').classList.add('hidden');

        try {
            const result = await apiFetch(`${ITEM_BASE_URL}/${encodeURIComponent(id)}`, {
                method: 'PUT',
                body: JSON.stringify({
                    jumlah: document.getElementById('edit-jumlah').value,
                    tgl_kadaluwarsa: document.getElementById('edit-tgl-kadaluwarsa').value,
                }),
            });
            closeEditModal();
            showBannerAlert('success', result?.message || 'Detail item obat surplus berhasil diperbarui.');
            await loadItems();
        } catch (error) {
            const errEl = document.getElementById('edit-form-error');
            if (error.payload?.errors) {
                const msgs = Object.values(error.payload.errors).flat();
                errEl.textContent = msgs.join(' ');
            } else {
                errEl.textContent = error.message || 'Gagal memperbarui item obat.';
            }
            errEl.classList.remove('hidden');
        } finally {
            btn.disabled = false;
        }
    }

    // ===== MODAL DELETE =====
    function openDeleteModal(id) {
        if (!CAN_MANAGE) return;
        const found = itemsCache.find(i => Number(i.id) === Number(id));
        document.getElementById('delete-item-id').value = id;
        document.getElementById('delete-item-label').textContent = found?.obat?.nama_obat ?? `#${id}`;
        document.getElementById('delete-form-error').classList.add('hidden');
        document.getElementById('modal-delete-item').classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    function closeDeleteModal() {
        const m = document.getElementById('modal-delete-item');
        if (m) m.classList.add('hidden');
        document.body.style.overflow = '';
    }

    async function submitDeleteItem() {
        const id  = document.getElementById('delete-item-id').value;
        const btn = document.getElementById('btn-submit-delete');
        btn.disabled = true;

        try {
            const result = await apiFetch(`${ITEM_BASE_URL}/${encodeURIComponent(id)}`, { method: 'DELETE' });
            closeDeleteModal();
            showBannerAlert('success', result?.message || 'Item obat surplus berhasil dihapus.');
            await loadItems();
        } catch (error) {
            const errEl = document.getElementById('delete-form-error');
            errEl.textContent = error.message || 'Gagal menghapus item obat.';
            errEl.classList.remove('hidden');
        } finally {
            btn.disabled = false;
        }
    }

    document.addEventListener('DOMContentLoaded', loadItems);
</script>
@endpush
@endsection
