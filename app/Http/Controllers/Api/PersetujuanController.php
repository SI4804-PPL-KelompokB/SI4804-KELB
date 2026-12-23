<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePersetujuanRequest;
use App\Http\Requests\UpdatePersetujuanRequest;
use App\Models\LogAktivitas;
use App\Models\Permintaan;
use App\Models\Persetujuan;
use App\Models\Rekomendasi;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * API Controller untuk Tanggapan / Persetujuan Bantuan Penyedia (PBI-13 / F14).
 */
class PersetujuanController extends Controller
{
    private const API_RELATIONS = [
        'rekomendasi.permintaan.faskes.wilayah',
        'rekomendasi.permintaan.urgensi',
        'rekomendasi.permintaan.items',
        'rekomendasi.penyediaFaskes.wilayah',
        'rekomendasi.penawaranItem.obat',
        'rekomendasi.penawaranItem.stok',
        'user:id,name,role',
        'pengiriman:id,persetujuan_id,kurir_id,no_surat_jalan,status,tgl_kirim',
    ];

    /**
     * GET /api/persetujuan
     * Menampilkan riwayat tanggapan/persetujuan bantuan.
     */
    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($guardError = $this->guardActiveAccount($user)) {
            return $guardError;
        }

        $query = Persetujuan::with(self::API_RELATIONS)->latest();

