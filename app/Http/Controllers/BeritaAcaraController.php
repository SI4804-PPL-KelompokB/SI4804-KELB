<?php

namespace App\Http\Controllers;

use App\Models\BeritaAcaraPenerimaan;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * PBI-17: Antarmuka Web halaman Berita Acara Penerimaan Obat (KEL-31).
 *
 * Halaman dirender di sini; data dan seluruh otorisasi ditangani oleh
 * /api/berita-acara (App\Http\Controllers\Api\BeritaAcaraController),
 * mengikuti pola PBI-16 (TrackingController).
 */
class BeritaAcaraController extends Controller
{
    public function index(Request $request): View
    {
        return view('berita-acara.index', [
            'user' => $request->user(),
        ]);
    }

    public function pengiriman(Request $request, int $pengiriman_id): View
    {
        return view('berita-acara.manage', [
            'pengirimanId' => $pengiriman_id,
            'user' => $request->user(),
        ]);
    }

    public function show(Request $request, int $id): View
    {
        $bap = BeritaAcaraPenerimaan::findOrFail($id);

        return view('berita-acara.manage', [
            'pengirimanId' => $bap->pengiriman_id,
            'user' => $request->user(),
        ]);
    }
}
