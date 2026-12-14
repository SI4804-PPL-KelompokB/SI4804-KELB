<form method="GET" action="{{ route('pegawai.index') }}" id="form-filter-pegawai"
      class="px-6 py-4 border-b border-slate-100 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-center">
    <div class="{{ $user->hasRole('faskes') ? 'lg:col-span-5' : 'lg:col-span-4' }} relative">
        <input
            type="search"
            name="q"
            value="{{ $filters['q'] }}"
            placeholder="Cari nama, NIP, email, jabatan..."
            class="w-full pl-9 pr-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500 focus:bg-white transition"
        >
        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
        </div>
    </div>

    @if (! $user->hasRole('faskes'))
    <div class="lg:col-span-3">
        <select
            name="faskes_id"
            onchange="this.form.submit()"
            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500 focus:bg-white transition"
        >
            <option value="">Semua Faskes</option>
            @foreach ($faskesList as $f)
                <option value="{{ $f->id }}" @selected($filters['faskes_id'] === (string) $f->id)>
                    {{ $f->nama_faskes }}
                </option>
            @endforeach
        </select>
    </div>
    @endif

    <div class="lg:col-span-2">
        <select
            name="role"
            onchange="this.form.submit()"
            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500 focus:bg-white transition"
        >
            <option value="">Semua Peran</option>
            @foreach ([
                'faskes' => 'Fasilitas Kesehatan',
                'penyedia' => 'Penyedia Obat',
                'dinkes' => 'Dinas Kesehatan',
                'admin' => 'Administrator Sistem',
            ] as $roleKey => $roleLabel)
                <option value="{{ $roleKey }}" @selected($filters['role'] === $roleKey)>
                    {{ $roleLabel }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="lg:col-span-2">
        <select
            name="status"
            onchange="this.form.submit()"
            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500 focus:bg-white transition"
        >
            <option value="">Semua Status</option>
            <option value="aktif" @selected($filters['status'] === 'aktif')>Aktif</option>
            <option value="nonaktif" @selected($filters['status'] === 'nonaktif')>Nonaktif</option>
        </select>
    </div>

    <div class="{{ $user->hasRole('faskes') ? 'lg:col-span-3' : 'lg:col-span-1' }} flex flex-wrap lg:flex-nowrap items-center justify-end gap-2">
        <a
            href="{{ route('pegawai.export', request()->query()) }}"
            id="btn-export-csv"
            class="inline-flex items-center justify-center gap-1.5 px-3 py-2.5 rounded-xl border border-teal-200 bg-teal-50 hover:bg-teal-100 text-teal-700 text-xs font-semibold transition whitespace-nowrap"
            title="Ekspor data terfilter ke CSV"
        >
            <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
            </svg>
            <span>CSV</span>
        </a>
        @if ($hasFilter)
            <a
                href="{{ route('pegawai.index') }}"
                class="inline-flex items-center justify-center px-3 py-2.5 rounded-xl border border-slate-200 text-slate-500 text-xs font-semibold hover:bg-slate-50 transition whitespace-nowrap"
                title="Reset filter"
            >
                Reset
            </a>
        @endif
    </div>
</form>
