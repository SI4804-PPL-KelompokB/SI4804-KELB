<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') - MedStock.id</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                    },
                    colors: {
                        brand: {
                            50: '#ecfdf5',
                            100: '#d1fae5',
                            500: '#10b981',
                            600: '#059669',
                            700: '#047857',
                            teal: '#0d9488',
                            tealDark: '#0f766e',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        /* Desktop sidebar collapsed state */
        @media (min-width: 1024px) {
            body.sidebar-collapsed #app-sidebar {
                width: 5rem;
            }
            body.sidebar-collapsed #app-sidebar .sidebar-label,
            body.sidebar-collapsed #app-sidebar .sidebar-section-title,
            body.sidebar-collapsed #app-sidebar .sidebar-user-meta {
                display: none;
            }
            body.sidebar-collapsed #app-sidebar .sidebar-nav-link {
                justify-content: center;
                padding-left: 0;
                padding-right: 0;
            }
            body.sidebar-collapsed #app-sidebar .sidebar-brand-wrap {
                justify-content: center;
            }
            body.sidebar-collapsed #app-sidebar .sidebar-user-card {
                justify-content: center;
                padding: 0.5rem;
            }
            body.sidebar-collapsed #sidebar-collapse-icon {
                transform: rotate(180deg);
            }
        }

        /* Mode cetak khusus dokumen Surat Jalan: sembunyikan seluruh navigasi aplikasi. */
        @media print {
            body.print-surat-jalan-page {
                display: block !important;
                min-height: 0 !important;
                background: #fff !important;
                color: #111827 !important;
            }
            body.print-surat-jalan-page #sidebar-backdrop,
            body.print-surat-jalan-page #app-sidebar,
            body.print-surat-jalan-page header,
            body.print-surat-jalan-page footer,
            body.print-surat-jalan-page .print\:hidden {
                display: none !important;
            }
            body.print-surat-jalan-page > div,
            body.print-surat-jalan-page #main-content {
                display: block !important;
                width: 100% !important;
                max-width: none !important;
                min-height: 0 !important;
                margin: 0 !important;
                padding: 0 !important;
                border: 0 !important;
                box-shadow: none !important;
                background: #fff !important;
            }
            body.print-surat-jalan-page .surat-jalan-print {
                width: 100% !important;
                max-width: none !important;
                margin: 0 !important;
                padding: 0 !important;
                gap: 12px !important;
            }
            body.print-surat-jalan-page .surat-jalan-print .print-card {
                break-inside: avoid;
                page-break-inside: avoid;
                box-shadow: none !important;
            }
            body.print-surat-jalan-page a {
                color: inherit !important;
                text-decoration: none !important;
            }
            @page {
                size: A4 portrait;
                margin: 12mm;
            }
        }
            body.medstock-app-shell {
            background-color: #e6f4f1;
            background-image:
                radial-gradient(circle at 12% 0%, rgba(13, 148, 136, 0.14), transparent 46%),
                linear-gradient(180deg, #eef8f6 0%, #e4f2ef 100%);
        }
</style>
</head>
<body class="bg-slate-100 text-slate-800 antialiased min-h-screen flex {{ request()->routeIs('pengiriman.show', 'berita-acara.pengiriman', 'berita-acara.show') ? 'print-surat-jalan-page' : '' }} medstock-app-shell">
@php
    $authUser = auth()->user();
    $userRole = strtolower($authUser->role ?? '');

    // Konfigurasi navigasi berbasis peran (hanya modul yang telah diimplementasikan)
    $navItems = [
        [
            'label' => 'Dashboard',
            'route' => 'dashboard',
            'active' => request()->routeIs('dashboard', '*.dashboard'),
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />',
        ],
        [
            'label' => 'Manajemen Wilayah',
            'route' => 'wilayah.index',
            'active' => request()->routeIs('wilayah.*'),
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />',
        ],
        [
            'label' => 'Inbox Pesan',
            'route' => 'inbox.index',
            'active' => request()->routeIs('inbox.*'),
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />',
        ],
        [
            'label' => 'Papan Pengumuman',
            'route' => 'pengumuman.index',
            'active' => request()->routeIs('pengumuman.*'),
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z" />',
        ],
        [
            'label' => 'Stok Obat Internal',
            'route' => 'stok.index',
            'active' => request()->routeIs('stok.*'),
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />',
        ],
    ];

    if ($userRole === 'admin') {
        $navItems[] = [
    'label' => 'Pengajuan Akun',
    'route' => 'admin.registrations.index',
    'active' => request()->routeIs('admin.registrations.*'),
    'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2m16-10a4 4 0 110-8m4 18v-2a4 4 0 00-3-3.87M14 3.13a4 4 0 010 7.75" />',
];
        $navItems[] = [
            'label' => 'Data Obat',
            'route' => 'drugs.index',
            'active' => request()->routeIs('drugs.*'),
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z" />',
        ];
    }

    if (in_array($userRole, ['admin', 'dinkes'], true)) {
        // PBI-02: menu Profil Faskes tepat di bawah Manajemen Wilayah (indeks 1)
        array_splice($navItems, 2, 0, [[
            'label' => 'Profil Faskes',
            'route' => 'faskes.index',
            'active' => request()->routeIs('faskes.*'),
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />',
        ]]);
        $navItems[] = [
            'label' => 'Tingkat Urgensi',
            'route' => 'urgensi.index',
            'active' => request()->routeIs('urgensi.*'),
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />',
        ];
        $navItems[] = [
            'label' => 'Arsip Laporan',
            'route' => 'arsip.index',
            'active' => request()->routeIs('arsip.*'),
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4" />',
        ];
    }

    if (in_array($userRole, ['admin', 'dinkes', 'faskes'], true)) {
        $pegawaiInsertIdx = in_array($userRole, ['admin', 'dinkes'], true) ? 3 : 2;
        array_splice($navItems, $pegawaiInsertIdx, 0, [[
            'label' => 'Pegawai / PIC Faskes',
            'route' => 'pegawai.index',
            'active' => request()->routeIs('pegawai.*'),
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />',
        ]]);
    }

    if ($userRole === 'admin') {
        $navItems[] = [
            'label' => 'Kategori Obat',
            'route' => 'categories.index',
            'active' => request()->routeIs('categories.*'),
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />',
        ];
    }

    if ($userRole === 'faskes') {
        $navItems[] = [
            'label'  => 'Permintaan Darurat',
            'route'  => 'permintaan.index',
            'active' => request()->routeIs('permintaan.*'),
            'icon'   => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />',
        ];
        $navItems[] = [
            'label'  => 'Penawaran Surplus',
            'route'  => 'penawaran.index',
            'active' => request()->routeIs('penawaran.index'),
            'icon'   => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />',
        ];
    }

    if ($userRole === 'penyedia') {
        $navItems[] = [
            'label'  => 'Penawaran Surplus',
            'route'  => 'penawaran.index',
            'active' => request()->routeIs('penawaran.*'),
            'icon'   => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />',
        ];
    }

    if (in_array($userRole, ['admin', 'dinkes', 'faskes'], true)) {
        $navItems[] = [
            'label'  => 'Rekomendasi Distribusi',
            'route'  => 'rekomendasi.index',
            'active' => request()->routeIs('rekomendasi.*'),
            'icon'   => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />',
        ];
    }

    if (in_array($userRole, ['admin', 'dinkes', 'faskes', 'penyedia'], true)) {
        $navItems[] = [
            'label'  => 'Persetujuan Bantuan',
            'route'  => 'persetujuan.index',
            'active' => request()->routeIs('persetujuan.*'),
            'icon'   => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />',
        ];
    }

    if (in_array($userRole, ['penyedia', 'faskes'], true)) {
        $navItems[] = [
            'label' => 'Data Kendaraan',
            'route' => 'penyedia.kendaraan.index',
            'active' => request()->routeIs('penyedia.kendaraan.*'),
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0" />',
        ];
    }

    if (in_array($userRole, ['admin', 'dinkes', 'faskes', 'penyedia'], true)) {
        $navItems[] = [
            'label'  => 'Surat Jalan Pengiriman',
            'route'  => 'pengiriman.index',
            'active' => request()->routeIs('pengiriman.*'),
            'icon'   => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />',
        ];
        $navItems[] = [
            'label'  => 'Berita Acara Penerimaan',
            'route'  => 'berita-acara.index',
            'active' => request()->routeIs('berita-acara.*'),
            'icon'   => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />',
        ];
        $navItems[] = [
            'label'  => 'Obat Bermasalah & Retur',
            'route'  => 'laporan-bermasalah.index',
            'active' => request()->routeIs('laporan-bermasalah.*'),
            'icon'   => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />',
        ];
    }
@endphp

    <!-- Mobile Sidebar Backdrop -->
    <div
        id="sidebar-backdrop"
        onclick="closeMobileSidebar()"
        class="fixed inset-0 z-40 bg-slate-900/50 backdrop-blur-xs hidden lg:hidden transition-opacity"
        aria-hidden="true"
    ></div>

    <!-- Left Navigation Sidebar -->
    <aside
        id="app-sidebar"
        class="fixed inset-y-0 left-0 z-50 w-64 bg-gradient-to-b from-teal-50/65 via-white to-emerald-50/30 border-r border-teal-900/15 flex flex-col transition-all duration-200 -translate-x-full lg:translate-x-0 lg:sticky lg:top-0 lg:h-screen shrink-0"
        aria-label="Navigasi Utama"
    >
        <!-- Sidebar Brand Header -->
        <div class="h-16 px-4 border-b border-slate-100 flex items-center justify-between sidebar-brand-wrap shrink-0">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 min-w-0">
                <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-emerald-500 to-teal-600 flex items-center justify-center shadow-sm shrink-0">
                    <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" />
                    </svg>
                </div>
                <div class="sidebar-label truncate">
                    <span class="text-lg font-extrabold tracking-tight text-slate-900">
                        MedStock<span class="text-emerald-600">.id</span>
                    </span>
                    <span class="block text-[10px] font-medium text-slate-400 -mt-1">Logistik Obat Darurat</span>
                </div>
            </a>

            <!-- Mobile Close Button -->
            <button
                type="button"
                onclick="closeMobileSidebar()"
                class="lg:hidden p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition cursor-pointer"
                aria-label="Tutup menu navigasi"
            >
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <!-- Sidebar Navigation Links -->
        <nav class="flex-1 px-3 py-5 space-y-1.5 overflow-y-auto">
            <p class="sidebar-section-title px-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">
                Menu Operasional
            </p>

            @foreach ($navItems as $item)
                <a
                    href="{{ route($item['route']) }}"
                    title="{{ $item['label'] }}"
                    class="sidebar-nav-link flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-all {{ $item['active']
                        ? 'bg-emerald-50/90 text-emerald-800 border border-emerald-200/90 border-l-4 border-l-emerald-600 shadow-2xs'
                        : 'text-slate-600 hover:bg-emerald-50/40 hover:text-emerald-800 border border-transparent' }}"
                >
                    <svg class="w-5 h-5 shrink-0 {{ $item['active'] ? 'text-emerald-600' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        {!! $item['icon'] !!}
                    </svg>
                    <span class="sidebar-label truncate flex-1">{{ $item['label'] }}</span>
                    @if ($item['route'] === 'inbox.index')
                        <span id="sidebar-inbox-badge" class="hidden min-w-5 h-5 px-1.5 rounded-full bg-rose-600 text-white text-[10px] font-extrabold items-center justify-center" aria-label="Pesan belum dibaca">0</span>
                    @endif
                </a>
            @endforeach
        </nav>

        <!-- Sidebar Footer: User Profile Summary & Collapse Toggle -->
        <div class="p-3 border-t border-slate-100 space-y-2.5 shrink-0">
            <div class="sidebar-user-card flex items-center gap-3 p-2.5 rounded-xl bg-teal-50/75 border border-teal-200/80">
                <div class="w-9 h-9 rounded-full bg-emerald-100 text-emerald-800 font-bold flex items-center justify-center text-xs border border-emerald-200 shrink-0">
                    {{ strtoupper(substr($authUser->name, 0, 2)) }}
                </div>
                <div class="sidebar-user-meta min-w-0 flex-1">
                    <p class="text-xs font-bold text-slate-800 truncate">{{ $authUser->name }}</p>
                    <p class="text-[11px] font-medium text-emerald-700 truncate">{{ $authUser->role_label }}</p>
                </div>
            </div>

            <!-- Desktop Collapse Button -->
            <button
                type="button"
                id="btn-toggle-sidebar-collapse"
                onclick="toggleDesktopSidebar()"
                class="hidden lg:flex w-full items-center justify-center gap-2 px-3 py-2 rounded-xl border border-slate-200 text-slate-500 hover:text-slate-800 hover:bg-slate-50 text-xs font-semibold transition cursor-pointer"
                title="Perkecil atau perluas sidebar"
            >
                <svg id="sidebar-collapse-icon" class="w-4 h-4 transition-transform duration-200 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7" />
                </svg>
                <span class="sidebar-label">Perkecil Menu</span>
            </button>
        </div>
    </aside>

    <!-- Right Shell: Top Header + Main Content + Footer -->
    <div class="flex-1 min-w-0 flex flex-col min-h-screen">
        <!-- Top Header Bar -->
        <header class="bg-teal-50/85 backdrop-blur-xs border-b border-teal-900/15 sticky top-0 z-30 shadow-2xs">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
                <!-- Left: Mobile Hamburger + Facility / Authority Context -->
                <div class="flex items-center gap-3 min-w-0">
                    <button
                        type="button"
                        id="btn-open-mobile-sidebar"
                        onclick="openMobileSidebar()"
                        class="lg:hidden p-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 hover:text-slate-900 transition cursor-pointer"
                        aria-label="Buka menu navigasi"
                        aria-controls="app-sidebar"
                    >
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>

                    @if ($authUser->faskes)
                        <div class="flex items-center gap-2 text-xs min-w-0">
                            <span class="font-bold text-slate-800 truncate">{{ $authUser->faskes->nama_faskes }}</span>
                            <span class="hidden sm:inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-semibold shrink-0">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                {{ $authUser->faskes->jenis }} Terverifikasi
                            </span>
                        </div>
                    @else
                        <div class="flex items-center gap-2 text-xs text-slate-600 min-w-0">
                            <span class="font-bold text-slate-800 truncate">{{ $authUser->role_label }}</span>
                            <span class="hidden sm:inline-flex px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 border border-slate-200 text-[10px] font-medium shrink-0">
                                Otoritas Terpusat
                            </span>
                        </div>
                    @endif
                </div>

                <!-- Right: User Summary & Logout Action -->
                <div class="flex items-center gap-3 sm:gap-4 shrink-0">
                    <div class="hidden md:block text-right">
                        <p class="text-xs font-bold text-slate-800 leading-tight">{{ $authUser->name }}</p>
                        <p class="text-[11px] text-slate-500 leading-tight">{{ $authUser->jabatan ?? $authUser->role_label }}</p>
                    </div>

                    <form action="{{ route('logout') }}" method="POST" class="inline">
                        @csrf
                        <button
                            type="submit"
                            onclick="return confirm('Apakah Anda yakin ingin keluar dari sistem MedStock.id?')"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-red-50 hover:bg-red-100 border border-red-200 text-red-700 text-xs font-semibold transition cursor-pointer"
                            title="Keluar dari akun Anda"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                            </svg>
                            <span>Keluar</span>
                        </button>
                    </form>
                </div>
            </div>
        </header>

        <!-- Main Content -->
        <main id="main-content" class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8">
            <!-- Flash Alert Messages -->
            @if (session('success'))
                <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>{{ session('success') }}</span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-800 text-sm font-bold cursor-pointer">&times;</button>
                </div>
            @endif

            @if (session('error'))
                <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <svg class="w-5 h-5 text-red-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                        <span>{{ session('error') }}</span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" class="text-red-600 hover:text-red-800 text-sm font-bold cursor-pointer">&times;</button>
                </div>
            @endif

            @yield('dashboard_content')
        </main>

        <!-- Footer -->
        <footer class="bg-white border-t border-slate-200 mt-auto py-4 text-center text-xs text-slate-500">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-2">
                <span>&copy; 2026 MedStock.id &bull; Pelaporan Cepat &amp; Distribusi Obat Darurat</span>
                <span class="text-slate-400">Dinas Kesehatan Kota Bandung</span>
            </div>
        </footer>
    </div>

    <script>
        (function () {
            const STORAGE_KEY = 'medstock_sidebar_collapsed';
            const sidebar = document.getElementById('app-sidebar');
            const backdrop = document.getElementById('sidebar-backdrop');

            if (localStorage.getItem(STORAGE_KEY) === '1') {
                document.body.classList.add('sidebar-collapsed');
            }

            window.toggleDesktopSidebar = function () {
                document.body.classList.toggle('sidebar-collapsed');
                const isCollapsed = document.body.classList.contains('sidebar-collapsed');
                localStorage.setItem(STORAGE_KEY, isCollapsed ? '1' : '0');
            };

            window.openMobileSidebar = function () {
                sidebar.classList.remove('-translate-x-full');
                backdrop.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
            };

            window.closeMobileSidebar = function () {
                sidebar.classList.add('-translate-x-full');
                backdrop.classList.add('hidden');
                document.body.style.overflow = '';
            };

            window.addEventListener('resize', function () {
                if (window.innerWidth >= 1024) {
                    backdrop.classList.add('hidden');
                    document.body.style.overflow = '';
                }
            });
        })();
    </script>
    @stack('scripts')
    <div id="global-inbox-toast" class="hidden fixed top-5 right-5 z-[100] max-w-sm rounded-xl border border-teal-200 bg-white p-4 shadow-xl" role="status" aria-live="polite">
        <p class="text-sm font-bold text-slate-900">Ada pesan baru</p>
        <p id="global-inbox-toast-text" class="mt-1 text-xs text-slate-600">Pemberitahuan baru masuk ke Inbox.</p>
        <a href="{{ route('inbox.index') }}" class="mt-3 inline-flex text-xs font-bold text-teal-700 hover:underline">Buka Inbox &rarr;</a>
    </div>

    <script>
        // Pemberitahuan Inbox lintas halaman: badge diperbarui berkala tanpa reload.
        (function () {
            const badge = document.getElementById('sidebar-inbox-badge');
            if (!badge) return;
            let knownUnreadCount = null;
            async function refreshInboxBadge() {
                try {
                    const response = await fetch('/api/inbox?status=unread', {
                        headers: { 'Accept': 'application/json' },
                        credentials: 'same-origin'
                    });
                    if (!response.ok) return;
                    const payload = await response.json();
                    const count = Number(payload?.data?.unread_count || 0);
                    badge.textContent = count > 99 ? '99+' : String(count);
                    badge.classList.toggle('hidden', count < 1);
                    if (knownUnreadCount !== null && count > knownUnreadCount) {
                        const toast = document.getElementById('global-inbox-toast');
                        const toastText = document.getElementById('global-inbox-toast-text');
                        if (toast && toastText) {
                            toastText.textContent = `${count - knownUnreadCount} pemberitahuan baru masuk. Periksa permintaan bantuan atau pesan lainnya.`;
                            toast.classList.remove('hidden');
                            window.setTimeout(() => toast.classList.add('hidden'), 8000);
                        }
                    }
                    knownUnreadCount = count;
                    badge.classList.toggle('inline-flex', count > 0);
                } catch (error) {
                    // Kegagalan polling tidak mengganggu navigasi utama.
                }
            }
            refreshInboxBadge();
            window.setInterval(refreshInboxBadge, 10000);
        })();
    </script>
</body>
</html>
