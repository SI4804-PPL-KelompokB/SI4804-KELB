
@extends('layouts.auth')

@section('title', 'Pendaftaran Akun - MedStock.id')

@section('content')
<div class="min-h-screen flex flex-col lg:flex-row">

    <!-- PANEL KIRI: IDENTITAS MEDSTOCK -->
    <div class="lg:w-1/2 min-h-screen bg-gradient-to-br from-[#0c2635] via-[#0d2e3f] to-[#071b26] text-white p-8 lg:p-14 flex flex-col justify-between relative overflow-hidden">

        <div class="absolute -top-24 -left-24 w-96 h-96 bg-emerald-500/10 rounded-full blur-3xl"></div>
        <div class="absolute -bottom-24 -right-24 w-96 h-96 bg-teal-500/10 rounded-full blur-3xl"></div>
        <div class="absolute inset-0 bg-[radial-gradient(#1f4b63_1px,transparent_1px)] [background-size:24px_24px] opacity-20"></div>

        <!-- LOGO -->
        <div class="relative z-10">
            <a href="{{ route('guest.home') }}" class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-xl bg-gradient-to-tr from-emerald-500 to-teal-400 flex items-center justify-center shadow-lg shadow-emerald-500/25">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                    </svg>
                </div>

                <div>
                    <span class="text-2xl font-bold tracking-tight">
                        MedStock<span class="text-teal-400">.id</span>
                    </span>
                    <span class="text-[10px] text-teal-300/80 block uppercase tracking-wider font-semibold">
                        Distribusi Obat Darurat
                    </span>
                </div>
            </a>

            <div class="mt-12 inline-flex items-center gap-2 px-3 py-1 rounded-full bg-teal-500/10 border border-teal-500/25 text-teal-300 text-xs font-semibold tracking-wider uppercase">
                <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                Bergabung dengan MedStock
            </div>

            <h1 class="mt-5 text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight leading-tight">
                Mulai terhubung.<br>
                <span class="text-transparent bg-clip-text bg-gradient-to-r from-teal-200 via-emerald-200 to-white">
                    Bangun distribusi lebih baik.
                </span>
            </h1>

            <p class="mt-5 text-slate-300 text-sm sm:text-base leading-relaxed max-w-lg">
                Daftarkan institusi Anda untuk bergabung dalam jaringan koordinasi kebutuhan dan distribusi obat MedStock.id.
            </p>
        </div>

        <!-- INFORMASI ALUR PENDAFTARAN -->
        <div class="relative z-10 my-10">
            <div class="w-full max-w-md mx-auto bg-[#13374b]/60 border border-[#214f6b] rounded-2xl p-6 backdrop-blur-md shadow-2xl">

                <h3 class="text-sm font-bold text-white mb-6">
                    Tahapan Pendaftaran
                </h3>

                <div class="space-y-6">

                    <div class="flex gap-4">
                        <div class="w-9 h-9 shrink-0 rounded-xl bg-teal-500/15 border border-teal-500/30 text-teal-300 flex items-center justify-center font-bold text-sm">
                            01
                        </div>
                        <div>
                            <h4 class="text-sm font-semibold text-white">Lengkapi Formulir</h4>
                            <p class="text-xs text-slate-400 mt-1">Masukkan informasi pribadi dan institusi Anda.</p>
                        </div>
                    </div>

                    <div class="flex gap-4">
                        <div class="w-9 h-9 shrink-0 rounded-xl bg-teal-500/15 border border-teal-500/30 text-teal-300 flex items-center justify-center font-bold text-sm">
                            02
                        </div>
                        <div>
                            <h4 class="text-sm font-semibold text-white">Menunggu Verifikasi</h4>
                            <p class="text-xs text-slate-400 mt-1">Admin akan memeriksa pengajuan pendaftaran Anda.</p>
                        </div>
                    </div>

                    <div class="flex gap-4">
                        <div class="w-9 h-9 shrink-0 rounded-xl bg-teal-500/15 border border-teal-500/30 text-teal-300 flex items-center justify-center font-bold text-sm">
                            03
                        </div>
                        <div>
                            <h4 class="text-sm font-semibold text-white">Akun Diaktifkan</h4>
                            <p class="text-xs text-slate-400 mt-1">Setelah disetujui, Anda dapat masuk ke MedStock.id.</p>
                        </div>
                    </div>

                </div>

                <div class="mt-7 pt-4 border-t border-slate-700/60 flex items-center gap-2 text-xs text-teal-300">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622-.133-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                    Pendaftaran memerlukan persetujuan Admin.
                </div>

            </div>
        </div>

        <!-- FOOTER KIRI -->
        <div class="relative z-10 border-t border-slate-800/80 pt-4 flex items-center gap-3">
            <div class="w-9 h-9 rounded-lg bg-teal-500/10 border border-teal-500/20 flex items-center justify-center">
                <svg class="w-5 h-5 text-teal-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622-.133-1.042-.133-2.052-.382-3.016z"/>
                </svg>
            </div>

            <div>
                <p class="text-xs font-semibold">Satu jaringan. Saling menguatkan.</p>
                <p class="text-[11px] text-slate-400">Bersama menjaga efisiensi kesehatan.</p>
            </div>
        </div>

    </div>


    <!-- PANEL KANAN: FORM PENDAFTARAN -->
    <div class="lg:w-1/2 min-h-screen bg-white flex flex-col p-6 sm:p-10 lg:p-14">

        <div class="flex items-center justify-between text-xs text-slate-400">
            <span class="font-medium">MedStock.id Portal</span>
            <a href="{{ route('guest.home') }}" class="text-teal-600 font-semibold hover:text-teal-700">
                ← Beranda
            </a>
        </div>

        <div class="w-full max-w-lg mx-auto my-auto py-8">

            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-emerald-50 text-emerald-700 text-[11px] font-semibold mb-3 border border-emerald-100">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                Formulir Pendaftaran Institusi
            </div>

            <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                Buat Pengajuan Akun
            </h2>

            <p class="mt-1.5 text-xs sm:text-sm text-slate-500 leading-relaxed">
                Lengkapi informasi berikut. Akun Anda akan aktif setelah disetujui Admin.
            </p>


            <!-- PESAN SUKSES -->
            @if(session('success'))
                <div class="mt-5 p-4 rounded-xl bg-teal-50 border border-teal-200 text-teal-800 text-xs">
                    <p class="font-semibold">{{ session('success') }}</p>

                    @if(session('kode_pendaftaran'))
                        <div class="mt-3 p-3 rounded-lg bg-white border border-teal-200">
                            <p class="text-slate-500 mb-1">Kode pendaftaran Anda:</p>
                            <p class="text-lg font-extrabold tracking-wider text-teal-700">
                                {{ session('kode_pendaftaran') }}
                            </p>
                            <p class="mt-1 text-slate-500">
                                Simpan kode ini untuk mengecek status pendaftaran.
                            </p>
                        </div>
                    @endif
                </div>
            @endif


            <!-- PESAN ERROR -->
            @if($errors->any())
                <div class="mt-5 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs">
                    <p class="font-semibold mb-2">Periksa kembali data berikut:</p>
                    <ul class="list-disc pl-5 space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif


            <!-- FORM -->
            <form action="{{ route('register.store') }}" method="POST" class="mt-7 space-y-5">
                @csrf

                <!-- INFORMASI PENDAFTAR -->
                <div>
                    <h3 class="text-sm font-bold text-slate-800 pb-2 border-b border-slate-100">
                        Informasi Pendaftar
                    </h3>

                    <div class="mt-4 space-y-4">

                        <div>
                            <label for="nama_lengkap" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Nama Lengkap
                            </label>
                            <input
                                type="text"
                                id="nama_lengkap"
                                name="nama_lengkap"
                                value="{{ old('nama_lengkap') }}"
                                required
                                maxlength="255"
                                autocomplete="name"
                                placeholder="Masukkan nama lengkap"
                                class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20 text-slate-800"
                            >
                        </div>

                        <div>
                            <label for="email" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Email Institusi
                            </label>
                            <input
                                type="email"
                                id="email"
                                name="email"
                                value="{{ old('email') }}"
                                required
                                maxlength="255"
                                autocomplete="email"
                                placeholder="nama@instansi.co.id"
                                class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20 text-slate-800"
                            >
                            <p class="text-[11px] text-slate-400 mt-1.5 leading-relaxed">
                                Faskes: @faskes.co.id · Penyedia: @penyedia.co.id · Dinkes: @dinkes.co.id
                            </p>
                        </div>

                        <div>
                            <label for="role" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Jenis Akun
                            </label>
                            <select
                                id="role"
                                name="role"
                                required
                                class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20 text-slate-800 bg-white"
                            >
                                <option value="">Pilih jenis akun</option>
                                <option value="faskes" {{ old('role') == 'faskes' ? 'selected' : '' }}>Fasilitas Kesehatan (Faskes)</option>
                                <option value="penyedia" {{ old('role') == 'penyedia' ? 'selected' : '' }}>Penyedia</option>
                                <option value="dinkes" {{ old('role') == 'dinkes' ? 'selected' : '' }}>Dinas Kesehatan (Dinkes)</option>
                            </select>
                        </div>

                    </div>
                </div>


                <!-- INFORMASI INSTITUSI -->
                <div>
                    <h3 class="text-sm font-bold text-slate-800 pb-2 border-b border-slate-100">
                        Informasi Institusi
                    </h3>

                    <div class="mt-4 space-y-4">

                        <div>
                            <label for="nama_institusi" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Nama Institusi
                            </label>
                            <input
                                type="text"
                                id="nama_institusi"
                                name="nama_institusi"
                                value="{{ old('nama_institusi') }}"
                                required
                                maxlength="255"
                                placeholder="Contoh: Puskesmas Sukamaju"
                                class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20 text-slate-800"
                            >
                        </div>

                        <div id="jenisInstitusiWrapper">
                            <label for="jenis_institusi" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Jenis Institusi
                            </label>
                            <select
                                id="jenis_institusi"
                                name="jenis_institusi"
                                class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20 text-slate-800 bg-white"
                            >
                                <option value="">Pilih jenis institusi</option>
                                @foreach(['Puskesmas', 'Rumah Sakit', 'Klinik', 'Gudang Farmasi'] as $jenis)
                                    <option value="{{ $jenis }}" {{ old('jenis_institusi') == $jenis ? 'selected' : '' }}>
                                        {{ $jenis }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="alamat_institusi" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Alamat Institusi
                            </label>
                            <textarea
                                id="alamat_institusi"
                                name="alamat_institusi"
                                rows="3"
                                required
                                placeholder="Masukkan alamat lengkap institusi"
                                class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20 text-slate-800"
                            >{{ old('alamat_institusi') }}</textarea>
                        </div>

                        <div>
                            <label for="telepon" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Nomor Telepon Institusi
                            </label>
                            <input
                                type="tel"
                                id="telepon"
                                name="telepon"
                                value="{{ old('telepon') }}"
                                required
                                maxlength="30"
                                placeholder="Contoh: 081234567890"
                                class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20 text-slate-800"
                            >
                        </div>

                    </div>
                </div>


                <!-- INFORMASI PIC -->
                <div>
                    <h3 class="text-sm font-bold text-slate-800 pb-2 border-b border-slate-100">
                        Informasi PIC
                    </h3>

                    <div class="mt-4 space-y-4">

                        <div>
                            <label for="jabatan" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Jabatan
                            </label>
                            <input
                                type="text"
                                id="jabatan"
                                name="jabatan"
                                value="{{ old('jabatan') }}"
                                maxlength="120"
                                placeholder="Contoh: Kepala Puskesmas / Penanggung Jawab"
                                class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20 text-slate-800"
                            >
                        </div>

                        <div>
                            <label for="nip" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                NIP <span class="font-normal text-slate-400">(Opsional)</span>
                            </label>
                            <input
                                type="text"
                                id="nip"
                                name="nip"
                                value="{{ old('nip') }}"
                                maxlength="50"
                                placeholder="Masukkan NIP jika tersedia"
                                class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20 text-slate-800"
                            >
                        </div>

                    </div>
                </div>


                <!-- KEAMANAN AKUN -->
                <div>
                    <h3 class="text-sm font-bold text-slate-800 pb-2 border-b border-slate-100">
                        Keamanan Akun
                    </h3>

                    <div class="mt-4 space-y-4">

                        <div>
                            <label for="password" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Password
                            </label>
                            <input
                                type="password"
                                id="password"
                                name="password"
                                required
                                minlength="8"
                                autocomplete="new-password"
                                placeholder="Minimal 8 karakter"
                                class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20 text-slate-800"
                            >
                        </div>

                        <div>
                            <label for="password_confirmation" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Konfirmasi Password
                            </label>
                            <input
                                type="password"
                                id="password_confirmation"
                                name="password_confirmation"
                                required
                                minlength="8"
                                autocomplete="new-password"
                                placeholder="Ulangi password"
                                class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20 text-slate-800"
                            >
                        </div>

                    </div>
                </div>


                <!-- PERSETUJUAN -->
                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-100">
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Dengan mengirimkan formulir ini, Anda mengajukan pembuatan akun institusi. Akun belum dapat digunakan sebelum mendapatkan persetujuan Admin.
                    </p>
                </div>


                <!-- TOMBOL SUBMIT -->
                <button
                    type="submit"
                    class="w-full py-3.5 px-4 bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-700 hover:to-emerald-700 text-white font-semibold rounded-xl text-sm shadow-md shadow-teal-600/20 transition flex items-center justify-center gap-2"
                >
                    Kirim Pengajuan Pendaftaran
                    <span>→</span>
                </button>

            </form>

            <!-- LINK LOGIN -->
            <div class="mt-6 text-center">
                <p class="text-xs text-slate-500">
                    Sudah memiliki akun?
                    <a href="{{ route('login') }}" class="text-teal-600 font-semibold hover:underline">
                        Masuk di sini
                    </a>
                </p>
            </div>

        </div>

        <!-- FOOTER -->
        <div class="pt-4 text-center border-t border-slate-100 text-[11px] text-slate-400">
            © {{ date('Y') }} MedStock.id | Bersama Menjaga Efisiensi Kesehatan
        </div>

    </div>
</div>


<!-- JAVASCRIPT: JENIS INSTITUSI -->
<script>
    const roleSelect = document.getElementById('role');
    const jenisWrapper = document.getElementById('jenisInstitusiWrapper');
    const jenisSelect = document.getElementById('jenis_institusi');

    function updateJenisInstitusi() {
        const role = roleSelect.value;

        const perluJenisInstitusi =
            role === 'faskes' || role === 'penyedia';

        jenisWrapper.style.display = perluJenisInstitusi ? 'block' : 'none';
        jenisSelect.required = perluJenisInstitusi;

        if (!perluJenisInstitusi) {
            jenisSelect.value = '';
        }
    }

    roleSelect.addEventListener('change', updateJenisInstitusi);
    updateJenisInstitusi();
</script>

@endsection
