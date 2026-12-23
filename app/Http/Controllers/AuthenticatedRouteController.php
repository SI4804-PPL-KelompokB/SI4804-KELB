<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Admin\AccountRegistrationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\PersetujuanController;
use Illuminate\Support\Facades\Route;

/**
 * Mendaftarkan seluruh rute web terotentikasi agar routes/web.php tetap ringkas.
 */
class AuthenticatedRouteController extends Controller
{
    public static function register(): void
    {
        self::registerDashboardRoutes();
        self::registerAdminRoutes();
        self::registerKendaraanRoutes();
        self::registerMasterDataRoutes();
        self::registerPegawaiRoutes();
        self::registerDistributionRoutes();
        self::registerCommunicationRoutes();
        self::registerInventoryAndArchiveRoutes();
    }

    private static function registerDashboardRoutes(): void
    {
        Route::post('/logout', [LoginController::class, 'logout'])
            ->name('logout');

        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->name('dashboard');

        Route::get('/faskes/dashboard', [DashboardController::class, 'faskes'])
            ->middleware('role:faskes')
            ->name('faskes.dashboard');

        Route::get('/dinkes/dashboard', [DashboardController::class, 'dinkes'])
            ->middleware('role:dinkes')
            ->name('dinkes.dashboard');

        Route::get('/penyedia/dashboard', [DashboardController::class, 'penyedia'])
            ->middleware('role:penyedia')
            ->name('penyedia.dashboard');

        Route::get('/admin/dashboard', [DashboardController::class, 'admin'])
            ->middleware('role:admin')
            ->name('admin.dashboard');
    }

    private static function registerAdminRoutes(): void
    {
        Route::middleware('role:admin')
            ->prefix('admin')
            ->name('admin.')
            ->group(function () {
                Route::get('/registrations', [AccountRegistrationController::class, 'index'])
                    ->name('registrations.index');

                Route::get('/registrations/{registration}', [AccountRegistrationController::class, 'show'])
                    ->whereNumber('registration')
                    ->name('registrations.show');

                Route::patch('/registrations/{registration}/approve', [AccountRegistrationController::class, 'approve'])
                    ->whereNumber('registration')
                    ->name('registrations.approve');

                Route::patch('/registrations/{registration}/reject', [AccountRegistrationController::class, 'reject'])
                    ->whereNumber('registration')
                    ->name('registrations.reject');
            });

        // PBI-04: CRUD Master Kategori Obat (Khusus Admin)
        Route::middleware('role:admin')->prefix('admin')->group(function () {
            Route::resource('categories', DrugCategoryController::class)->except('show');
            Route::resource('obat', ObatController::class)->only(['index', 'store', 'update', 'destroy']);
            Route::resource('drugs', DrugController::class)->except('show');
        });
    }

    private static function registerKendaraanRoutes(): void
    {
        // PBI-14: CRUD Data Kendaraan / Kurir Internal
        Route::middleware('role:penyedia,faskes')
            ->prefix('penyedia')
            ->name('penyedia.')
            ->group(function () {
                Route::get('/kendaraan', [KendaraanController::class, 'index'])->name('kendaraan.index');
                Route::get('/kendaraan/create', [KendaraanController::class, 'create'])->name('kendaraan.create');
                Route::post('/kendaraan', [KendaraanController::class, 'store'])->name('kendaraan.store');
                Route::get('/kendaraan/{kendaraan}/edit', [KendaraanController::class, 'edit'])->name('kendaraan.edit');
                Route::put('/kendaraan/{kendaraan}', [KendaraanController::class, 'update'])->name('kendaraan.update');
                Route::delete('/kendaraan/{kendaraan}', [KendaraanController::class, 'destroy'])->name('kendaraan.destroy');
            });
    }

