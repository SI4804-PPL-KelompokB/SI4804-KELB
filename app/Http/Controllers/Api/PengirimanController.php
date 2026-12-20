<?php

namespace App\Http\Controllers\Api;

use App\Models\Stok;
use App\Http\Controllers\Controller;
use App\Http\Requests\StorePengirimanRequest;
use App\Http\Requests\UpdatePengirimanRequest;
use App\Models\Kendaraan;
use App\Models\LogAktivitas;
use App\Models\Pengiriman;
use App\Models\Permintaan;
use App\Models\Persetujuan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * API Controller untuk Surat Jalan / Pengiriman Obat Darurat (PBI-15 / F16).
 */
class PengirimanController extends Controller
{
    private const API_RELATIONS = [
        'persetujuan.rekomendasi.permintaan.faskes.wilayah',
        'persetujuan.rekomendasi.permintaan.urgensi',
        'persetujuan.rekomendasi.permintaan.items',
        'persetujuan.rekomendasi.penyediaFaskes.wilayah',
        'persetujuan.rekomendasi.penawaranItem.obat',
        'persetujuan.rekomendasi.penawaranItem.stok',
        'kurir:id,faskes_id,nama_kurir,jenis_kendaraan,plat_nomor,nomor_telepon,status',
        'user:id,name,jabatan,role',
    ];

    /**
     * GET /api/pengiriman
     * Menampilkan daftar surat jalan pengiriman.
     */
    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($guardError = $this->guardActiveAccount($user)) {
            return $guardError;
        }

        $query = Pengiriman::with(self::API_RELATIONS)->latest();

