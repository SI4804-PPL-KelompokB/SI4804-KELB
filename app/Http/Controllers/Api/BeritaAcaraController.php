<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBeritaAcaraRequest;
use App\Http\Requests\UpdateBeritaAcaraRequest;
use App\Models\BeritaAcaraPenerimaan;
use App\Services\BeritaAcaraAccessService;
use App\Services\BeritaAcaraPresenter;
use App\Services\BeritaAcaraService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * PBI-17: CRUD Berita Acara Penerimaan Obat (KEL-31).
 */
class BeritaAcaraController extends Controller
{
    public function __construct(
        private readonly BeritaAcaraService $service,
        private readonly BeritaAcaraAccessService $access,
        private readonly BeritaAcaraPresenter $presenter
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $records = $this->service->listForUser($request, $user);

        return response()->json([
            'status' => 'success',
            'data' => $records->map(fn (BeritaAcaraPenerimaan $bap) => $this->presenter->format($bap, $user))->values(),
        ]);
    }

    public function byPengiriman(Request $request, int $pengirimanId): JsonResponse
    {
        $user = $request->user();
        $pengiriman = $this->service->findPengirimanAuthorized($pengirimanId, $user);
        $bap = $pengiriman->beritaAcara;
        $sudahDiterima = $this->access->sudahDiterima($pengiriman);
        $bolehKelola = $this->access->bolehMengelola($pengiriman, $user);

        return response()->json([
            'status' => 'success',
            'data' => [
                'pengiriman_id' => $pengiriman->id,
                'info' => $this->presenter->infoPengiriman($pengiriman),
                'barang_diterima' => $sudahDiterima,
                'default_items' => $this->presenter->defaultItems($pengiriman),
                'berita_acara' => $bap ? $this->presenter->format($bap, $user) : null,
                'izin' => [
                    'boleh_buat' => $bolehKelola && $sudahDiterima && $bap === null,
                    'boleh_ubah' => $bolehKelola && $bap !== null && $bap->isDraft(),
                    'boleh_finalkan' => $bolehKelola && $bap !== null && $bap->isDraft(),
                    'boleh_hapus' => $bolehKelola && $bap !== null && $bap->isDraft(),
                ],
            ],
        ]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $bap = $this->service->findAuthorized($id, $user);

        return response()->json([
            'status' => 'success',
            'data' => $this->presenter->format($bap, $user),
        ]);
    }

    public function lampiran(Request $request, int $id): StreamedResponse|JsonResponse
    {
        $bap = $this->service->findAuthorized($id, $request->user());

        if (! $bap->lampiran_path || ! Storage::disk('local')->exists($bap->lampiran_path)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Lampiran berita acara tidak ditemukan.',
            ], 404);
        }

        $namaFile = $bap->lampiran_nama ?: basename($bap->lampiran_path);

        return $request->boolean('download')
            ? Storage::disk('local')->download($bap->lampiran_path, $namaFile)
            : Storage::disk('local')->response($bap->lampiran_path, $namaFile);
    }

    public function store(StoreBeritaAcaraRequest $request): JsonResponse
    {
        $user = $request->user();
        $bap = $this->service->createDraft($request->validated(), $request->file('lampiran'), $user);

        return response()->json([
            'status' => 'success',
            'message' => 'Draft berita acara penerimaan berhasil dibuat.',
            'data' => $this->presenter->format($bap, $user),
        ], 201);
    }

    public function update(UpdateBeritaAcaraRequest $request, int $id): JsonResponse
    {
        $user = $request->user();
        $bap = $this->service->updateDraft(
            $id,
            $request->validated(),
            $request->file('lampiran'),
            $request->boolean('hapus_lampiran'),
            $user
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Draft berita acara penerimaan berhasil diperbarui.',
            'data' => $this->presenter->format($bap, $user),
        ]);
    }

    public function finalkan(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $bap = $this->service->finalize($id, $user);

        return response()->json([
            'status' => 'success',
            'message' => 'Berita acara penerimaan berhasil difinalkan dan data sekarang terkunci.',
            'data' => $this->presenter->format($bap, $user),
        ]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $this->service->deleteDraft($id, $request->user());

        return response()->json([
            'status' => 'success',
            'message' => 'Draft berita acara penerimaan berhasil dihapus.',
        ]);
    }
}
