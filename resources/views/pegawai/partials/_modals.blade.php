@php
    $roleLabels = [
        'faskes'   => 'Fasilitas Kesehatan',
        'penyedia' => 'Penyedia Obat',
        'dinkes'   => 'Dinas Kesehatan',
        'admin'    => 'Administrator Sistem',
    ];
    $formMode = old('_form_mode');
@endphp

{{-- ===== MODAL TAMBAH PEGAWAI ===== --}}
<div
    id="modal-tambah"
    role="dialog"
    aria-modal="true"
    aria-labelledby="modal-tambah-title"
    class="fixed inset-0 z-50 flex items-center justify-center p-4 hidden"
>
    <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" onclick="closeModalTambah()"></div>

    <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-xl border border-slate-200 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between px-6 pt-6 pb-4 border-b border-slate-100 sticky top-0 bg-white z-10">
            <div>
                <h2 id="modal-tambah-title" class="text-base font-bold text-slate-900">Tambah Pegawai / PIC Faskes</h2>
                <p class="text-xs text-slate-500 mt-0.5">Buat akun login beserta profil penanggung jawab fasilitas kesehatan.</p>
            </div>
            <button type="button" onclick="closeModalTambah()" class="p-1.5 rounded-lg hover:bg-slate-100 text-slate-500 hover:text-slate-800 transition cursor-pointer" aria-label="Tutup modal">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form id="form-tambah-pegawai" action="{{ route('pegawai.store') }}" method="POST" class="px-6 py-5 space-y-4">
            @csrf
            <input type="hidden" name="_form_mode" value="create">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="tambah-nama_lengkap" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Nama Lengkap <span class="text-red-500">*</span>
                    </label>
                    <input
                        type="text"
                        id="tambah-nama_lengkap"
                        name="nama_lengkap"
                        value="{{ $formMode === 'create' ? old('nama_lengkap') : '' }}"
                        placeholder="Contoh: dr. Ahmad Fauzi, M.Kes."
                        maxlength="255"
                        required
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500 focus:bg-white transition"
                    >
                    @if ($formMode === 'create')
                        @error('nama_lengkap')
                            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    @endif
                </div>

                <div>
                    <label for="tambah-email" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Email Login <span class="text-red-500">*</span>
                    </label>
                    <input
                        type="email"
                        id="tambah-email"
                        name="email"
                        value="{{ $formMode === 'create' ? old('email') : '' }}"
                        placeholder="nama@faskes.go.id"
                        maxlength="255"
                        required
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500 focus:bg-white transition"
                    >
                    @if ($formMode === 'create')
                        @error('email')
                            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="tambah-nip" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        NIP <span class="text-slate-400 font-normal">(opsional)</span>
                    </label>
                    <input
                        type="text"
                        id="tambah-nip"
                        name="nip"
                        value="{{ $formMode === 'create' ? old('nip') : '' }}"
                        placeholder="199105142019032004"
                        maxlength="50"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500 focus:bg-white transition"
                    >
                    @if ($formMode === 'create')
                        @error('nip')
                            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    @endif
                </div>

                <div>
                    <label for="tambah-telepon" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Telepon <span class="text-slate-400 font-normal">(opsional)</span>
                    </label>
                    <input
                        type="text"
                        id="tambah-telepon"
                        name="telepon"
                        value="{{ $formMode === 'create' ? old('telepon') : '' }}"
                        placeholder="0812xxxxxxxx"
                        maxlength="30"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500 focus:bg-white transition"
                    >
                    @if ($formMode === 'create')
                        @error('telepon')
                            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="tambah-jabatan" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Jabatan <span class="text-red-500">*</span>
                    </label>
                    <input
                        type="text"
                        id="tambah-jabatan"
                        name="jabatan"
                        value="{{ $formMode === 'create' ? old('jabatan') : '' }}"
                        placeholder="Contoh: Petugas Farmasi"
                        maxlength="120"
                        required
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500 focus:bg-white transition"
                    >
                    @if ($formMode === 'create')
                        @error('jabatan')
                            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    @endif
                </div>

                <div>
                    <label for="tambah-role" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Peran Akun <span class="text-red-500">*</span>
                    </label>
                    <select
                        id="tambah-role"
                        name="role"
                        required
                        onchange="syncFaskesRequirement('tambah-role', 'tambah-faskes-req')"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500 focus:bg-white transition"
                    >
                        @foreach ($allowedRoles as $roleValue)
                            <option value="{{ $roleValue }}" @selected(($formMode === 'create' ? old('role', 'faskes') : 'faskes') === $roleValue)>
                                {{ $roleLabels[$roleValue] ?? ucfirst($roleValue) }}
                            </option>
                        @endforeach
                    </select>
                    @if ($formMode === 'create')
                        @error('role')
                            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="tambah-faskes_id" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Fasilitas Kesehatan <span id="tambah-faskes-req" class="text-red-500">*</span>
                    </label>
                    <select
                        id="tambah-faskes_id"
                        name="faskes_id"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500 focus:bg-white transition"
                    >
                        <option value="">-- Pilih Faskes --</option>
                        @foreach ($faskesList as $f)
                            <option value="{{ $f->id }}" @selected($formMode === 'create' && (string) old('faskes_id') === (string) $f->id)>
                                {{ $f->nama_faskes }} ({{ $f->jenis }})
                            </option>
                        @endforeach
                    </select>
                    @if ($formMode === 'create')
                        @error('faskes_id')
                            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    @endif
                </div>

                <div>
                    <label for="tambah-status_aktif" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Status Akun
                    </label>
                    <select
                        id="tambah-status_aktif"
                        name="status_aktif"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500 focus:bg-white transition"
                    >
                        <option value="1" @selected($formMode !== 'create' || old('status_aktif', '1') == '1')>Aktif</option>
                        <option value="0" @selected($formMode === 'create' && old('status_aktif') === '0')>Nonaktif</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="tambah-password" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Kata Sandi <span class="text-red-500">*</span>
                    </label>
                    <input
                        type="password"
                        id="tambah-password"
                        name="password"
                        minlength="8"
                        required
                        placeholder="Minimal 8 karakter"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500 focus:bg-white transition"
                    >
                    @if ($formMode === 'create')
                        @error('password')
                            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    @endif
                </div>

                <div>
                    <label for="tambah-password_confirmation" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Konfirmasi Kata Sandi <span class="text-red-500">*</span>
                    </label>
                    <input
                        type="password"
                        id="tambah-password_confirmation"
                        name="password_confirmation"
                        minlength="8"
                        required
                        placeholder="Ulangi kata sandi"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500 focus:bg-white transition"
                    >
                </div>
            </div>

            <div>
                <label for="tambah-catatan" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Catatan <span class="text-slate-400 font-normal">(opsional)</span>
                </label>
                <textarea
                    id="tambah-catatan"
                    name="catatan"
                    rows="2"
                    maxlength="1000"
                    placeholder="Keterangan tugas atau penempatan..."
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500 focus:bg-white transition resize-none"
                >{{ $formMode === 'create' ? old('catatan') : '' }}</textarea>
            </div>

            <div class="flex items-center justify-end gap-3 pt-2 border-t border-slate-100">
                <button
                    type="button"
                    onclick="closeModalTambah()"
                    class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 text-sm font-medium hover:bg-slate-50 transition cursor-pointer"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    class="inline-flex items-center gap-2 px-5 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold shadow-sm transition cursor-pointer"
                >
                    Simpan Pegawai
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ===== MODAL EDIT PEGAWAI ===== --}}
<div
    id="modal-edit"
    role="dialog"
    aria-modal="true"
    aria-labelledby="modal-edit-title"
    class="fixed inset-0 z-50 flex items-center justify-center p-4 hidden"
