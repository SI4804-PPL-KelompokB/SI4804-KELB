@if ($pegawai->isEmpty() && ! $hasFilter)
    <div class="flex flex-col items-center justify-center py-20 px-6 text-center">
        <div class="w-16 h-16 rounded-2xl bg-slate-100 flex items-center justify-center mb-4">
            <svg class="w-8 h-8 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
            </svg>
        </div>
        <h3 class="text-sm font-bold text-slate-700">Belum ada data pegawai / PIC faskes</h3>
        <p class="text-xs text-slate-400 mt-1 max-w-xs">
            {{ $canManage
                ? 'Mulai tambahkan data pegawai / penanggung jawab fasilitas kesehatan pertama.'
                : 'Belum ada PIC faskes yang terdaftar untuk fasilitas kesehatan Anda.' }}
        </p>
        @if ($canManage)
            <button
                type="button"
                onclick="openModalTambah()"
                class="mt-4 inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold transition cursor-pointer"
            >
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                </svg>
                Tambah Pegawai Pertama
            </button>
        @endif
    </div>
@else
    <div class="overflow-x-auto">
        <table class="w-full text-sm" id="tabel-pegawai">
            <thead>
                <tr class="bg-slate-50/70 border-b border-slate-100">
                    <th class="text-left px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider text-slate-400 w-12">No</th>
                    <th class="text-left px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">Pegawai / PIC</th>
                    <th class="text-left px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">Jabatan &amp; Kontak</th>
                    <th class="text-left px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">Fasilitas Kesehatan</th>
                    <th class="text-left px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">Peran</th>
                    <th class="text-left px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">Status</th>
                    <th class="text-center px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($pegawai as $index => $item)
                    @php
                        $roleSlug = strtolower((string) ($item->user?->role ?? 'faskes'));
                        $roleBadge = match ($roleSlug) {
                            'admin'    => 'bg-slate-100 text-slate-700 border-slate-300',
                            'dinkes'   => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                            'penyedia' => 'bg-amber-50 text-amber-700 border-amber-200',
                            default    => 'bg-teal-50 text-teal-700 border-teal-200',
                        };
                        $isSelf = (int) $item->user_id === (int) $user->id;
                        $canEditThis = $user->can('update', $item);
                    @endphp
                    <tr class="hover:bg-slate-50/50 transition-colors" id="row-pegawai-{{ $item->id }}">
                        <td class="px-6 py-4 text-xs text-slate-400 font-mono">
                            {{ $pegawai->firstItem() + $index }}
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-xl bg-teal-50 text-teal-700 border border-teal-100 flex items-center justify-center shrink-0 font-bold text-xs">
                                    {{ strtoupper(substr($item->nama_lengkap, 0, 2)) }}
                                </div>
                                <div class="min-w-0">
                                    <span class="font-semibold text-slate-800 block truncate">{{ $item->nama_lengkap }}</span>
                                    <span class="text-xs text-slate-500 font-mono block truncate">{{ $item->user?->email ?? '—' }}</span>
                                    @if ($item->nip)
                                        <span class="text-[11px] text-slate-400 font-mono block">NIP: {{ $item->nip }}</span>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <span class="text-sm font-medium text-slate-700 block">{{ $item->jabatan }}</span>
                            <span class="text-xs text-slate-500 font-mono">{{ $item->telepon ?? '—' }}</span>
                        </td>
                        <td class="px-6 py-4">
                            @if ($item->faskes)
                                <span class="text-sm font-medium text-slate-700 block">{{ $item->faskes->nama_faskes }}</span>
                                <span class="text-[11px] text-slate-400">{{ $item->faskes->jenis }}</span>
                            @else
                                <span class="text-xs text-slate-400 italic">Otoritas Terpusat</span>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $roleBadge }}">
                                {{ $item->user?->role_label ?? ucfirst($roleSlug) }}
                            </span>
                        </td>
                        <td class="px-6 py-4">
                            @if ($item->status_aktif)
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    Aktif
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                    <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                    Nonaktif
                                </span>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex flex-wrap items-center justify-center gap-1.5">
                                <a
                                    href="{{ route('pegawai.show', $item) }}"
                                    class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-slate-50 hover:bg-slate-100 border border-slate-200 text-slate-700 text-xs font-semibold transition"
                                    title="Lihat detail pegawai"
                                >
                                    Detail
                                </a>

                                @if ($canEditThis)
                                    <button
                                        type="button"
                                        data-id="{{ $item->id }}"
                                        data-nama="{{ $item->nama_lengkap }}"
                                        data-email="{{ $item->user?->email ?? '' }}"
                                        data-nip="{{ $item->nip ?? '' }}"
                                        data-jabatan="{{ $item->jabatan }}"
                                        data-telepon="{{ $item->telepon ?? '' }}"
                                        data-role="{{ $item->user?->role ?? 'faskes' }}"
                                        data-faskes="{{ $item->faskes_id ?? '' }}"
                                        data-status="{{ $item->status_aktif ? '1' : '0' }}"
                                        data-catatan="{{ $item->catatan ?? '' }}"
                                        onclick="openModalEdit(this)"
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-teal-50 hover:bg-teal-100 border border-teal-200 text-teal-700 text-xs font-semibold transition cursor-pointer"
                                        title="Edit pegawai"
                                    >
                                        Edit
                                    </button>

                                    @if (! $isSelf)
                                        <form action="{{ route('pegawai.toggle-status', $item) }}" method="POST" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button
                                                type="submit"
                                                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg {{ $item->status_aktif ? 'bg-amber-50 hover:bg-amber-100 border-amber-200 text-amber-700' : 'bg-emerald-50 hover:bg-emerald-100 border-emerald-200 text-emerald-700' }} border text-xs font-semibold transition cursor-pointer"
                                                title="{{ $item->status_aktif ? 'Nonaktifkan akun PIC' : 'Aktifkan akun PIC' }}"
                                            >
                                                {{ $item->status_aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                    @endif

                                    <button
                                        type="button"
                                        data-id="{{ $item->id }}"
                                        data-nama="{{ $item->nama_lengkap }}"
                                        data-email="{{ $item->user?->email ?? '' }}"
                                        onclick="openModalResetPassword(this)"
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-slate-50 hover:bg-slate-100 border border-slate-200 text-slate-700 text-xs font-semibold transition cursor-pointer"
                                        title="Reset kata sandi"
                                    >
                                        Reset Sandi
                                    </button>

                                    @if (! $isSelf)
                                        <button
                                            type="button"
                                            data-id="{{ $item->id }}"
                                            data-nama="{{ $item->nama_lengkap }}"
                                            onclick="confirmHapus(this)"
                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-red-50 hover:bg-red-100 border border-red-200 text-red-700 text-xs font-semibold transition cursor-pointer"
                                            title="Hapus pegawai"
                                        >
                                            Hapus
                                        </button>
                                    @endif
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        @if ($pegawai->isEmpty())
            <p class="text-center text-sm text-slate-400 py-12">Tidak ada data pegawai / PIC yang cocok dengan filter.</p>
        @endif
    </div>

    @if ($pegawai->hasPages())
        <div class="px-6 py-4 border-t border-slate-100">
            {{ $pegawai->links() }}
        </div>
    @endif
@endif