        if ($user->hasRole('penyedia')) {
            $faskesId = $user->faskes_id;
            $query->whereHas('persetujuan.rekomendasi', fn ($q) => $q->where('penyedia_faskes_id', $faskesId));
        } elseif ($user->hasRole('faskes')) {
            $faskesId = $user->faskes_id;
            $query->whereHas('persetujuan.rekomendasi', function ($q) use ($faskesId) {
                $q->where('penyedia_faskes_id', $faskesId)
                    ->orWhereHas('permintaan', fn ($pq) => $pq->where('faskes_id', $faskesId));
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        if ($request->filled('search')) {
            $search = '%' . trim((string) $request->query('search')) . '%';
            $query->where(function ($q) use ($search) {
                $q->where('no_surat_jalan', 'like', $search)
                    ->orWhere('instruksi', 'like', $search)
                    ->orWhereHas('kurir', function ($kq) use ($search) {
                        $kq->where('nama_kurir', 'like', $search)
                            ->orWhere('plat_nomor', 'like', $search);
                    })
                    ->orWhereHas('persetujuan.rekomendasi.penyediaFaskes', fn ($fq) => $fq->where('nama_faskes', 'like', $search))
                    ->orWhereHas('persetujuan.rekomendasi.permintaan.faskes', fn ($fq) => $fq->where('nama_faskes', 'like', $search));
            });
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Daftar surat jalan pengiriman berhasil diambil.',
            'data' => $query->get(),
        ]);
    }

    /**
     * POST /api/pengiriman
     * Menerbitkan surat jalan pengiriman berdasarkan persetujuan bantuan yang disetujui.
     */
    public function store(StorePengirimanRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();

        $persetujuan = Persetujuan::with([
            'rekomendasi.permintaan.faskes',
            'rekomendasi.penyediaFaskes',
            'pengiriman',
        ])->find($validated['persetujuan_id']);

        if (! $persetujuan || ! $persetujuan->rekomendasi) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data persetujuan bantuan tidak ditemukan.',
            ], 404);
        }

        $rekomendasi = $persetujuan->rekomendasi;

        if ($rekomendasi->penyedia_faskes_id !== $user->faskes_id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akses ditolak: hanya fasilitas penyedia yang menyetujui bantuan yang dapat menerbitkan surat jalan.',
            ], 403);
        }

        if ($persetujuan->status !== Persetujuan::STATUS_DISETUJUI) {
            return response()->json([
                'status' => 'error',
                'message' => 'Surat jalan hanya dapat diterbitkan untuk persetujuan bantuan yang berstatus disetujui.',
            ], 422);
        }

        if ($persetujuan->pengiriman()->exists()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Surat jalan pengiriman untuk persetujuan ini sudah diterbitkan sebelumnya.',
            ], 422);
        }

        $kurir = Kendaraan::find($validated['kurir_id']);
        if (! $kurir || $kurir->faskes_id !== $user->faskes_id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kurir/kendaraan yang dipilih bukan milik fasilitas penyedia Anda.',
            ], 422);
        }

        if ($kurir->status !== 'aktif') {
            return response()->json([
                'status' => 'error',
                'message' => "Kurir/kendaraan \"{$kurir->nama_kurir}\" berstatus \"{$kurir->status}\" dan tidak siap untuk pengiriman.",
            ], 422);
        }

        $tglKirim = ! empty($validated['tgl_kirim'])
            ? Carbon::parse($validated['tgl_kirim'])
            : now();
        $estimasiTiba = ! empty($validated['estimasi_tiba'])
            ? Carbon::parse($validated['estimasi_tiba'])
            : null;

        if ($estimasiTiba && $estimasiTiba->lt($tglKirim)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Estimasi tiba harus sama atau setelah waktu berangkat.',
            ], 422);
        }

        $status = $validated['status'] ?? Pengiriman::STATUS_DIKIRIM;

        $pengiriman = DB::transaction(function () use ($persetujuan, $kurir, $user, $validated, $tglKirim, $estimasiTiba, $status, $rekomendasi) {
            if (in_array($status, [Pengiriman::STATUS_DIKIRIM, Pengiriman::STATUS_DALAM_PERJALANAN], true)) {
                $this->adjustSourceStock($rekomendasi, -1);
            }

            $pengiriman = Pengiriman::create([
                'persetujuan_id' => $persetujuan->id,
                'kurir_id' => $kurir->id,
                'user_id' => $user->id,
                'no_surat_jalan' => Pengiriman::generateNoSuratJalan(),
                'instruksi' => $validated['instruksi'] ?? null,
                'tgl_kirim' => $tglKirim,
                'estimasi_tiba' => $estimasiTiba,
                'status' => $status,
            ]);

            $permintaan = $rekomendasi->permintaan;
            if ($permintaan) {
                $permintaanUpdate = ['pengiriman_id' => $pengiriman->id];
                if ($status === Pengiriman::STATUS_DIKIRIM) {
                    $permintaanUpdate['status'] = Permintaan::STATUS_DIKIRIM;
                }
                $permintaan->update($permintaanUpdate);
            }

            return $pengiriman;
        });

        $pengiriman->load(self::API_RELATIONS);

        LogAktivitas::record(
            'BUAT_SURAT_JALAN_PENGIRIMAN',
            "Menerbitkan Surat Jalan {$pengiriman->no_surat_jalan} untuk Permintaan #{$rekomendasi->permintaan_id} dengan kurir '{$kurir->nama_kurir}' ({$kurir->plat_nomor}).",
            'pengiriman',
            $pengiriman->id,
            $user->id,
            $user->faskes_id
        );

        return response()->json([
            'status' => 'success',
            'message' => "Surat jalan {$pengiriman->no_surat_jalan} berhasil diterbitkan.",
            'data' => $pengiriman,
        ], 201);
    }

    /**
     * GET /api/pengiriman/{id}
     * Menampilkan detail surat jalan pengiriman.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($guardError = $this->guardActiveAccount($user)) {
            return $guardError;
        }

        $query = Pengiriman::with(self::API_RELATIONS);

        if ($user->hasRole('penyedia')) {
            $faskesId = $user->faskes_id;
            $query->whereHas('persetujuan.rekomendasi', fn ($q) => $q->where('penyedia_faskes_id', $faskesId));
        } elseif ($user->hasRole('faskes')) {
            $faskesId = $user->faskes_id;
            $query->whereHas('persetujuan.rekomendasi', function ($q) use ($faskesId) {
                $q->where('penyedia_faskes_id', $faskesId)
                    ->orWhereHas('permintaan', fn ($pq) => $pq->where('faskes_id', $faskesId));
            });
        }

        $pengiriman = $query->find($id);

        if (! $pengiriman) {
            return response()->json([
                'status' => 'error',
                'message' => "Surat jalan pengiriman dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Detail surat jalan pengiriman berhasil diambil.',
            'data' => $pengiriman,
        ]);
    }

    /**
     * PUT /api/pengiriman/{id}
     * Mengedit instruksi pengiriman (serta kurir/estimasi/status bila masih aktif).
     */
    public function update(UpdatePengirimanRequest $request, int $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();

        $pengiriman = Pengiriman::with(['persetujuan.rekomendasi.permintaan', 'kurir'])->find($id);

        if (! $pengiriman) {
            return $this->errorResponse("Surat jalan pengiriman dengan ID {$id} tidak ditemukan.", 404);
        }

        if ($validationError = $this->validateUpdateRequest($user, $pengiriman, $validated)) {
            return $validationError;
        }

        [$tglKirim, $estimasiTiba] = $this->resolveUpdateDates($pengiriman, $validated);

        if ($dateError = $this->validateDateRange($tglKirim, $estimasiTiba)) {
            return $dateError;
        }

        $this->persistUpdate($pengiriman, $validated, $tglKirim, $estimasiTiba);

        $pengiriman->load(self::API_RELATIONS);

        LogAktivitas::record(
            'UPDATE_SURAT_JALAN_PENGIRIMAN',
            "Memperbarui Surat Jalan {$pengiriman->no_surat_jalan} (status: {$pengiriman->status}).",
            'pengiriman',
            $pengiriman->id,
            $user->id,
            $user->faskes_id
        );

        return response()->json([
            'status' => 'success',
            'message' => "Surat jalan {$pengiriman->no_surat_jalan} berhasil diperbarui.",
            'data' => $pengiriman,
        ]);
    }

    /**
     * DELETE /api/pengiriman/{id}
     * Menghapus surat jalan pengiriman jika barang belum diterima.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($guardError = $this->guardActiveAccount($user)) {
            return $guardError;
        }

        $pengiriman = Pengiriman::with(['persetujuan.rekomendasi.permintaan'])->find($id);

        if (! $pengiriman) {
            return response()->json([
                'status' => 'error',
                'message' => "Surat jalan pengiriman dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        if ($guardError = $this->authorizeSupplierMutation($user, $pengiriman)) {
            return $guardError;
        }

        $permintaan = $pengiriman->persetujuan?->rekomendasi?->permintaan;

        if (
            $pengiriman->status === Pengiriman::STATUS_DITERIMA
            || $permintaan?->status === Permintaan::STATUS_DITERIMA
        ) {
            return response()->json([
                'status' => 'error',
                'message' => 'Surat jalan tidak dapat dihapus karena barang sudah diterima oleh faskes peminta.',
            ], 422);
        }

        $noSuratJalan = $pengiriman->no_surat_jalan;

        DB::transaction(function () use ($pengiriman, $permintaan) {
            if ($permintaan && $permintaan->pengiriman_id === $pengiriman->id) {
                $permintaanUpdate = ['pengiriman_id' => null];
                if ($permintaan->status === Permintaan::STATUS_DIKIRIM) {
                    $permintaanUpdate['status'] = Permintaan::STATUS_DISETUJUI;
                }
                $permintaan->update($permintaanUpdate);
            }

            if (in_array($pengiriman->status, [Pengiriman::STATUS_DIKIRIM, Pengiriman::STATUS_DALAM_PERJALANAN], true)) {
                $this->adjustSourceStock($pengiriman->persetujuan?->rekomendasi, 1);
            }
            $pengiriman->delete();
        });

        LogAktivitas::record(
            'HAPUS_SURAT_JALAN_PENGIRIMAN',
            "Menghapus Surat Jalan {$noSuratJalan}.",
            'pengiriman',
            $id,
            $user->id,
            $user->faskes_id
        );

        return response()->json([
            'status' => 'success',
            'message' => "Surat jalan {$noSuratJalan} berhasil dihapus.",
            'data' => null,
        ]);
    }

    /**
     * PATCH /api/pengiriman/{id}/terima
     * Konfirmasi penerimaan obat darurat oleh faskes peminta (atau Dinkes/Admin).
     */
    public function confirmReceipt(Request $request, int $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($guardError = $this->guardActiveAccount($user)) {
            return $guardError;
        }

        $pengiriman = Pengiriman::with(['persetujuan.rekomendasi.permintaan.faskes'])->find($id);

        if (! $pengiriman) {
            return response()->json([
                'status' => 'error',
                'message' => "Surat jalan pengiriman dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        $permintaan = $pengiriman->persetujuan?->rekomendasi?->permintaan;

        if ($user->hasRole(['faskes', 'penyedia'])) {
            $isPeminta = $permintaan && $permintaan->faskes_id === $user->faskes_id;
            if (! $isPeminta) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Akses ditolak: hanya fasilitas kesehatan peminta tujuan yang dapat mengonfirmasi penerimaan obat.',
                ], 403);
            }
        }

        if ($pengiriman->status === Pengiriman::STATUS_DITERIMA) {
            return response()->json([
                'status' => 'error',
                'message' => 'Pengiriman ini sudah berstatus diterima sebelumnya.',
            ], 422);
        }

        if (! in_array($pengiriman->status, [Pengiriman::STATUS_DIKIRIM, Pengiriman::STATUS_DALAM_PERJALANAN], true)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Penerimaan hanya dapat dikonfirmasi setelah pengiriman berstatus dikirim atau dalam perjalanan.',
            ], 422);
        }

        DB::transaction(function () use ($pengiriman, $permintaan) {
            $this->adjustDestinationStock($pengiriman->persetujuan?->rekomendasi);
            $pengiriman->update(['status' => Pengiriman::STATUS_DITERIMA]);

            if ($permintaan) {
                $permintaan->update(['status' => Permintaan::STATUS_DITERIMA]);
            }
        });

        $pengiriman->load(self::API_RELATIONS);

        LogAktivitas::record(
            'TERIMA_PENGIRIMAN_OBAT',
            "Mengonfirmasi penerimaan obat untuk Surat Jalan {$pengiriman->no_surat_jalan} (Permintaan #" . ($permintaan?->id ?? '-') . ').',
            'pengiriman',
            $pengiriman->id,
            $user->id,
            $user->faskes_id
        );

        return response()->json([
            'status' => 'success',
            'message' => "Penerimaan obat untuk Surat Jalan {$pengiriman->no_surat_jalan} berhasil dikonfirmasi.",
            'data' => $pengiriman,
        ]);
    }

    /**
     * Kurangi/tambahkan stok sumber berdasarkan jumlah item permintaan yang
     * cocok dengan obat pada item penawaran. Dipanggil di dalam DB transaction.
     */
    private function adjustSourceStock(?\App\Models\Rekomendasi $rekomendasi, int $direction): void
    {
        $item = $rekomendasi?->penawaranItem;
        $stock = $item?->stok;
        if (! $item || ! $stock) {
            abort(422, 'Item penawaran belum terhubung dengan batch stok. Perbarui penawaran sebelum menerbitkan surat jalan.');
        }

        $requested = $rekomendasi->permintaan?->items?->first(function ($requestItem) use ($item) {
            return mb_strtolower(trim($requestItem->nama_obat)) === mb_strtolower(trim($item->obat?->nama_obat ?? ''));
        });
        $qty = (int) ($requested?->qty ?? 0);
        if ($qty <= 0 || $qty > $item->jumlah) {
            abort(422, 'Jumlah permintaan tidak valid atau melebihi jumlah item penawaran.');
        }

        $locked = Stok::whereKey($stock->id)->lockForUpdate()->first();
        if (! $locked) {
            abort(422, 'Batch stok penyedia tidak ditemukan.');
        }

        if ($direction < 0) {
            if ($locked->jumlah < $qty) {
                abort(422, 'Stok fisik penyedia tidak mencukupi untuk pengiriman.');
            }
            $locked->jumlah -= $qty;
        } else {
            $locked->jumlah += $qty;
        }
        $locked->save();
    }

    /**
     * Tambahkan stok ke faskes tujuan saat penerimaan dikonfirmasi.
     */
    private function adjustDestinationStock(?\App\Models\Rekomendasi $rekomendasi): void
    {
        $item = $rekomendasi?->penawaranItem;
        $source = $item?->stok;
        $destinationId = $rekomendasi?->permintaan?->faskes_id;
        if (! $item || ! $source || ! $destinationId) {
            abort(422, 'Data batch obat atau fasilitas penerima belum lengkap.');
        }

        $requested = $rekomendasi->permintaan?->items?->first(function ($requestItem) use ($item) {
            return mb_strtolower(trim($requestItem->nama_obat)) === mb_strtolower(trim($item->obat?->nama_obat ?? ''));
        });
        $qty = (int) ($requested?->qty ?? 0);
        if ($qty <= 0 || $qty > $item->jumlah) {
            abort(422, 'Jumlah obat yang diterima tidak valid.');
        }

        $destination = Stok::where('faskes_id', $destinationId)
            ->where('obat_id', $source->obat_id)
            ->where('no_batch', $source->no_batch)
            ->lockForUpdate()
            ->first();

        if ($destination) {
            $destination->jumlah += $qty;
            $destination->save();
        } else {
            Stok::create([
                'faskes_id' => $destinationId,
                'obat_id' => $source->obat_id,
                'jumlah' => $qty,
                'tgl_kadaluwarsa' => $source->tgl_kadaluwarsa,
                'no_batch' => $source->no_batch,
            ]);
        }
    }

    private function authorizeSupplierMutation(User $user, Pengiriman $pengiriman): ?JsonResponse
    {
        $rekomendasi = $pengiriman->persetujuan?->rekomendasi;

        if ($user->hasRole(['penyedia', 'faskes']) && $rekomendasi && $rekomendasi->penyedia_faskes_id === $user->faskes_id) {
            return null;
        }

        if ($rekomendasi && $rekomendasi->permintaan?->faskes_id === $user->faskes_id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akses ditolak: faskes peminta tidak dapat mengubah atau menghapus surat jalan penyedia.',
            ], 403);
        }

        return response()->json([
            'status' => 'error',
            'message' => "Surat jalan pengiriman dengan ID {$pengiriman->id} tidak ditemukan.",
        ], 404);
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

    private function validateUpdateRequest(User $user, Pengiriman $pengiriman, array $validated): ?JsonResponse
    {
        if ($guardError = $this->authorizeSupplierMutation($user, $pengiriman)) {
            return $guardError;
        }

        if ($pengiriman->status === Pengiriman::STATUS_DITERIMA) {
            return $this->errorResponse('Surat jalan yang barangnya sudah diterima tidak dapat diubah.', 422);
        }

        if ($statusError = $this->validateStatusTransition($pengiriman->status, $validated['status'] ?? null)) {
            return $statusError;
        }

        return $this->validateUpdatedKurir($user, $pengiriman, $validated['kurir_id'] ?? null);
    }

    private function validateStatusTransition(string $currentStatus, ?string $newStatus): ?JsonResponse
    {
        if (empty($newStatus)) {
            return null;
        }

        $statusRank = [
            Pengiriman::STATUS_DISIAPKAN => 0,
            Pengiriman::STATUS_DIKIRIM => 1,
            Pengiriman::STATUS_DALAM_PERJALANAN => 2,
            Pengiriman::STATUS_DITERIMA => 3,
        ];

        if (($statusRank[$newStatus] ?? -1) < ($statusRank[$currentStatus] ?? -1)) {
            return $this->errorResponse('Status pengiriman tidak boleh mundur ke tahap sebelumnya.', 422);
        }

        return null;
    }

    private function validateUpdatedKurir(User $user, Pengiriman $pengiriman, mixed $kurirId): ?JsonResponse
    {
        if (empty($kurirId) || (int) $kurirId === $pengiriman->kurir_id) {
            return null;
        }

        $newKurir = Kendaraan::find($kurirId);
        if (! $newKurir || $newKurir->faskes_id !== $user->faskes_id) {
            return $this->errorResponse('Kurir/kendaraan yang dipilih bukan milik fasilitas penyedia Anda.', 422);
        }

        if ($newKurir->status !== 'aktif') {
            return $this->errorResponse("Kurir/kendaraan \"{$newKurir->nama_kurir}\" berstatus \"{$newKurir->status}\" dan tidak siap bertugas.", 422);
        }

        return null;
    }

    /**
     * @return array{0: ?Carbon, 1: ?Carbon}
     */
    private function resolveUpdateDates(Pengiriman $pengiriman, array $validated): array
    {
        $tglKirim = $pengiriman->tgl_kirim;
        if (array_key_exists('tgl_kirim', $validated) && $validated['tgl_kirim'] !== null) {
            $tglKirim = Carbon::parse($validated['tgl_kirim']);
        }

        $estimasiTiba = $pengiriman->estimasi_tiba;
        if (array_key_exists('estimasi_tiba', $validated)) {
            $estimasiTiba = $validated['estimasi_tiba'] !== null
                ? Carbon::parse($validated['estimasi_tiba'])
                : null;
        }

        return [$tglKirim, $estimasiTiba];
    }

    private function validateDateRange(?Carbon $tglKirim, ?Carbon $estimasiTiba): ?JsonResponse
    {
        if ($tglKirim && $estimasiTiba && $estimasiTiba->lt($tglKirim)) {
            return $this->errorResponse('Estimasi tiba harus sama atau setelah tanggal kirim.', 422);
        }

        return null;
    }

    private function persistUpdate(Pengiriman $pengiriman, array $validated, ?Carbon $tglKirim, ?Carbon $estimasiTiba): void
    {
        $payload = $this->buildUpdatePayload($validated, $tglKirim, $estimasiTiba);
        $newStatus = $validated['status'] ?? $pengiriman->status;

        DB::transaction(function () use ($pengiriman, $payload, $newStatus, $validated) {
            if ($this->shouldDeductSourceStock($pengiriman->status, $newStatus)) {
                $this->adjustSourceStock($pengiriman->persetujuan?->rekomendasi, -1);
            }

            $pengiriman->update($payload);
            $this->syncPermintaanStatus($pengiriman, $validated['status'] ?? null);
        });
    }

    private function buildUpdatePayload(array $validated, ?Carbon $tglKirim, ?Carbon $estimasiTiba): array
    {
        $payload = [];

        if (array_key_exists('instruksi', $validated)) {
            $payload['instruksi'] = $validated['instruksi'];
        }
        if (array_key_exists('kurir_id', $validated)) {
            $payload['kurir_id'] = (int) $validated['kurir_id'];
        }
        if (array_key_exists('tgl_kirim', $validated)) {
            $payload['tgl_kirim'] = $tglKirim;
        }
        if (array_key_exists('estimasi_tiba', $validated)) {
            $payload['estimasi_tiba'] = $estimasiTiba;
        }
        if (! empty($validated['status'])) {
            $payload['status'] = $validated['status'];
        }

        return $payload;
    }

    private function shouldDeductSourceStock(string $currentStatus, string $newStatus): bool
    {
        $activeStatuses = [Pengiriman::STATUS_DIKIRIM, Pengiriman::STATUS_DALAM_PERJALANAN];

        return ! in_array($currentStatus, $activeStatuses, true)
            && in_array($newStatus, $activeStatuses, true);
    }

    private function syncPermintaanStatus(Pengiriman $pengiriman, ?string $newStatus): void
    {
        $permintaan = $pengiriman->persetujuan?->rekomendasi?->permintaan;
        if (! $permintaan || empty($newStatus)) {
            return;
        }

        if (in_array($newStatus, [Pengiriman::STATUS_DIKIRIM, Pengiriman::STATUS_DALAM_PERJALANAN], true)) {
            $permintaan->update(['status' => Permintaan::STATUS_DIKIRIM]);
        } elseif ($newStatus === Pengiriman::STATUS_DITERIMA) {
            $permintaan->update(['status' => Permintaan::STATUS_DITERIMA]);
        }
    }

    private function errorResponse(string $message, int $status): JsonResponse
    {
        return response()->json([
            'status' => 'error',
            'message' => $message,
        ], $status);
    }
}