>
    <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" onclick="closeModalEdit()"></div>

    <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-xl border border-slate-200 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between px-6 pt-6 pb-4 border-b border-slate-100 sticky top-0 bg-white z-10">
            <div>
                <h2 id="modal-edit-title" class="text-base font-bold text-slate-900">Edit Data Pegawai / PIC</h2>
                <p class="text-xs text-slate-500 mt-0.5">Perbarui profil PIC dan pengaturan akun login terkait.</p>
            </div>
            <button type="button" onclick="closeModalEdit()" class="p-1.5 rounded-lg hover:bg-slate-100 text-slate-500 hover:text-slate-800 transition cursor-pointer" aria-label="Tutup modal">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form id="form-edit-pegawai" method="POST" class="px-6 py-5 space-y-4">
            @csrf
            @method('PUT')
            <input type="hidden" name="_form_mode" value="edit">
            <input type="hidden" id="edit-record_id" name="_edit_id" value="{{ $formMode === 'edit' ? old('_edit_id') : '' }}">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="edit-nama_lengkap" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Nama Lengkap <span class="text-red-500">*</span>
                    </label>
                    <input
                        type="text"
                        id="edit-nama_lengkap"
                        name="nama_lengkap"
                        value="{{ $formMode === 'edit' ? old('nama_lengkap') : '' }}"
                        maxlength="255"
                        required
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500 focus:bg-white transition"
                    >
                    @if ($formMode === 'edit')
                        @error('nama_lengkap')
                            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    @endif
                </div>

                <div>
                    <label for="edit-email" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Email Login <span class="text-red-500">*</span>
                    </label>
                    <input
                        type="email"
                        id="edit-email"
                        name="email"
                        value="{{ $formMode === 'edit' ? old('email') : '' }}"
                        maxlength="255"
                        required
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500 focus:bg-white transition"
                    >
                    @if ($formMode === 'edit')
                        @error('email')
                            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="edit-nip" class="block text-xs font-semibold text-slate-700 mb-1.5">NIP</label>
                    <input
                        type="text"
                        id="edit-nip"
                        name="nip"
                        value="{{ $formMode === 'edit' ? old('nip') : '' }}"
                        maxlength="50"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500 focus:bg-white transition"
                    >
                    @if ($formMode === 'edit')
                        @error('nip')
                            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    @endif
                </div>

                <div>
                    <label for="edit-telepon" class="block text-xs font-semibold text-slate-700 mb-1.5">Telepon</label>
                    <input
                        type="text"
                        id="edit-telepon"
                        name="telepon"
                        value="{{ $formMode === 'edit' ? old('telepon') : '' }}"
                        maxlength="30"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500 focus:bg-white transition"
                    >
                    @if ($formMode === 'edit')
                        @error('telepon')
                            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="edit-jabatan" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Jabatan <span class="text-red-500">*</span>
                    </label>
                    <input
                        type="text"
                        id="edit-jabatan"
                        name="jabatan"
                        value="{{ $formMode === 'edit' ? old('jabatan') : '' }}"
                        maxlength="120"
                        required
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500 focus:bg-white transition"
                    >
                    @if ($formMode === 'edit')
                        @error('jabatan')
                            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    @endif
                </div>

                <div>
                    <label for="edit-role" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Peran Akun <span class="text-red-500">*</span>
                    </label>
                    <select
                        id="edit-role"
                        name="role"
                        required
                        onchange="syncFaskesRequirement('edit-role', 'edit-faskes-req')"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500 focus:bg-white transition"
                    >
                        @foreach ($allowedRoles as $roleValue)
                            <option value="{{ $roleValue }}" @selected($formMode === 'edit' && old('role') === $roleValue)>
                                {{ $roleLabels[$roleValue] ?? ucfirst($roleValue) }}
                            </option>
                        @endforeach
                    </select>
                    @if ($formMode === 'edit')
                        @error('role')
                            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="edit-faskes_id" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Fasilitas Kesehatan <span id="edit-faskes-req" class="text-red-500">*</span>
                    </label>
                    <select
                        id="edit-faskes_id"
                        name="faskes_id"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500 focus:bg-white transition"
                    >
                        <option value="">-- Pilih Faskes --</option>
                        @foreach ($faskesList as $f)
                            <option value="{{ $f->id }}" @selected($formMode === 'edit' && (string) old('faskes_id') === (string) $f->id)>
                                {{ $f->nama_faskes }} ({{ $f->jenis }})
                            </option>
                        @endforeach
                    </select>
                    @if ($formMode === 'edit')
                        @error('faskes_id')
                            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    @endif
                </div>

                <div>
                    <label for="edit-status_aktif" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Status Akun
                    </label>
                    <select
                        id="edit-status_aktif"
                        name="status_aktif"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500 focus:bg-white transition"
                    >
                        <option value="1" @selected($formMode === 'edit' && old('status_aktif') == '1')>Aktif</option>
                        <option value="0" @selected($formMode === 'edit' && old('status_aktif') === '0')>Nonaktif</option>
                    </select>
                </div>
            </div>

            <div>
                <label for="edit-password" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Kata Sandi Baru <span class="text-slate-400 font-normal">(kosongkan jika tidak diubah)</span>
                </label>
                <input
                    type="password"
                    id="edit-password"
                    name="password"
                    minlength="8"
                    placeholder="Minimal 8 karakter"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500 focus:bg-white transition"
                >
                @if ($formMode === 'edit')
                    @error('password')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                @endif
            </div>

            <div>
                <label for="edit-catatan" class="block text-xs font-semibold text-slate-700 mb-1.5">Catatan</label>
                <textarea
                    id="edit-catatan"
                    name="catatan"
                    rows="2"
                    maxlength="1000"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500 focus:bg-white transition resize-none"
                >{{ $formMode === 'edit' ? old('catatan') : '' }}</textarea>
            </div>

            <div class="flex items-center justify-end gap-3 pt-2 border-t border-slate-100">
                <button
                    type="button"
                    onclick="closeModalEdit()"
                    class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 text-sm font-medium hover:bg-slate-50 transition cursor-pointer"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    class="inline-flex items-center gap-2 px-5 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold shadow-sm transition cursor-pointer"
                >
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ===== MODAL RESET PASSWORD ===== --}}
<div
    id="modal-reset-password"
    role="dialog"
    aria-modal="true"
    aria-labelledby="modal-reset-title"
    class="fixed inset-0 z-50 flex items-center justify-center p-4 hidden"