    private static function registerMasterDataRoutes(): void
    {
        // PBI-01: Manajemen Data Wilayah
        Route::get('/wilayah', [WilayahController::class, 'index'])->name('wilayah.index');

        Route::middleware('role:admin,dinkes')->group(function () {
            Route::post('/wilayah', [WilayahController::class, 'store'])->name('wilayah.store');
            Route::put('/wilayah/{id}', [WilayahController::class, 'update'])->name('wilayah.update');
            Route::delete('/wilayah/{id}', [WilayahController::class, 'destroy'])->name('wilayah.destroy');
        });

        // PBI-02: Manajemen Data Fasilitas Kesehatan
        Route::get('/faskes', [FaskesController::class, 'index'])->name('faskes.index');

        Route::middleware('role:admin,dinkes')->group(function () {
            Route::resource('faskes', FaskesController::class)
                ->only(['store', 'update', 'destroy'])
                ->parameters(['faskes' => 'faskes']);
        });

        // PBI-11: Manajemen Master Tingkat Urgensi
        Route::get('/urgensi', [UrgensiController::class, 'index'])->name('urgensi.index');

        Route::middleware('role:admin,dinkes')->group(function () {
            Route::post('/urgensi', [UrgensiController::class, 'store'])->name('urgensi.store');
            Route::put('/urgensi/{id}', [UrgensiController::class, 'update'])->name('urgensi.update');
            Route::delete('/urgensi/{id}', [UrgensiController::class, 'destroy'])->name('urgensi.destroy');
        });
    }

    private static function registerPegawaiRoutes(): void
    {
        // PBI-03: Pengelolaan Data Pegawai / PIC Faskes
        Route::middleware('role:admin,dinkes,faskes')->group(function () {
            Route::get('/pegawai', [PegawaiController::class, 'index'])->name('pegawai.index');
            Route::get('/pegawai/export/csv', [PegawaiController::class, 'exportCsv'])->name('pegawai.export');
            Route::get('/pegawai/{pegawai}', [PegawaiController::class, 'show'])
                ->whereNumber('pegawai')
                ->name('pegawai.show');
        });

        Route::middleware('role:admin,dinkes')->group(function () {
            Route::post('/pegawai', [PegawaiController::class, 'store'])->name('pegawai.store');
            Route::put('/pegawai/{pegawai}', [PegawaiController::class, 'update'])
                ->whereNumber('pegawai')
                ->name('pegawai.update');
            Route::delete('/pegawai/{pegawai}', [PegawaiController::class, 'destroy'])
                ->whereNumber('pegawai')
                ->name('pegawai.destroy');
            Route::patch('/pegawai/{pegawai}/toggle-status', [PegawaiController::class, 'toggleStatus'])
                ->whereNumber('pegawai')
                ->name('pegawai.toggle-status');
            Route::patch('/pegawai/{pegawai}/reset-password', [PegawaiController::class, 'resetPassword'])
                ->whereNumber('pegawai')
                ->name('pegawai.reset-password');
        });
    }

