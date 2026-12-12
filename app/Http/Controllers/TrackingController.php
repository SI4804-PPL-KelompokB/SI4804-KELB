<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * PBI-16: Antarmuka Web halaman pelacakan pengiriman.
 *
 * Halaman hanya dirender di sini; data timeline dan seluruh otorisasi
 * ditangani oleh /api/log-pengiriman (LogPengirimanController), sama seperti
 * pola PBI-07 (halaman via web.php, operasi data via /api).
 */
class TrackingController extends Controller
{
    public function show(Request $request, int $pengiriman_id): View
    {
        return view('tracking.show', [
            'pengirimanId' => $pengiriman_id,
            'user' => $request->user(),
        ]);
    }
}
