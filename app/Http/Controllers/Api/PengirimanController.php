<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePengirimanRequest;
use App\Http\Requests\UpdatePengirimanRequest;
use App\Services\PengirimanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API Controller untuk Surat Jalan / Pengiriman Obat Darurat (PBI-15 / F16).
 */
class PengirimanController extends Controller
{
    public function __construct(
        private readonly PengirimanService $pengirimanService,
    ) {}

    /**
     * GET /api/pengiriman
     * Menampilkan daftar surat jalan pengiriman.
     */
    public function index(Request $request): JsonResponse
    {
        $result = $this->pengirimanService->list(
            $request->user(),
            $request->query('status'),
            $request->query('search')
        );

        return $this->respond($result);
    }

    /**
     * POST /api/pengiriman
     * Menerbitkan surat jalan pengiriman berdasarkan persetujuan bantuan yang disetujui.
     */
    public function store(StorePengirimanRequest $request): JsonResponse
    {
        $result = $this->pengirimanService->create(
            $request->user(),
            $request->validated()
        );

        return $this->respond($result);
    }

    /**
     * GET /api/pengiriman/{id}
     * Menampilkan detail surat jalan pengiriman.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        return $this->respond($this->pengirimanService->show($request->user(), $id));
    }

    /**
     * PUT /api/pengiriman/{id}
     * Mengedit instruksi pengiriman (serta kurir/estimasi/status bila masih aktif).
     */
    public function update(UpdatePengirimanRequest $request, int $id): JsonResponse
    {
        $result = $this->pengirimanService->update(
            $request->user(),
            $id,
            $request->validated()
        );

        return $this->respond($result);
    }

    /**
     * DELETE /api/pengiriman/{id}
     * Menghapus surat jalan pengiriman jika barang belum diterima.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        return $this->respond($this->pengirimanService->delete($request->user(), $id));
    }

    /**
     * PATCH /api/pengiriman/{id}/terima
     * Konfirmasi penerimaan obat darurat oleh faskes peminta (atau Dinkes/Admin).
     */
    public function confirmReceipt(Request $request, int $id): JsonResponse
    {
        return $this->respond($this->pengirimanService->confirmReceipt($request->user(), $id));
    }

    private function respond(array $result): JsonResponse
    {
        $payload = [
            'status' => $result['status'],
            'message' => $result['message'],
        ];

        if (array_key_exists('data', $result)) {
            $payload['data'] = $result['data'];
        }

        return response()->json($payload, $result['code']);
    }
}