    private static function registerDistributionRoutes(): void
    {
        // PBI-07: Pencatatan Permintaan Darurat Faskes
        Route::get('/permintaan', [PermintaanController::class, 'index'])
            ->middleware('role:faskes,dinkes,admin')
            ->name('permintaan.index');

        // PBI-09: Pencatatan Dokumen Penawaran Surplus
        Route::get('/penawaran', [PenawaranController::class, 'index'])
            ->middleware('role:faskes,penyedia,dinkes,admin')
            ->name('penawaran.index');

        // PBI-10: Pengelolaan Detail Item Obat Surplus
        Route::get('/penawaran/{penawaran_id}/items', [PenawaranItemController::class, 'index'])
            ->middleware('role:faskes,penyedia,dinkes,admin')
            ->name('penawaran.items.index');

        // PBI-12: Rekomendasi & Pencocokan Distribusi Obat
        Route::get('/rekomendasi-distribusi', [RekomendasiController::class, 'index'])
            ->middleware('role:admin,dinkes,faskes')
            ->name('rekomendasi.index');

        // PBI-16: Log Status Pengiriman (Tracking)
        Route::get('/pengiriman/{pengiriman_id}/tracking', [TrackingController::class, 'show'])
            ->middleware('role:admin,dinkes,faskes,penyedia')
            ->whereNumber('pengiriman_id')
            ->name('pengiriman.tracking');

        // PBI-17: Berita Acara Penerimaan Obat (KEL-31)
        Route::middleware('role:admin,dinkes,faskes,penyedia')->group(function () {
            Route::get('/berita-acara', [BeritaAcaraController::class, 'index'])
                ->name('berita-acara.index');

            Route::get('/pengiriman/{pengiriman_id}/berita-acara', [BeritaAcaraController::class, 'pengiriman'])
                ->whereNumber('pengiriman_id')
                ->name('berita-acara.pengiriman');

            Route::get('/berita-acara/{id}', [BeritaAcaraController::class, 'show'])
                ->whereNumber('id')
                ->name('berita-acara.show');
        });

        // PBI-13: Tanggapan / Persetujuan Bantuan
        Route::middleware('role:admin,dinkes,faskes,penyedia')->group(function () {
            Route::get('/persetujuan', [PersetujuanController::class, 'index'])
                ->name('persetujuan.index');

            Route::get('/persetujuan/{id}/surat', [PersetujuanController::class, 'surat'])
                ->whereNumber('id')
                ->name('persetujuan.surat');
        });

        // PBI-15: Surat Jalan / Pengiriman
        Route::get('/pengiriman', [PengirimanController::class, 'index'])
            ->middleware('role:admin,dinkes,faskes,penyedia')
            ->name('pengiriman.index');

        Route::get('/pengiriman/{id}', [PengirimanController::class, 'show'])
            ->middleware('role:admin,dinkes,faskes,penyedia')
            ->name('pengiriman.show');
    }

    private static function registerCommunicationRoutes(): void
    {
        // PBI-21: Manajemen Pesan Internal / Inbox
        Route::get('/inbox', [InboxController::class, 'index'])->name('inbox.index');
        Route::post('/inbox', [InboxController::class, 'store'])->name('inbox.store');
        Route::put('/inbox/{id}', [InboxController::class, 'update'])->name('inbox.update');
        Route::delete('/inbox/{id}', [InboxController::class, 'destroy'])->name('inbox.destroy');

        // PBI-20: Pengelolaan Papan Pengumuman Info Darurat
        Route::get('/pengumuman', [PengumumanController::class, 'index'])->name('pengumuman.index');

        Route::middleware('role:admin,dinkes')->group(function () {
            Route::post('/pengumuman', [PengumumanController::class, 'store'])->name('pengumuman.store');
            Route::put('/pengumuman/{id}', [PengumumanController::class, 'update'])->name('pengumuman.update');
            Route::delete('/pengumuman/{id}', [PengumumanController::class, 'destroy'])->name('pengumuman.destroy');
        });
    }

    private static function registerInventoryAndArchiveRoutes(): void
    {
        // PBI-06: Pengelolaan Inventaris / Stok Obat Internal
        Route::get('/stok', [StokController::class, 'index'])->name('stok.index');

        Route::middleware('role:faskes,penyedia')->group(function () {
            Route::post('/stok', [StokController::class, 'store'])->name('stok.store');
            Route::put('/stok/{id}', [StokController::class, 'update'])->name('stok.update');
            Route::delete('/stok/{id}', [StokController::class, 'destroy'])->name('stok.destroy');
        });

        // PBI-19: Manajemen Arsip Laporan Dinkes (Briantara Pradhipta)
        Route::middleware('role:admin,dinkes')->group(function () {
            Route::get('/arsip', [ArsipLaporanController::class, 'index'])->name('arsip.index');
            Route::post('/arsip', [ArsipLaporanController::class, 'store'])->name('arsip.store');
            Route::put('/arsip/{id}', [ArsipLaporanController::class, 'update'])->name('arsip.update');
            Route::delete('/arsip/{id}', [ArsipLaporanController::class, 'destroy'])->name('arsip.destroy');
            Route::get('/arsip/{id}/download', [ArsipLaporanController::class, 'download'])->name('arsip.download');
        });
    }
}
