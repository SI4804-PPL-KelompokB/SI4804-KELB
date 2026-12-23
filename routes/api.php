<?php

use App\Http\Controllers\Api\ArsipLaporanController;
use App\Http\Controllers\Api\FaskesController;
use App\Http\Controllers\Api\InboxController;
use App\Http\Controllers\Api\KurirController;
use App\Http\Controllers\Api\PegawaiController;
use App\Http\Controllers\Api\PenawaranController;
use App\Http\Controllers\Api\PenawaranItemController;
use App\Http\Controllers\Api\PengirimanController;
use App\Http\Controllers\Api\PengumumanController;
use App\Http\Controllers\Api\PermintaanController;
use App\Http\Controllers\Api\PermintaanItemController;
use App\Http\Controllers\Api\PersetujuanController;
use App\Http\Controllers\Api\RekomendasiController;
use App\Http\Controllers\Api\StokController;
use App\Http\Controllers\Api\UrgensiController;
use App\Http\Controllers\Api\WilayahController;
use App\Http\Controllers\Api\BeritaAcaraController;
use App\Http\Controllers\Api\LaporanObatBermasalahController;
use App\Http\Controllers\Api\LogPengirimanController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — MedStock.id
|--------------------------------------------------------------------------
| Seluruh endpoint di bawah menggunakan session-based authentication (guard web)
| yang telah diaktifkan pada group 'api' di bootstrap/app.php.
| Request yang mengubah state (POST, PUT, DELETE) dari browser wajib menyertakan
| header X-XSRF-TOKEN (CSRF token dari cookie XSRF-TOKEN).
*/

if (! defined('API_ROUTE_ID')) {
    define('API_ROUTE_ID', '/{id}');
    define('API_ROUTE_ITEMS', '/{id}/items');
    define('API_ROUTE_ITEM_DETAIL', '/items/{item_id}');
    define('API_ROLE_ADMIN_DINKES', 'role:admin,dinkes');
    define('API_ROLE_FASKES', 'role:faskes');
    define('API_ROLE_FASKES_PENYEDIA', 'role:faskes,penyedia');
    define('API_ROLE_PENYEDIA_FASKES', 'role:penyedia,faskes');
    define('API_ROLE_ALL', 'role:admin,dinkes,faskes,penyedia');
    define('API_ACTION_INDEX', 'index');
    define('API_ACTION_SHOW', 'show');
    define('API_ACTION_STORE', 'store');
    define('API_ACTION_UPDATE', 'update');
    define('API_ACTION_DESTROY', 'destroy');
}

