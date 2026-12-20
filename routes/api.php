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

Route::middleware('auth')->group(function () {
    // =========================================================================
    // PBI-01: Manajemen Data Wilayah / Zona Faskes
    // =========================================================================
    Route::get('/wilayah', [WilayahController::class, 'index']);
    Route::get('/wilayah/{id}', [WilayahController::class, 'show']);

    Route::middleware('role:admin,dinkes')->group(function () {
        Route::post('/wilayah', [WilayahController::class, 'store']);
        Route::put('/wilayah/{id}', [WilayahController::class, 'update']);
        Route::delete('/wilayah/{id}', [WilayahController::class, 'destroy']);
    });

    // =========================================================================
    // PBI-02: Manajemen Data Fasilitas Kesehatan
    // =========================================================================
    Route::get('/faskes', [FaskesController::class, 'index']);
    Route::get('/faskes/{id}', [FaskesController::class, 'show']);

    Route::middleware('role:admin,dinkes')->group(function () {
        Route::post('/faskes', [FaskesController::class, 'store']);
        Route::put('/faskes/{id}', [FaskesController::class, 'update']);
        Route::delete('/faskes/{id}', [FaskesController::class, 'destroy']);
    });

    // =========================================================================
    // PBI-03: Pengelolaan Data Pegawai / PIC Faskes
    // =========================================================================
    Route::get('/pegawai', [PegawaiController::class, 'index']);
    Route::get('/pegawai/{id}', [PegawaiController::class, 'show'])->whereNumber('id');

    Route::middleware('role:admin,dinkes')->group(function () {
        Route::post('/pegawai', [PegawaiController::class, 'store']);
        Route::put('/pegawai/{id}', [PegawaiController::class, 'update'])->whereNumber('id');
        Route::delete('/pegawai/{id}', [PegawaiController::class, 'destroy'])->whereNumber('id');
        Route::patch('/pegawai/{id}/toggle-status', [PegawaiController::class, 'toggleStatus'])->whereNumber('id');
    });

    // =========================================================================
    // PBI-07 & PBI-08: Permintaan Darurat Faskes & Detail Item Obat
    // =========================================================================
    Route::middleware('role:faskes,dinkes,admin')->group(function () {
        Route::get('/permintaan', [PermintaanController::class, 'index']);
        Route::get('/permintaan/{id}', [PermintaanController::class, 'show']);
        Route::get('/permintaan/{id}/items', [PermintaanItemController::class, 'index']);
    });

    Route::middleware('role:faskes')->group(function () {
        Route::post('/permintaan', [PermintaanController::class, 'store']);
        Route::put('/permintaan/{id}', [PermintaanController::class, 'update']);
        Route::delete('/permintaan/{id}', [PermintaanController::class, 'destroy']);

        Route::post('/permintaan/{id}/items', [PermintaanItemController::class, 'store']);
        Route::put('/permintaan/items/{item_id}', [PermintaanItemController::class, 'update']);
        Route::delete('/permintaan/items/{item_id}', [PermintaanItemController::class, 'destroy']);
    });

    // =========================================================================
    // PBI-09: Pencatatan Dokumen Penawaran Surplus
    // =========================================================================
    Route::middleware('role:faskes,penyedia,dinkes,admin')->group(function () {
        Route::get('/penawaran', [PenawaranController::class, 'index']);
        Route::get('/penawaran/{id}', [PenawaranController::class, 'show']);
    });

    Route::middleware('role:faskes,penyedia')->group(function () {
        Route::post('/penawaran', [PenawaranController::class, 'store']);
        Route::put('/penawaran/{id}', [PenawaranController::class, 'update']);
        Route::delete('/penawaran/{id}', [PenawaranController::class, 'destroy']);
    });

    // =========================================================================
    // PBI-10: Pengelolaan Detail Item Obat Surplus
    // =========================================================================
    Route::middleware('role:faskes,penyedia,dinkes,admin')->group(function () {
        Route::get('/penawaran/{id}/items', [PenawaranItemController::class, 'index']);
    });

    Route::middleware('role:faskes,penyedia')->group(function () {
        Route::post('/penawaran/{id}/items', [PenawaranItemController::class, 'store']);
        Route::put('/penawaran/items/{item_id}', [PenawaranItemController::class, 'update']);
        Route::delete('/penawaran/items/{item_id}', [PenawaranItemController::class, 'destroy']);
    });
});