>
    <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" onclick="closeModalResetPassword()"></div>

    <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-md border border-slate-200">
        <div class="flex items-center justify-between px-6 pt-6 pb-4 border-b border-slate-100">
            <div>
                <h2 id="modal-reset-title" class="text-base font-bold text-slate-900">Reset Kata Sandi</h2>
                <p id="reset-target-label" class="text-xs text-slate-500 mt-0.5">Tetapkan kata sandi baru untuk akun PIC.</p>
            </div>
            <button type="button" onclick="closeModalResetPassword()" class="p-1.5 rounded-lg hover:bg-slate-100 text-slate-500 hover:text-slate-800 transition cursor-pointer" aria-label="Tutup modal">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form id="form-reset-password" method="POST" class="px-6 py-5 space-y-4">
            @csrf
            @method('PATCH')
            <input type="hidden" name="_form_mode" value="reset_password">
            <input type="hidden" id="reset-record_id" name="_reset_id" value="{{ $formMode === 'reset_password' ? old('_reset_id') : '' }}">
            <input type="hidden" id="reset-record_nama" name="_reset_nama" value="{{ $formMode === 'reset_password' ? old('_reset_nama') : '' }}">

            <div>
                <label for="reset-password" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Kata Sandi Baru <span class="text-red-500">*</span>
                </label>
                <input
                    type="password"
                    id="reset-password"
                    name="password"
                    minlength="8"
                    required
                    placeholder="Minimal 8 karakter"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500 focus:bg-white transition"
                >
                @if ($formMode === 'reset_password')
                    @error('password')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                @endif
            </div>

            <div>
                <label for="reset-password_confirmation" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Konfirmasi Kata Sandi Baru <span class="text-red-500">*</span>
                </label>
                <input
                    type="password"
                    id="reset-password_confirmation"
                    name="password_confirmation"
                    minlength="8"
                    required
                    placeholder="Ulangi kata sandi baru"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500 focus:bg-white transition"
                >
            </div>

            <div class="flex items-center justify-end gap-3 pt-2 border-t border-slate-100">
                <button
                    type="button"
                    onclick="closeModalResetPassword()"
                    class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 text-sm font-medium hover:bg-slate-50 transition cursor-pointer"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    class="px-5 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold shadow-sm transition cursor-pointer"
                >
                    Simpan Kata Sandi
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ===== MODAL KONFIRMASI HAPUS ===== --}}
<div
    id="modal-hapus"
    role="dialog"
    aria-modal="true"
    aria-labelledby="modal-hapus-title"
    class="fixed inset-0 z-50 flex items-center justify-center p-4 hidden"
