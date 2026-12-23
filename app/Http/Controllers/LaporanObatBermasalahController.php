<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * PBI-18: Antarmuka Web Pelaporan Obat Bermasalah dan Retur (KEL-32).
 */
class LaporanObatBermasalahController extends Controller
{
    public function index(Request $request): View
    {
        return view('laporan-bermasalah.index', [
            'user' => $request->user(),
            'prefillBeritaAcaraId' => $request->query('berita_acara_id'),
        ]);
    }

    public function show(Request $request, int $id): View
    {
        return view('laporan-bermasalah.show', [
            'laporanId' => $id,
            'user' => $request->user(),
        ]);
    }
}
