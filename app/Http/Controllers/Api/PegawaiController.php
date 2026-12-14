<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePegawaiRequest;
use App\Http\Requests\UpdatePegawaiRequest;
use App\Http\Resources\PegawaiCollection;
use App\Http\Resources\PegawaiResource;
use App\Models\PicFaskes;
use App\Services\PegawaiService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PegawaiController extends Controller
{
    public function __construct(
        private readonly PegawaiService $pegawaiService
    ) {
    }

    public function index(Request $request): PegawaiCollection
    {
        Gate::authorize('viewAny', PicFaskes::class);

        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        $pegawai = $this->pegawaiService
            ->filteredQuery($request->user(), $request->only(['q', 'search', 'faskes_id', 'role', 'status']))
            ->paginate($perPage)
            ->withQueryString();

        return new PegawaiCollection($pegawai);
    }

    public function store(StorePegawaiRequest $request): JsonResponse
    {
        $pic = $this->pegawaiService->create($request->validated(), $request->user());

        return response()->json([
            'status'  => 'success',
            'message' => "Pegawai / PIC \"{$pic->nama_lengkap}\" berhasil ditambahkan.",
            'data'    => new PegawaiResource($pic),
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        Gate::authorize('viewAny', PicFaskes::class);

        $pic = PicFaskes::with(['user', 'faskes.wilayah'])->find($id);

        if (! $pic) {
            return $this->notFoundResponse($id);
        }

        Gate::authorize('view', $pic);

        return response()->json([
            'status'  => 'success',
            'message' => 'Detail pegawai / PIC faskes berhasil diambil.',
            'data'    => new PegawaiResource($pic),
        ]);
    }

    public function update(UpdatePegawaiRequest $request, int $id): JsonResponse
    {
        $pic = PicFaskes::with('user')->find($id);

        if (! $pic) {
            return $this->notFoundResponse($id);
        }

        try {
            $updated = $this->pegawaiService->update($pic, $request->validated(), $request->user());
        } catch (DomainException $e) {
            return $this->unprocessableResponse($e->getMessage());
        }

        return response()->json([
            'status'  => 'success',
            'message' => "Data pegawai / PIC \"{$updated->nama_lengkap}\" berhasil diperbarui.",
            'data'    => new PegawaiResource($updated),
        ]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $pic = PicFaskes::with('user')->find($id);

        if (! $pic) {
            return $this->notFoundResponse($id);
        }

        Gate::authorize('delete', $pic);

        $nama = $pic->nama_lengkap;

        try {
            $this->pegawaiService->delete($pic, $request->user());
        } catch (DomainException $e) {
            return $this->unprocessableResponse($e->getMessage());
        }

        return response()->json([
            'status'  => 'success',
            'message' => "Data pegawai / PIC \"{$nama}\" berhasil dihapus.",
            'data'    => null,
        ]);
    }

    public function toggleStatus(Request $request, int $id): JsonResponse
    {
        $pic = PicFaskes::with('user')->find($id);

        if (! $pic) {
            return $this->notFoundResponse($id);
        }

        Gate::authorize('toggleStatus', $pic);

        try {
            $updated = $this->pegawaiService->toggleStatus($pic, $request->user());
        } catch (DomainException $e) {
            return $this->unprocessableResponse($e->getMessage());
        }

        $statusLabel = $updated->status_aktif ? 'diaktifkan' : 'dinonaktifkan';

        return response()->json([
            'status'  => 'success',
            'message' => "Akun PIC \"{$updated->nama_lengkap}\" berhasil {$statusLabel}.",
            'data'    => new PegawaiResource($updated),
        ]);
    }

    private function notFoundResponse(int $id): JsonResponse
    {
        return response()->json([
            'status'  => 'error',
            'message' => "Data pegawai / PIC faskes dengan ID {$id} tidak ditemukan.",
        ], 404);
    }

    private function unprocessableResponse(string $message): JsonResponse
    {
        return response()->json([
            'status'  => 'error',
            'message' => $message,
        ], 422);
    }
}