Route::middleware('auth')->group(function () {
    // =========================================================================
    // PBI-01: Manajemen Data Wilayah / Zona Faskes
    // =========================================================================
    Route::prefix('wilayah')->group(function () {
        Route::get('/', [WilayahController::class, API_ACTION_INDEX]);
        Route::get(API_ROUTE_ID, [WilayahController::class, API_ACTION_SHOW]);

        Route::middleware(API_ROLE_ADMIN_DINKES)->group(function () {
            Route::post('/', [WilayahController::class, API_ACTION_STORE]);
            Route::put(API_ROUTE_ID, [WilayahController::class, API_ACTION_UPDATE]);
            Route::delete(API_ROUTE_ID, [WilayahController::class, API_ACTION_DESTROY]);
        });
    });

    // =========================================================================
    // PBI-02: Manajemen Data Fasilitas Kesehatan
    // =========================================================================
    Route::prefix('faskes')->group(function () {
        Route::get('/', [FaskesController::class, API_ACTION_INDEX]);
        Route::get(API_ROUTE_ID, [FaskesController::class, API_ACTION_SHOW]);

        Route::middleware(API_ROLE_ADMIN_DINKES)->group(function () {
            Route::post('/', [FaskesController::class, API_ACTION_STORE]);
            Route::put(API_ROUTE_ID, [FaskesController::class, API_ACTION_UPDATE]);
            Route::delete(API_ROUTE_ID, [FaskesController::class, API_ACTION_DESTROY]);
        });
    });

    // =========================================================================
    // PBI-03: Pengelolaan Data Pegawai / PIC Faskes
    // =========================================================================
    Route::prefix('pegawai')->group(function () {
        Route::get('/', [PegawaiController::class, API_ACTION_INDEX]);
        Route::get(API_ROUTE_ID, [PegawaiController::class, API_ACTION_SHOW])->whereNumber('id');

        Route::middleware(API_ROLE_ADMIN_DINKES)->group(function () {
            Route::post('/', [PegawaiController::class, API_ACTION_STORE]);
            Route::put(API_ROUTE_ID, [PegawaiController::class, API_ACTION_UPDATE])->whereNumber('id');
            Route::delete(API_ROUTE_ID, [PegawaiController::class, API_ACTION_DESTROY])->whereNumber('id');
            Route::patch(API_ROUTE_ID . '/toggle-status', [PegawaiController::class, 'toggleStatus'])->whereNumber('id');
        });
    });

    // =========================================================================
    // PBI-07 & PBI-08: Permintaan Darurat Faskes & Detail Item Obat
    // =========================================================================
    Route::prefix('permintaan')->group(function () {
        Route::middleware('role:faskes,dinkes,admin')->group(function () {
            Route::get('/', [PermintaanController::class, API_ACTION_INDEX]);
            Route::get(API_ROUTE_ID, [PermintaanController::class, API_ACTION_SHOW]);
            Route::get(API_ROUTE_ITEMS, [PermintaanItemController::class, API_ACTION_INDEX]);
        });

        Route::middleware(API_ROLE_FASKES)->group(function () {
            Route::post('/', [PermintaanController::class, API_ACTION_STORE]);
            Route::put(API_ROUTE_ID, [PermintaanController::class, API_ACTION_UPDATE]);
            Route::delete(API_ROUTE_ID, [PermintaanController::class, API_ACTION_DESTROY]);

            Route::post(API_ROUTE_ITEMS, [PermintaanItemController::class, API_ACTION_STORE]);
            Route::put(API_ROUTE_ITEM_DETAIL, [PermintaanItemController::class, API_ACTION_UPDATE]);
            Route::delete(API_ROUTE_ITEM_DETAIL, [PermintaanItemController::class, API_ACTION_DESTROY]);
        });
    });

    // =========================================================================
    // PBI-09 & PBI-10: Pencatatan Dokumen Penawaran Surplus & Detail Item Obat
    // =========================================================================
    Route::prefix('penawaran')->group(function () {
        Route::middleware('role:faskes,penyedia,dinkes,admin')->group(function () {
            Route::get('/', [PenawaranController::class, API_ACTION_INDEX]);
            Route::get(API_ROUTE_ID, [PenawaranController::class, API_ACTION_SHOW]);
            Route::get(API_ROUTE_ITEMS, [PenawaranItemController::class, API_ACTION_INDEX]);
        });

        Route::middleware(API_ROLE_FASKES_PENYEDIA)->group(function () {
            Route::post('/', [PenawaranController::class, API_ACTION_STORE]);
            Route::put(API_ROUTE_ID, [PenawaranController::class, API_ACTION_UPDATE]);
            Route::delete(API_ROUTE_ID, [PenawaranController::class, API_ACTION_DESTROY]);

            Route::post(API_ROUTE_ITEMS, [PenawaranItemController::class, API_ACTION_STORE]);
            Route::put(API_ROUTE_ITEM_DETAIL, [PenawaranItemController::class, API_ACTION_UPDATE]);
            Route::delete(API_ROUTE_ITEM_DETAIL, [PenawaranItemController::class, API_ACTION_DESTROY]);
        });
    });

    /*
    |--------------------------------------------------------------------------
    | PBI-21: Manajemen Pesan Internal / Inbox Faskes (Briantara Pradhipta)
    |--------------------------------------------------------------------------
    */
    Route::prefix('inbox')->group(function () {
        Route::get('/', [InboxController::class, API_ACTION_INDEX]);
        Route::post('/', [InboxController::class, API_ACTION_STORE]);
        Route::get('/recipients', [InboxController::class, 'recipients']);
        Route::get(API_ROUTE_ID, [InboxController::class, API_ACTION_SHOW]);
        Route::put(API_ROUTE_ID, [InboxController::class, API_ACTION_UPDATE]);
        Route::delete(API_ROUTE_ID, [InboxController::class, API_ACTION_DESTROY]);
    });

    /*
    |--------------------------------------------------------------------------
    | PBI-11: Manajemen Master Tingkat Urgensi
    |--------------------------------------------------------------------------
    */
    Route::prefix('urgensi')->group(function () {
        Route::get('/', [UrgensiController::class, API_ACTION_INDEX]);
        Route::get(API_ROUTE_ID, [UrgensiController::class, API_ACTION_SHOW]);

        Route::middleware(API_ROLE_ADMIN_DINKES)->group(function () {
            Route::post('/', [UrgensiController::class, API_ACTION_STORE]);
            Route::put(API_ROUTE_ID, [UrgensiController::class, API_ACTION_UPDATE]);
            Route::delete(API_ROUTE_ID, [UrgensiController::class, API_ACTION_DESTROY]);
        });
    });

    /*
    |--------------------------------------------------------------------------
    | PBI-12: Rekomendasi & Pencocokan Distribusi Obat
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:admin,dinkes,faskes')->group(function () {
        Route::get('/rekomendasi-distribusi', [RekomendasiController::class, 'rekomendasiDistribusi']);
        Route::get('/permintaan/{id}/rekomendasi', [RekomendasiController::class, 'forPermintaan']);
    });

    Route::prefix('rekomendasi')->group(function () {
        Route::middleware(API_ROLE_ALL)->group(function () {
            Route::get('/', [RekomendasiController::class, API_ACTION_INDEX]);
            Route::get(API_ROUTE_ID, [RekomendasiController::class, API_ACTION_SHOW]);
            Route::patch(API_ROUTE_ID . '/status', [RekomendasiController::class, 'updateStatus']);
        });

        Route::middleware(API_ROLE_ADMIN_DINKES)->group(function () {
            Route::post('/', [RekomendasiController::class, API_ACTION_STORE]);
            Route::put(API_ROUTE_ID, [RekomendasiController::class, API_ACTION_UPDATE]);
            Route::delete(API_ROUTE_ID, [RekomendasiController::class, API_ACTION_DESTROY]);
        });
    });

    /*
    |--------------------------------------------------------------------------
    | PBI-13: Tanggapan / Persetujuan Bantuan (Dzakwan Ahmad Khairy)
    |--------------------------------------------------------------------------
    */
    Route::prefix('persetujuan')->group(function () {
        Route::middleware(API_ROLE_ALL)->group(function () {
            Route::get('/', [PersetujuanController::class, API_ACTION_INDEX]);
            Route::get(API_ROUTE_ID, [PersetujuanController::class, API_ACTION_SHOW]);
        });

        Route::middleware(API_ROLE_FASKES_PENYEDIA)->group(function () {
            Route::post('/', [PersetujuanController::class, API_ACTION_STORE]);
            Route::put(API_ROUTE_ID, [PersetujuanController::class, API_ACTION_UPDATE]);
            Route::delete(API_ROUTE_ID, [PersetujuanController::class, API_ACTION_DESTROY]);
        });
    });

    /*
    |--------------------------------------------------------------------------
    | PBI-14: Data Kendaraan / Kurir Internal (Dzakwan Ahmad Khairy)
    |--------------------------------------------------------------------------
    */
    Route::prefix('kurir')->group(function () {
        Route::middleware(API_ROLE_ALL)->group(function () {
            Route::get('/', [KurirController::class, API_ACTION_INDEX]);
            Route::get(API_ROUTE_ID, [KurirController::class, API_ACTION_SHOW]);
        });

        Route::middleware(API_ROLE_PENYEDIA_FASKES)->group(function () {
            Route::post('/', [KurirController::class, API_ACTION_STORE]);
            Route::put(API_ROUTE_ID, [KurirController::class, API_ACTION_UPDATE]);
            Route::delete(API_ROUTE_ID, [KurirController::class, API_ACTION_DESTROY]);
        });
    });

    /*
    |--------------------------------------------------------------------------
    | PBI-15: Surat Jalan / Pengiriman (Dzakwan Ahmad Khairy)
    |--------------------------------------------------------------------------
    */
    Route::prefix('pengiriman')->group(function () {
        Route::middleware(API_ROLE_ALL)->group(function () {
            Route::get('/', [PengirimanController::class, API_ACTION_INDEX]);
            Route::get(API_ROUTE_ID, [PengirimanController::class, API_ACTION_SHOW]);
            Route::patch(API_ROUTE_ID . '/terima', [PengirimanController::class, 'confirmReceipt']);
        });

        Route::middleware(API_ROLE_PENYEDIA_FASKES)->group(function () {
            Route::post('/', [PengirimanController::class, API_ACTION_STORE]);
            Route::put(API_ROUTE_ID, [PengirimanController::class, API_ACTION_UPDATE]);
            Route::delete(API_ROUTE_ID, [PengirimanController::class, API_ACTION_DESTROY]);
        });
    });

    /*
    |--------------------------------------------------------------------------
    | PBI-20: Pengelolaan Papan Pengumuman Info Darurat (Briantara Pradhipta)
    |--------------------------------------------------------------------------
    | READ  → semua role yang terautentikasi (informasi krisis stok untuk faskes/penyedia)
    | WRITE → hanya admin dan dinkes (F21)
    */
    Route::prefix('pengumuman')->group(function () {
        Route::get('/', [PengumumanController::class, API_ACTION_INDEX]);
        Route::get(API_ROUTE_ID, [PengumumanController::class, API_ACTION_SHOW]);

        Route::middleware(API_ROLE_ADMIN_DINKES)->group(function () {
            Route::post('/', [PengumumanController::class, API_ACTION_STORE]);
            Route::put(API_ROUTE_ID, [PengumumanController::class, API_ACTION_UPDATE]);
            Route::delete(API_ROUTE_ID, [PengumumanController::class, API_ACTION_DESTROY]);
        });
    });

    /*
    |--------------------------------------------------------------------------
    | PBI-16 Log Status Pengiriman (Tracking)
    |--------------------------------------------------------------------------
    */
    Route::prefix('log-pengiriman')->group(function () {
        Route::middleware(API_ROLE_ALL)->group(function () {
            Route::get('/', [LogPengirimanController::class, API_ACTION_INDEX]);
            Route::get(API_ROUTE_ID, [LogPengirimanController::class, API_ACTION_SHOW]);
        });

        Route::middleware(API_ROLE_FASKES_PENYEDIA)->group(function () {
            Route::post('/', [LogPengirimanController::class, API_ACTION_STORE]);
            Route::put(API_ROUTE_ID, [LogPengirimanController::class, API_ACTION_UPDATE]);
            Route::delete(API_ROUTE_ID, [LogPengirimanController::class, API_ACTION_DESTROY]);
        });
    });

    /*
    |--------------------------------------------------------------------------
    | PBI-17: Berita Acara Penerimaan Obat (KEL-31)
    |--------------------------------------------------------------------------
    */
    Route::prefix('berita-acara')->group(function () {
        Route::middleware(API_ROLE_ALL)->group(function () {
            Route::get('/', [BeritaAcaraController::class, API_ACTION_INDEX]);
            Route::get('/pengiriman/{pengiriman_id}', [BeritaAcaraController::class, 'byPengiriman'])
                ->whereNumber('pengiriman_id');
            Route::get(API_ROUTE_ID, [BeritaAcaraController::class, API_ACTION_SHOW])
                ->whereNumber('id');
            Route::get(API_ROUTE_ID . '/lampiran', [BeritaAcaraController::class, 'lampiran'])
                ->whereNumber('id');
        });

        Route::middleware(API_ROLE_FASKES)->group(function () {
            Route::post('/', [BeritaAcaraController::class, API_ACTION_STORE]);
            Route::put(API_ROUTE_ID, [BeritaAcaraController::class, API_ACTION_UPDATE])
                ->whereNumber('id');
            Route::patch(API_ROUTE_ID . '/finalkan', [BeritaAcaraController::class, 'finalkan'])
                ->whereNumber('id');
            Route::delete(API_ROUTE_ID, [BeritaAcaraController::class, API_ACTION_DESTROY])
                ->whereNumber('id');
        });
    });

    /*
    |--------------------------------------------------------------------------
    | PBI-18: Pelaporan Obat Bermasalah dan Retur (KEL-32)
    |--------------------------------------------------------------------------
    */
    Route::prefix('laporan-obat-bermasalah')->group(function () {
        Route::middleware(API_ROLE_ALL)->group(function () {
            Route::get('/', [LaporanObatBermasalahController::class, API_ACTION_INDEX]);
            Route::get('/berita-acara-siap', [LaporanObatBermasalahController::class, 'beritaAcaraSiap']);
            Route::get(API_ROUTE_ID, [LaporanObatBermasalahController::class, API_ACTION_SHOW])
                ->whereNumber('id');
            Route::get(API_ROUTE_ID . '/foto', [LaporanObatBermasalahController::class, 'foto'])
                ->whereNumber('id');
        });

        Route::middleware(API_ROLE_FASKES)->group(function () {
            Route::post('/', [LaporanObatBermasalahController::class, API_ACTION_STORE]);
            Route::put(API_ROUTE_ID, [LaporanObatBermasalahController::class, API_ACTION_UPDATE])
                ->whereNumber('id');
            Route::delete(API_ROUTE_ID, [LaporanObatBermasalahController::class, API_ACTION_DESTROY])
                ->whereNumber('id');
        });

        Route::middleware('role:penyedia,dinkes,admin')->group(function () {
            Route::patch(API_ROUTE_ID . '/tanggapi', [LaporanObatBermasalahController::class, 'tanggapi'])
                ->whereNumber('id');
        });
    });

    /*
    |--------------------------------------------------------------------------
    | PBI-06: Pengelolaan Inventaris / Stok Obat Internal (F7)
    |--------------------------------------------------------------------------
    | READ  → semua role yang terautentikasi (faskes & penyedia milik sendiri; admin/dinkes semua)
    | WRITE → faskes dan penyedia
    */
    Route::prefix('stok')->group(function () {
        Route::get('/', [StokController::class, API_ACTION_INDEX]);
        Route::get(API_ROUTE_ID, [StokController::class, API_ACTION_SHOW]);

        Route::middleware(API_ROLE_FASKES_PENYEDIA)->group(function () {
            Route::post('/', [StokController::class, API_ACTION_STORE]);
            Route::put(API_ROUTE_ID, [StokController::class, API_ACTION_UPDATE]);
            Route::delete(API_ROUTE_ID, [StokController::class, API_ACTION_DESTROY]);
        });
    });

    /*
    |--------------------------------------------------------------------------
    | PBI-19: Manajemen Arsip Laporan Dinkes (Briantara Pradhipta)
    |--------------------------------------------------------------------------
    | Sesuai F20: hanya dinkes dan admin yang dapat mengelola arsip laporan.
    */
    Route::prefix('arsip')->middleware(API_ROLE_ADMIN_DINKES)->group(function () {
        Route::get('/', [ArsipLaporanController::class, API_ACTION_INDEX]);
        Route::post('/', [ArsipLaporanController::class, API_ACTION_STORE]);
        Route::get(API_ROUTE_ID, [ArsipLaporanController::class, API_ACTION_SHOW]);
        Route::put(API_ROUTE_ID, [ArsipLaporanController::class, API_ACTION_UPDATE]);
        Route::delete(API_ROUTE_ID, [ArsipLaporanController::class, API_ACTION_DESTROY]);
    });
});