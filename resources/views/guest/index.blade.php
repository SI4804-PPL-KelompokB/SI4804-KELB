
@extends('layouts.auth')

@section('title', 'MedStock.id - Platform Distribusi Obat')

@section('content')
<div class="min-h-screen flex flex-col lg:flex-row">

    <!-- ================================================== -->
    <!-- PANEL KIRI: IDENTITAS MEDSTOCK (ACUAN HALAMAN LOGIN) -->
    <!-- ================================================== -->
    <div class="lg:w-1/2 min-h-screen bg-gradient-to-br from-[#0c2635] via-[#0d2e3f] to-[#071b26] text-white p-8 lg:p-14 flex flex-col justify-between relative overflow-hidden">

        <!-- Background Decoration -->
        <div class="absolute -top-24 -left-24 w-96 h-96 bg-emerald-500/10 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-24 -right-24 w-96 h-96 bg-teal-500/10 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute inset-0 bg-[radial-gradient(#1f4b63_1px,transparent_1px)] [background-size:24px_24px] opacity-20 pointer-events-none"></div>

        <!-- LOGO DAN TAGLINE -->
        <div class="relative z-10">

            <div class="flex items-center gap-3">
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
            </div>

            <div class="mt-8 inline-flex items-center gap-2 px-3 py-1 rounded-full bg-teal-500/10 border border-teal-500/25 text-teal-300 text-xs font-semibold tracking-wider uppercase">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                Terhubung untuk Keselamatan
            </div>

            <h1 class="mt-4 text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight leading-tight">
                Obat tepat waktu.<br>
                <span class="text-transparent bg-clip-text bg-gradient-to-r from-teal-200 via-emerald-200 to-white">
                    Pelayanan tetap terjaga.
                </span>
            </h1>

            <p class="mt-4 text-slate-300 text-sm sm:text-base leading-relaxed max-w-lg">
                Koordinasi kebutuhan darurat dan surplus obat antar fasilitas kesehatan, dalam satu jaringan tepercaya.
            </p>

        </div>

        <!-- ILUSTRASI JARINGAN MEDIS -->
        <div class="relative z-10 my-8 flex justify-center">

            <div class="w-full max-w-md bg-[#13374b]/60 border border-[#214f6b] rounded-2xl p-6 backdrop-blur-md shadow-2xl">

                <svg viewBox="0 0 400 240" fill="none" xmlns="http://www.w3.org/2000/svg" class="w-full h-auto">

                    <!-- Area Dasar -->
                    <ellipse cx="200" cy="180" rx="170" ry="50" fill="#0c2331" opacity="0.6"/>
                    <ellipse cx="200" cy="180" rx="140" ry="38" stroke="#1c4b66" stroke-width="1.5" stroke-dasharray="4 4"/>

                    <!-- Garis Koneksi -->
                    <path d="M110 145 L200 110 L290 145" stroke="#14b8a6" stroke-width="2" stroke-linecap="round" stroke-dasharray="6 4" opacity="0.8"/>
                    <path d="M200 110 L200 185" stroke="#10b981" stroke-width="2" stroke-linecap="round" opacity="0.7"/>

                    <!-- Faskes -->
                    <g transform="translate(70, 100)">
                        <path d="M40 0 L75 20 L40 40 L5 20 Z" fill="#2dd4bf"/>
                        <path d="M5 20 L40 40 L40 75 L5 55 Z" fill="#0f766e"/>
                        <path d="M40 40 L75 20 L75 55 L40 75 Z" fill="#115e59"/>

                        <circle cx="40" cy="20" r="12" fill="white"/>
                        <path d="M40 13V27M33 20H47" stroke="#0f766e" stroke-width="3" stroke-linecap="round"/>

                        <text x="40" y="90" fill="#99f6e4" font-size="9" text-anchor="middle" font-weight="600">
                            Puskesmas Peminta
                        </text>
                    </g>

                    <!-- Dinas Kesehatan -->
                    <g transform="translate(160, 40)">
                        <path d="M40 0 L80 22 L40 44 L0 22 Z" fill="#34d399"/>
                        <path d="M0 22 L40 44 L40 90 L0 68 Z" fill="#059669"/>
                        <path d="M40 44 L80 22 L80 68 L40 90 Z" fill="#047857"/>

                        <circle cx="40" cy="22" r="14" fill="white"/>
                        <path d="M35 17H45V23A5 5 0 0135 23Z" fill="#059669"/>

                        <text x="40" y="105" fill="#a7f3d0" font-size="10" text-anchor="middle" font-weight="700">
                            Dinas Kesehatan
                        </text>
                    </g>

                    <!-- Penyedia -->
                    <g transform="translate(250, 100)">
                        <path d="M40 0 L75 20 L40 40 L5 20 Z" fill="#38bdf8"/>
                        <path d="M5 20 L40 40 L40 75 L5 55 Z" fill="#0284c7"/>
                        <path d="M40 40 L75 20 L75 55 L40 75 Z" fill="#0369a1"/>

                        <circle cx="40" cy="20" r="12" fill="white"/>
                        <path d="M34 16L40 13L46 16L40 19Z" fill="#0284c7"/>

                        <text x="40" y="90" fill="#bae6fd" font-size="9" text-anchor="middle" font-weight="600">
                            Gudang Penyedia
                        </text>
                    </g>

                    <!-- Titik Koneksi -->
                    <circle cx="200" cy="180" r="5" fill="#10b981"/>
                    <circle cx="200" cy="180" r="12" stroke="#10b981" stroke-width="1.5" opacity="0.5"/>

                    <text x="200" y="202" fill="#94a3b8" font-size="9" text-anchor="middle">
                        Sistem Distribusi Cepat & Realtime
                    </text>

                </svg>

                <!-- Status Sistem -->
                <div class="border-t border-slate-700/60 pt-4 mt-3 flex items-center justify-between text-xs">

                    <span class="flex items-center gap-2 text-teal-300">
                        <span class="w-2 h-2 rounded-full bg-teal-400"></span>
                        Status Sistem: Aktif
                    </span>

                    <span class="text-slate-400">
                        Kota Bandung • 2026
                    </span>

                </div>

            </div>
        </div>

        <!-- FOOTER KIRI -->
        <div class="relative z-10 border-t border-slate-800/80 pt-4 flex items-center gap-3">

            <div class="w-9 h-9 rounded-lg bg-teal-500/10 border border-teal-500/20 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5 text-teal-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622-.133-1.042-.133-2.052-.382-3.016z"/>
                </svg>
            </div>

            <div>
                <p class="text-xs font-semibold">
                    Satu jaringan. Saling menguatkan.
                </p>

                <p class="text-[11px] text-slate-400">
                    Terkoordinasi bersama Dinas Kesehatan Kota Bandung
                </p>
            </div>

        </div>

    </div>


    <!-- ================================================== -->
    <!-- PANEL KANAN: INFORMASI PLATFORM -->
    <!-- ================================================== -->
    <div class="lg:w-1/2 min-h-screen bg-white flex flex-col justify-between p-8 sm:p-12 lg:p-16">

        <!-- HEADER -->
        <div class="flex items-center justify-between text-xs text-slate-400">

            <span class="font-medium">
                MedStock.id Portal
            </span>

            <a href="{{ route('login') }}" class="text-teal-600 font-semibold hover:text-teal-700">
                Login Pengguna →
            </a>

        </div>


        <!-- KONTEN UTAMA -->
        <div class="w-full max-w-md mx-auto my-auto py-10">

            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-emerald-50 text-emerald-700 text-[11px] font-semibold mb-4 border border-emerald-100">

                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                Platform Distribusi Obat

            </div>

            <h2 class="text-3xl font-extrabold text-slate-900 tracking-tight leading-tight">
                Satu platform untuk koordinasi kebutuhan obat.
            </h2>

            <p class="mt-3 text-sm text-slate-500 leading-relaxed">
                Menghubungkan Fasilitas Kesehatan, Penyedia, dan Dinas Kesehatan untuk mendukung pengelolaan distribusi obat.
            </p>


            <!-- FITUR PLATFORM -->
            <div class="mt-8 space-y-4">

                <!-- FITUR INVENTARIS -->
                <div class="flex gap-4 p-4 rounded-xl border border-slate-100 bg-slate-50/70">

                    <div class="w-11 h-11 shrink-0 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center">

                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                        </svg>

                    </div>

                    <div>
                        <h3 class="text-sm font-bold text-slate-800">
                            Manajemen Inventaris
                        </h3>

                        <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                            Mendukung pencatatan dan pemantauan ketersediaan obat.
                        </p>
                    </div>

                </div>


                <!-- FITUR PERMINTAAN DAN PENAWARAN -->
                <div class="flex gap-4 p-4 rounded-xl border border-slate-100 bg-slate-50/70">

                    <div class="w-11 h-11 shrink-0 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center">

                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9h6m-6 4h6"/>
                        </svg>

                    </div>

                    <div>
                        <h3 class="text-sm font-bold text-slate-800">
                            Permintaan dan Penawaran
                        </h3>

                        <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                            Mendukung koordinasi kebutuhan dan surplus obat antar institusi.
                        </p>
                    </div>

                </div>


                <!-- FITUR DISTRIBUSI -->
                <div class="flex gap-4 p-4 rounded-xl border border-slate-100 bg-slate-50/70">

                    <div class="w-11 h-11 shrink-0 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center">

                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13 3L4 14h7l-1 7 10-11h-7l0-7z"/>
                        </svg>

                    </div>

                    <div>
                        <h3 class="text-sm font-bold text-slate-800">
                            Distribusi Obat
                        </h3>

                        <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                            Membantu koordinasi proses pengiriman dan distribusi obat.
                        </p>
                    </div>

                </div>

            </div>


            <!-- TOMBOL PENDAFTARAN -->
            <div class="mt-8">

                <a href="{{ route('register') }}"
                   class="w-full py-3.5 px-4 bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-700 hover:to-emerald-700 text-white font-semibold rounded-xl text-sm shadow-md shadow-teal-600/20 transition flex items-center justify-center gap-2">

                    Daftarkan Institusi Anda
                    <span>→</span>

                </a>

            </div>

        </div>


        <!-- FOOTER KANAN -->
        <div class="pt-4 text-center border-t border-slate-100 text-[11px] text-slate-400">

            © {{ date('Y') }} MedStock.id | Bersama Menjaga Efisiensi Kesehatan

        </div>

    </div>

</div>
@endsection