/*
|--------------------------------------------------------------------------
| PBI-21: Manajemen Pesan Internal / Inbox Faskes (Briantara Pradhipta)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::get('/inbox', [InboxController::class, 'index']);
    Route::post('/inbox', [InboxController::class, 'store']);
    Route::get('/inbox/recipients', [InboxController::class, 'recipients']);
    Route::get('/inbox/{id}', [InboxController::class, 'show']);
    Route::put('/inbox/{id}', [InboxController::class, 'update']);
    Route::delete('/inbox/{id}', [InboxController::class, 'destroy']);
});

/*
|--------------------------------------------------------------------------
| PBI-11: Manajemen Master Tingkat Urgensi
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::get('/urgensi', [UrgensiController::class, 'index']);
    Route::get('/urgensi/{id}', [UrgensiController::class, 'show']);

    Route::middleware('role:admin,dinkes')->group(function () {
        Route::post('/urgensi', [UrgensiController::class, 'store']);
        Route::put('/urgensi/{id}', [UrgensiController::class, 'update']);
        Route::delete('/urgensi/{id}', [UrgensiController::class, 'destroy']);
    });
});

/*
|--------------------------------------------------------------------------
| PBI-12: Rekomendasi & Pencocokan Distribusi Obat
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::middleware('role:admin,dinkes,faskes')->group(function () {
        Route::get('/rekomendasi-distribusi', [RekomendasiController::class, 'rekomendasiDistribusi']);
        Route::get('/permintaan/{id}/rekomendasi', [RekomendasiController::class, 'forPermintaan']);
    });

    Route::middleware('role:admin,dinkes,faskes,penyedia')->group(function () {
        Route::get('/rekomendasi', [RekomendasiController::class, 'index']);
        Route::get('/rekomendasi/{id}', [RekomendasiController::class, 'show']);
        Route::patch('/rekomendasi/{id}/status', [RekomendasiController::class, 'updateStatus']);
    });

    Route::middleware('role:admin,dinkes')->group(function () {
        Route::post('/rekomendasi', [RekomendasiController::class, 'store']);
        Route::put('/rekomendasi/{id}', [RekomendasiController::class, 'update']);
        Route::delete('/rekomendasi/{id}', [RekomendasiController::class, 'destroy']);
    });
});

/*
|--------------------------------------------------------------------------
| PBI-13: Tanggapan / Persetujuan Bantuan (Dzakwan Ahmad Khairy)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::middleware('role:admin,dinkes,faskes,penyedia')->group(function () {
        Route::get('/persetujuan', [PersetujuanController::class, 'index']);
        Route::get('/persetujuan/{id}', [PersetujuanController::class, 'show']);
    });

    Route::middleware('role:faskes,penyedia')->group(function () {
        Route::post('/persetujuan', [PersetujuanController::class, 'store']);
        Route::put('/persetujuan/{id}', [PersetujuanController::class, 'update']);
        Route::delete('/persetujuan/{id}', [PersetujuanController::class, 'destroy']);
    });
});

/*
|--------------------------------------------------------------------------
| PBI-14: Data Kendaraan / Kurir Internal (Dzakwan Ahmad Khairy)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::middleware('role:admin,dinkes,faskes,penyedia')->group(function () {
        Route::get('/kurir', [KurirController::class, 'index']);
        Route::get('/kurir/{id}', [KurirController::class, 'show']);
    });

    Route::middleware('role:penyedia,faskes')->group(function () {
        Route::post('/kurir', [KurirController::class, 'store']);
        Route::put('/kurir/{id}', [KurirController::class, 'update']);
        Route::delete('/kurir/{id}', [KurirController::class, 'destroy']);
    });
});

/*
|--------------------------------------------------------------------------
| PBI-15: Surat Jalan / Pengiriman (Dzakwan Ahmad Khairy)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::middleware('role:admin,dinkes,faskes,penyedia')->group(function () {
        Route::get('/pengiriman', [PengirimanController::class, 'index']);
        Route::get('/pengiriman/{id}', [PengirimanController::class, 'show']);
        Route::patch('/pengiriman/{id}/terima', [PengirimanController::class, 'confirmReceipt']);
    });

    Route::middleware('role:penyedia,faskes')->group(function () {
        Route::post('/pengiriman', [PengirimanController::class, 'store']);
        Route::put('/pengiriman/{id}', [PengirimanController::class, 'update']);
        Route::delete('/pengiriman/{id}', [PengirimanController::class, 'destroy']);
    });
});

/*
|--------------------------------------------------------------------------
| PBI-20: Pengelolaan Papan Pengumuman Info Darurat (Briantara Pradhipta)
|--------------------------------------------------------------------------
| READ  → semua role yang terautentikasi (informasi krisis stok untuk faskes/penyedia)
| WRITE → hanya admin dan dinkes (F21)
*/
Route::middleware('auth')->group(function () {
    Route::get('/pengumuman', [PengumumanController::class, 'index']);
    Route::get('/pengumuman/{id}', [PengumumanController::class, 'show']);

    Route::middleware('role:admin,dinkes')->group(function () {
        Route::post('/pengumuman', [PengumumanController::class, 'store']);
        Route::put('/pengumuman/{id}', [PengumumanController::class, 'update']);
        Route::delete('/pengumuman/{id}', [PengumumanController::class, 'destroy']);
    });
});