        if ($user->hasRole('penyedia')) {
            $faskesId = $user->faskes_id;
            $query->whereHas('rekomendasi', function ($q) use ($faskesId) {
                $q->where('penyedia_faskes_id', $faskesId);
            });
        } elseif ($user->hasRole('faskes')) {
            $faskesId = $user->faskes_id;
            $query->whereHas('rekomendasi', function ($q) use ($faskesId) {
                $q->where('penyedia_faskes_id', $faskesId)
                    ->orWhereHas('permintaan', fn ($pq) => $pq->where('faskes_id', $faskesId));
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        if ($request->filled('rekomendasi_id')) {
            $query->where('rekomendasi_id', (int) $request->query('rekomendasi_id'));
        }

        if ($request->filled('search')) {
            $search = '%' . trim((string) $request->query('search')) . '%';
            $query->where(function ($q) use ($search) {
                $q->where('catatan', 'like', $search)
                    ->orWhereHas('rekomendasi.penyediaFaskes', fn ($fq) => $fq->where('nama_faskes', 'like', $search))
                    ->orWhereHas('rekomendasi.permintaan.faskes', fn ($fq) => $fq->where('nama_faskes', 'like', $search))
                    ->orWhereHas('rekomendasi.penawaranItem.obat', fn ($oq) => $oq->where('nama_obat', 'like', $search));
            });
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Daftar tanggapan persetujuan bantuan berhasil diambil.',
            'data' => $query->get(),
        ]);
    }

    /**
     * POST /api/persetujuan
     * Membuat form kesediaan / persetujuan bantuan atas rekomendasi distribusi.
     */
    public function store(StorePersetujuanRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();

        $rekomendasi = Rekomendasi::with(['permintaan.faskes', 'penyediaFaskes', 'penawaranItem.obat'])
            ->find($validated['rekomendasi_id']);

        if (! $rekomendasi) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data rekomendasi distribusi tidak ditemukan.',
            ], 404);
        }

        if (! $user->hasRole(['penyedia', 'faskes']) || $rekomendasi->penyedia_faskes_id !== $user->faskes_id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akses ditolak: hanya fasilitas penyedia yang ditunjuk yang dapat memberikan persetujuan bantuan ini.',
            ], 403);
        }

        if (Persetujuan::where('rekomendasi_id', $rekomendasi->id)->exists()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Rekomendasi ini sudah memiliki tanggapan persetujuan. Gunakan ubah atau hapus untuk memperbarui.',
            ], 422);
        }

        $persetujuan = DB::transaction(function () use ($validated, $rekomendasi, $user) {
            $persetujuan = Persetujuan::create([
                'rekomendasi_id' => $rekomendasi->id,
                'user_id' => $user->id,
                'status' => $validated['status'],
                'no_surat_keterangan' => Persetujuan::generateNoSuratKeterangan($validated['status']),
                'catatan' => $validated['catatan'] ?? null,
            ]);

            $rekomendasi->update([
                'status' => $validated['status'],
            ]);

            $permintaan = $rekomendasi->permintaan;
            if (
                $permintaan
                && $validated['status'] === Persetujuan::STATUS_DISETUJUI
                && in_array($permintaan->status, [Permintaan::STATUS_DIAJUKAN, Permintaan::STATUS_DIPROSES], true)
            ) {
                $permintaan->update(['status' => Permintaan::STATUS_DISETUJUI]);
            }

            return $persetujuan;
        });

        $persetujuan->load(self::API_RELATIONS);

        LogAktivitas::record(
            'BUAT_PERSETUJUAN_BANTUAN',
            "Mencatat tanggapan persetujuan bantuan #{$persetujuan->id} dengan status '{$persetujuan->status}' untuk Rekomendasi #{$rekomendasi->id}.",
            'persetujuan',
            $persetujuan->id,
            $user->id,
            $user->faskes_id
        );

        return response()->json([
            'status' => 'success',
            'message' => "Tanggapan persetujuan bantuan berhasil disimpan. Surat Keterangan {$persetujuan->no_surat_keterangan} telah diterbitkan.",
            'data' => $persetujuan,
        ], 201);
    }

    /**
     * GET /api/persetujuan/{id}
     * Menampilkan detail satu persetujuan bantuan.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($guardError = $this->guardActiveAccount($user)) {
            return $guardError;
        }

        $query = Persetujuan::with(self::API_RELATIONS);

        if ($user->hasRole('penyedia')) {
            $faskesId = $user->faskes_id;
            $query->whereHas('rekomendasi', fn ($q) => $q->where('penyedia_faskes_id', $faskesId));
        } elseif ($user->hasRole('faskes')) {
            $faskesId = $user->faskes_id;
            $query->whereHas('rekomendasi', function ($q) use ($faskesId) {
                $q->where('penyedia_faskes_id', $faskesId)
                    ->orWhereHas('permintaan', fn ($pq) => $pq->where('faskes_id', $faskesId));
            });
        }

        $persetujuan = $query->find($id);

        if (! $persetujuan) {
            return response()->json([
                'status' => 'error',
                'message' => "Data persetujuan dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Detail persetujuan bantuan berhasil diambil.',
            'data' => $persetujuan,
        ]);
    }

    /**
     * PUT /api/persetujuan/{id}
     * Mengubah catatan kesediaan (dan status jika belum diterbitkan surat jalan).
     */
    public function update(UpdatePersetujuanRequest $request, int $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();

        $persetujuan = Persetujuan::with(['rekomendasi.permintaan'])->find($id);

        if (! $persetujuan) {
            return response()->json([
                'status' => 'error',
                'message' => "Data persetujuan dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        if ($guardError = $this->authorizeSupplierMutation($user, $persetujuan)) {
            return $guardError;
        }

        $newStatus = $validated['status'] ?? $persetujuan->status;
        if ($newStatus !== $persetujuan->status && $persetujuan->hasPengiriman()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Status persetujuan tidak dapat diubah karena surat jalan pengiriman sudah diterbitkan.',
            ], 422);
        }

        DB::transaction(function () use ($persetujuan, $validated, $newStatus) {
            $payload = [];
            if (array_key_exists('catatan', $validated)) {
                $payload['catatan'] = $validated['catatan'];
            }
            if (! empty($validated['status'])) {
                $payload['status'] = $newStatus;
                if ($newStatus !== $persetujuan->status || empty($persetujuan->no_surat_keterangan)) {
                    $payload['no_surat_keterangan'] = Persetujuan::generateNoSuratKeterangan($newStatus);
                }
            }

            $persetujuan->update($payload);

            $rekomendasi = $persetujuan->rekomendasi;
            if ($rekomendasi && ! empty($validated['status'])) {
                $rekomendasi->update(['status' => $newStatus]);
                $this->syncPermintaanStatusAfterPersetujuanChange($rekomendasi->permintaan);
            }
        });

        $persetujuan->load(self::API_RELATIONS);

        LogAktivitas::record(
            'UPDATE_PERSETUJUAN_BANTUAN',
            "Memperbarui tanggapan persetujuan bantuan #{$persetujuan->id} (status: '{$persetujuan->status}').",
            'persetujuan',
            $persetujuan->id,
            $user->id,
            $user->faskes_id
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Catatan persetujuan bantuan berhasil diperbarui.',
            'data' => $persetujuan,
        ]);
    }

    /**
     * DELETE /api/persetujuan/{id}
     * Membatalkan / menghapus kesediaan penyediaan bantuan.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($guardError = $this->guardActiveAccount($user)) {
            return $guardError;
        }

        $persetujuan = Persetujuan::with(['rekomendasi.permintaan'])->find($id);

        if (! $persetujuan) {
            return response()->json([
                'status' => 'error',
                'message' => "Data persetujuan dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        if ($guardError = $this->authorizeSupplierMutation($user, $persetujuan)) {
            return $guardError;
        }

        if ($persetujuan->hasPengiriman()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Persetujuan tidak dapat dibatalkan karena surat jalan pengiriman sudah diterbitkan.',
            ], 422);
        }

        $rekomendasi = $persetujuan->rekomendasi;
        $permintaan = $rekomendasi?->permintaan;

        DB::transaction(function () use ($persetujuan, $rekomendasi, $permintaan) {
            $persetujuan->delete();

            if ($rekomendasi) {
                $rekomendasi->update(['status' => Rekomendasi::STATUS_MENUNGGU]);
            }

            if ($permintaan) {
                $this->syncPermintaanStatusAfterPersetujuanChange($permintaan);
            }
        });

        LogAktivitas::record(
            'HAPUS_PERSETUJUAN_BANTUAN',
            "Membatalkan/menghapus persetujuan bantuan #{$id} pada Rekomendasi #" . ($rekomendasi?->id ?? '-') . '.',
            'persetujuan',
            $id,
            $user->id,
            $user->faskes_id
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Persetujuan bantuan berhasil dibatalkan.',
            'data' => null,
        ]);
    }

    private function authorizeSupplierMutation(User $user, Persetujuan $persetujuan): ?JsonResponse
    {
        $rekomendasi = $persetujuan->rekomendasi;
        if ($user->hasRole(['penyedia', 'faskes']) && $rekomendasi && $rekomendasi->penyedia_faskes_id === $user->faskes_id) {
            return null;
        }

        if ($rekomendasi && $rekomendasi->permintaan?->faskes_id === $user->faskes_id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akses ditolak: faskes peminta tidak dapat mengubah atau membatalkan persetujuan penyedia.',
            ], 403);
        }

        return response()->json([
            'status' => 'error',
            'message' => "Data persetujuan dengan ID {$persetujuan->id} tidak ditemukan.",
        ], 404);
    }

    private function syncPermintaanStatusAfterPersetujuanChange(?Permintaan $permintaan): void
    {
        if (! $permintaan) {
            return;
        }

        $hasApproved = Rekomendasi::where('permintaan_id', $permintaan->id)
            ->where('status', Rekomendasi::STATUS_DISETUJUI)
            ->exists();

        if ($hasApproved && in_array($permintaan->status, [Permintaan::STATUS_DIAJUKAN, Permintaan::STATUS_DIPROSES], true)) {
            $permintaan->update(['status' => Permintaan::STATUS_DISETUJUI]);
        } elseif (! $hasApproved && $permintaan->status === Permintaan::STATUS_DISETUJUI) {
            $permintaan->update(['status' => Permintaan::STATUS_DIPROSES]);
        }
    }

    private function guardActiveAccount(User $user): ?JsonResponse
    {
        if (! $user->is_active) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akun Anda tidak aktif. Hubungi administrator sistem.',
            ], 403);
        }

        if ($user->hasRole(['penyedia', 'faskes']) && $user->faskes_id === null) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akun Anda belum terhubung dengan fasilitas kesehatan.',
            ], 403);
        }

        return null;
    }
}
