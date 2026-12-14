<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreArsipLaporanRequest;
use App\Models\ArsipLaporan;
use App\Models\LogAktivitas;
use App\Services\ArsipLaporanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * API Controller untuk Manajemen Arsip Laporan Dinkes (PBI-19 / F20).
 * Tahap 2: Create (Simpan rekap bulanan) dan Read (Lihat daftar & detail arsip).
 */
class ArsipLaporanController extends Controller
{
    public function __construct(
        private readonly ArsipLaporanService $arsipService
    ) {}

    /**
     * GET /api/arsip
     * Menampilkan daftar arsip laporan bulanan Dinkes.
     * Izin: dinkes, admin.
     */
    public function index(Request $request): JsonResponse
    {
        $query = ArsipLaporan::with('user:id,name,role,jabatan');

        if ($request->filled('periode')) {
            $query->periode($request->query('periode'));
        }

        if ($request->filled('search')) {
            $query->search($request->query('search'));
        }

        $arsip = $query->orderByDesc('periode')
            ->latest()
            ->get();

        return response()->json([
            'status'  => 'success',
            'message' => 'Daftar arsip laporan Dinkes berhasil diambil.',
            'data'    => $arsip,
        ]);
    }

    /**
     * POST /api/arsip
     * Menyimpan rekapitulasi laporan bulanan ke database beserta berkas arsipnya.
     * Izin: dinkes, admin.
     */
    public function store(StoreArsipLaporanRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $judul = trim((string) $validated['judul']);
        $periode = $validated['periode'];

        $ringkasan = $this->arsipService->hitungRekapBulanan($periode);

        if ($request->hasFile('file')) {
            $pathFile = $request->file('file')->store('arsip', 'local');
        } else {
            $pathFile = $this->arsipService->generateCsvFile($judul, $periode, $ringkasan);
        }

        $arsip = ArsipLaporan::create([
            'user_id'   => (int) Auth::id(),
            'judul'     => $judul,
            'periode'   => $periode,
            'path_file' => $pathFile,
            'catatan'   => $validated['catatan'] ?? null,
            'ringkasan' => $ringkasan,
        ]);

        LogAktivitas::record(
            'SIMPAN_ARSIP_LAPORAN',
            "Menyimpan arsip laporan bulanan '{$arsip->judul}' untuk periode {$arsip->periode}.",
            'arsip_laporan',
            $arsip->id
        );

        $arsip->load('user:id,name,role,jabatan');

        return response()->json([
            'status'  => 'success',
            'message' => "Arsip laporan \"{$arsip->judul}\" berhasil disimpan.",
            'data'    => $arsip,
        ], 201);
    }

    /**
     * GET /api/arsip/{id}
     * Menampilkan detail satu arsip laporan bulanan.
     * Izin: dinkes, admin.
     */
    public function show(int $id): JsonResponse
    {
        $arsip = ArsipLaporan::with('user:id,name,role,jabatan')->find($id);

        if (! $arsip) {
            return response()->json([
                'status'  => 'error',
                'message' => "Arsip laporan dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Detail arsip laporan berhasil diambil.',
            'data'    => $arsip,
        ]);
    }
}