/*
|--------------------------------------------------------------------------
| PBI-16 Log Status Pengiriman (Tracking)
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {
    Route::middleware('role:admin,dinkes,faskes,penyedia')->group(function () {
        Route::get('/log-pengiriman', [LogPengirimanController::class, 'index']);
        Route::get('/log-pengiriman/{id}', [LogPengirimanController::class, 'show']);
    });

    Route::middleware('role:faskes,penyedia')->group(function () {
        Route::post('/log-pengiriman', [LogPengirimanController::class, 'store']);
        Route::put('/log-pengiriman/{id}', [LogPengirimanController::class, 'update']);
        Route::delete('/log-pengiriman/{id}', [LogPengirimanController::class, 'destroy']);
    });
});

/*
|--------------------------------------------------------------------------
| PBI-17: Berita Acara Penerimaan Obat (KEL-31)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::middleware('role:admin,dinkes,faskes,penyedia')->group(function () {
        Route::get('/berita-acara', [BeritaAcaraController::class, 'index']);
        Route::get('/berita-acara/pengiriman/{pengiriman_id}', [BeritaAcaraController::class, 'byPengiriman'])
            ->whereNumber('pengiriman_id');
        Route::get('/berita-acara/{id}', [BeritaAcaraController::class, 'show'])
            ->whereNumber('id');
        Route::get('/berita-acara/{id}/lampiran', [BeritaAcaraController::class, 'lampiran'])
            ->whereNumber('id');
    });

    Route::middleware('role:faskes')->group(function () {
        Route::post('/berita-acara', [BeritaAcaraController::class, 'store']);
        Route::put('/berita-acara/{id}', [BeritaAcaraController::class, 'update'])
            ->whereNumber('id');
        Route::patch('/berita-acara/{id}/finalkan', [BeritaAcaraController::class, 'finalkan'])
            ->whereNumber('id');
        Route::delete('/berita-acara/{id}', [BeritaAcaraController::class, 'destroy'])
            ->whereNumber('id');
    });
});

/*
|--------------------------------------------------------------------------
| PBI-18: Pelaporan Obat Bermasalah dan Retur (KEL-32)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::middleware('role:admin,dinkes,faskes,penyedia')->group(function () {
        Route::get('/laporan-obat-bermasalah', [LaporanObatBermasalahController::class, 'index']);
        Route::get('/laporan-obat-bermasalah/berita-acara-siap', [LaporanObatBermasalahController::class, 'beritaAcaraSiap']);
        Route::get('/laporan-obat-bermasalah/{id}', [LaporanObatBermasalahController::class, 'show'])
            ->whereNumber('id');
        Route::get('/laporan-obat-bermasalah/{id}/foto', [LaporanObatBermasalahController::class, 'foto'])
            ->whereNumber('id');
    });

    Route::middleware('role:faskes')->group(function () {
        Route::post('/laporan-obat-bermasalah', [LaporanObatBermasalahController::class, 'store']);
        Route::put('/laporan-obat-bermasalah/{id}', [LaporanObatBermasalahController::class, 'update'])
            ->whereNumber('id');
        Route::delete('/laporan-obat-bermasalah/{id}', [LaporanObatBermasalahController::class, 'destroy'])
            ->whereNumber('id');
    });

    Route::middleware('role:penyedia,dinkes,admin')->group(function () {
        Route::patch('/laporan-obat-bermasalah/{id}/tanggapi', [LaporanObatBermasalahController::class, 'tanggapi'])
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
Route::middleware('auth')->group(function () {
    Route::get('/stok', [StokController::class, 'index']);
    Route::get('/stok/{id}', [StokController::class, 'show']);

    Route::middleware('role:faskes,penyedia')->group(function () {
        Route::post('/stok', [StokController::class, 'store']);
        Route::put('/stok/{id}', [StokController::class, 'update']);
        Route::delete('/stok/{id}', [StokController::class, 'destroy']);
    });
});

/*
|--------------------------------------------------------------------------
| PBI-19: Manajemen Arsip Laporan Dinkes (Briantara Pradhipta)
|--------------------------------------------------------------------------
| Sesuai F20: hanya dinkes dan admin yang dapat mengelola arsip laporan.
*/
Route::middleware(['auth', 'role:admin,dinkes'])->group(function () {
    Route::get('/arsip', [ArsipLaporanController::class, 'index']);
    Route::post('/arsip', [ArsipLaporanController::class, 'store']);
    Route::get('/arsip/{id}', [ArsipLaporanController::class, 'show']);
    Route::put('/arsip/{id}', [ArsipLaporanController::class, 'update']);
    Route::delete('/arsip/{id}', [ArsipLaporanController::class, 'destroy']);
});