>
    <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" onclick="closeModalHapus()"></div>

    <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-sm border border-slate-200">
        <div class="p-6 text-center">
            <div class="w-14 h-14 rounded-full bg-red-50 flex items-center justify-center mx-auto mb-4">
                <svg class="w-7 h-7 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                </svg>
            </div>
            <h2 id="modal-hapus-title" class="text-base font-bold text-slate-900">Konfirmasi Penghapusan</h2>
            <p class="text-sm text-slate-500 mt-2 leading-relaxed">
                Apakah Anda yakin ingin menghapus data pegawai / PIC
                <strong id="hapus-nama-pegawai" class="text-slate-800"></strong>?
                Akun terkait juga akan dinonaktifkan.
            </p>
        </div>

        <form id="form-hapus-pegawai" method="POST" class="px-6 pb-6">
            @csrf
            @method('DELETE')
            <div class="flex gap-3">
                <button
                    type="button"
                    onclick="closeModalHapus()"
                    class="flex-1 px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 text-sm font-semibold hover:bg-slate-50 transition cursor-pointer"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    class="flex-1 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white text-sm font-semibold shadow-sm transition cursor-pointer"
                >
                    Ya, Hapus
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    const pegawaiBaseUrl = @json(route('pegawai.index'));

    function syncFaskesRequirement(roleSelectId, indicatorId) {
        const roleEl = document.getElementById(roleSelectId);
        const indicatorEl = document.getElementById(indicatorId);
        if (!roleEl || !indicatorEl) return;

        const requiresFaskes = roleEl.value === 'faskes' || roleEl.value === 'penyedia';
        indicatorEl.textContent = requiresFaskes ? '*' : '(opsional)';
        indicatorEl.className = requiresFaskes ? 'text-red-500' : 'text-slate-400 font-normal';
    }

    function openModalTambah() {
        syncFaskesRequirement('tambah-role', 'tambah-faskes-req');
        document.getElementById('modal-tambah').classList.remove('hidden');
        document.body.style.overflow = 'hidden';
        setTimeout(() => document.getElementById('tambah-nama_lengkap').focus(), 50);
    }

    function closeModalTambah() {
        document.getElementById('modal-tambah').classList.add('hidden');
        document.body.style.overflow = '';
    }

    function openModalEdit(el) {
        const id = el.dataset.id;
        document.getElementById('edit-record_id').value = id;
        document.getElementById('edit-nama_lengkap').value = el.dataset.nama || '';
        document.getElementById('edit-email').value = el.dataset.email || '';
        document.getElementById('edit-nip').value = el.dataset.nip || '';
        document.getElementById('edit-jabatan').value = el.dataset.jabatan || '';
        document.getElementById('edit-telepon').value = el.dataset.telepon || '';
        document.getElementById('edit-catatan').value = el.dataset.catatan || '';
        document.getElementById('edit-password').value = '';

        const roleSelect = document.getElementById('edit-role');
        for (const opt of roleSelect.options) {
            opt.selected = (opt.value === (el.dataset.role || 'faskes'));
        }

        const faskesSelect = document.getElementById('edit-faskes_id');
        for (const opt of faskesSelect.options) {
            opt.selected = (opt.value === (el.dataset.faskes || ''));
        }

        const statusSelect = document.getElementById('edit-status_aktif');
        for (const opt of statusSelect.options) {
            opt.selected = (opt.value === (el.dataset.status || '1'));
        }

        syncFaskesRequirement('edit-role', 'edit-faskes-req');
        document.getElementById('form-edit-pegawai').action = pegawaiBaseUrl + '/' + encodeURIComponent(id);
        document.getElementById('modal-edit').classList.remove('hidden');
        document.body.style.overflow = 'hidden';
        setTimeout(() => document.getElementById('edit-nama_lengkap').focus(), 50);
    }

    function closeModalEdit() {
        document.getElementById('modal-edit').classList.add('hidden');
        document.body.style.overflow = '';
    }

    function openModalResetPassword(el) {
        const id = el.dataset.id;
        const nama = el.dataset.nama || '';
        const email = el.dataset.email || '';

        document.getElementById('reset-record_id').value = id;
        document.getElementById('reset-record_nama').value = nama;
        document.getElementById('reset-target-label').textContent = 'PIC: ' + nama + (email ? ' (' + email + ')' : '');
        document.getElementById('reset-password').value = '';
        document.getElementById('reset-password_confirmation').value = '';
        document.getElementById('form-reset-password').action = pegawaiBaseUrl + '/' + encodeURIComponent(id) + '/reset-password';
        document.getElementById('modal-reset-password').classList.remove('hidden');
        document.body.style.overflow = 'hidden';
        setTimeout(() => document.getElementById('reset-password').focus(), 50);
    }

    function closeModalResetPassword() {
        document.getElementById('modal-reset-password').classList.add('hidden');
        document.body.style.overflow = '';
    }

    function confirmHapus(el) {
        const id = el.dataset.id;
        const nama = el.dataset.nama || '';
        document.getElementById('hapus-nama-pegawai').textContent = '"' + nama + '"';
        document.getElementById('form-hapus-pegawai').action = pegawaiBaseUrl + '/' + encodeURIComponent(id);
        document.getElementById('modal-hapus').classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    function closeModalHapus() {
        document.getElementById('modal-hapus').classList.add('hidden');
        document.body.style.overflow = '';
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeModalTambah();
            closeModalEdit();
            closeModalResetPassword();
            closeModalHapus();
        }
    });

    @if ($errors->any())
    document.addEventListener('DOMContentLoaded', function () {
        const mode = @json($formMode);
        if (mode === 'edit') {
            const editId = @json(old('_edit_id'));
            if (editId) {
                document.getElementById('form-edit-pegawai').action = pegawaiBaseUrl + '/' + encodeURIComponent(editId);
                syncFaskesRequirement('edit-role', 'edit-faskes-req');
                document.getElementById('modal-edit').classList.remove('hidden');
                document.body.style.overflow = 'hidden';
            }
        } else if (mode === 'reset_password') {
            const resetId = @json(old('_reset_id'));
            const resetNama = @json(old('_reset_nama'));
            if (resetId) {
                document.getElementById('reset-target-label').textContent = 'PIC: ' + (resetNama || '');
                document.getElementById('form-reset-password').action = pegawaiBaseUrl + '/' + encodeURIComponent(resetId) + '/reset-password';
                document.getElementById('modal-reset-password').classList.remove('hidden');
                document.body.style.overflow = 'hidden';
            }
        } else {
            openModalTambah();
        }
    });
    @endif
</script>
@endpush
