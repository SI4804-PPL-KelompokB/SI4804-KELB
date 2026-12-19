<?php

namespace App\Services;

use App\Models\Kendaraan;
use App\Models\LogAktivitas;
use App\Models\Pengiriman;
use App\Models\Permintaan;
use App\Models\Persetujuan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class PengirimanService
{
    public const API_RELATIONS = [
        'persetujuan.rekomendasi.permintaan.faskes.wilayah',
        'persetujuan.rekomendasi.permintaan.urgensi',
        'persetujuan.rekomendasi.permintaan.items',
        'persetujuan.rekomendasi.penyediaFaskes.wilayah',
        'persetujuan.rekomendasi.penawaranItem.obat',
        'persetujuan.rekomendasi.penawaranItem.stok',
        'kurir:id,faskes_id,nama_kurir,jenis_kendaraan,plat_nomor,nomor_telepon,status',
        'user:id,name,jabatan,role',
    ];

    private const ACTIVE_SHIPPING_STATUSES = [
        Pengiriman::STATUS_DIKIRIM,
        Pengiriman::STATUS_DALAM_PERJALANAN,
    ];

    private const STATUS_RANK = [
        Pengiriman::STATUS_DISIAPKAN => 0,
        Pengiriman::STATUS_DIKIRIM => 1,
        Pengiriman::STATUS_DALAM_PERJALANAN => 2,
        Pengiriman::STATUS_DITERIMA => 3,
    ];

    public function __construct(
        private readonly PengirimanStockService $stockService,
    ) {}

    public function list(User $user, ?string $status = null, ?string $search = null): array
    {
        if ($error = $this->guardActiveAccount($user)) {
            return $error;
        }

        $query = $this->scopedQuery($user)->latest();

        if ($status !== null && $status !== '') {
            $query->where('status', $status);
        }

        if ($search !== null && trim($search) !== '') {
            $this->applySearch($query, trim($search));
        }

        return $this->ok('Daftar surat jalan pengiriman berhasil diambil.', $query->get());
    }

    public function show(User $user, int $id): array
    {
        if ($error = $this->guardActiveAccount($user)) {
            return $error;
        }

        $pengiriman = $this->scopedQuery($user)->find($id);

        if (! $pengiriman) {
            return $this->fail("Surat jalan pengiriman dengan ID {$id} tidak ditemukan.", 404);
        }

        return $this->ok('Detail surat jalan pengiriman berhasil diambil.', $pengiriman);
    }

    public function create(User $user, array $validated): array
    {
        $persetujuan = Persetujuan::with([
            'rekomendasi.permintaan.faskes',
            'rekomendasi.penyediaFaskes',
            'pengiriman',
        ])->find($validated['persetujuan_id']);

        if (! $persetujuan || ! $persetujuan->rekomendasi) {
            return $this->fail('Data persetujuan bantuan tidak ditemukan.', 404);
        }

        $rekomendasi = $persetujuan->rekomendasi;

        if ($error = $this->validateCanIssue($user, $persetujuan)) {
            return $error;
        }

        $kurir = Kendaraan::find($validated['kurir_id']);
        if ($error = $this->validateKurirForSupplier($kurir, $user, 'tidak siap untuk pengiriman')) {
            return $error;
        }

        $tglKirim = ! empty($validated['tgl_kirim']) ? Carbon::parse($validated['tgl_kirim']) : now();
        $estimasiTiba = ! empty($validated['estimasi_tiba']) ? Carbon::parse($validated['estimasi_tiba']) : null;

        if ($estimasiTiba && $estimasiTiba->lt($tglKirim)) {
            return $this->fail('Estimasi tiba harus sama atau setelah waktu berangkat.', 422);
        }

        $status = $validated['status'] ?? Pengiriman::STATUS_DIKIRIM;

        $pengiriman = DB::transaction(function () use ($persetujuan, $kurir, $user, $validated, $tglKirim, $estimasiTiba, $status, $rekomendasi) {
            if (in_array($status, self::ACTIVE_SHIPPING_STATUSES, true)) {
                $this->stockService->adjustSourceStock($rekomendasi, -1);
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

            if ($permintaan = $rekomendasi->permintaan) {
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

        return $this->ok("Surat jalan {$pengiriman->no_surat_jalan} berhasil diterbitkan.", $pengiriman, 201);
    }

    public function update(User $user, int $id, array $validated): array
    {
        $pengiriman = Pengiriman::with(['persetujuan.rekomendasi.permintaan', 'kurir'])->find($id);

        if (! $pengiriman) {
            return $this->fail("Surat jalan pengiriman dengan ID {$id} tidak ditemukan.", 404);
        }

        if ($error = $this->authorizeSupplierMutation($user, $pengiriman)) {
            return $error;
        }

        if ($error = $this->validateUpdateConstraints($user, $pengiriman, $validated)) {
            return $error;
        }

        [$tglKirim, $estimasiTiba] = $this->resolveSchedule($pengiriman, $validated);
        if ($tglKirim && $estimasiTiba && $estimasiTiba->lt($tglKirim)) {
            return $this->fail('Estimasi tiba harus sama atau setelah tanggal kirim.', 422);
        }

        DB::transaction(function () use ($pengiriman, $validated, $tglKirim, $estimasiTiba) {
            $newStatus = $validated['status'] ?? $pengiriman->status;
            if (
                ! in_array($pengiriman->status, self::ACTIVE_SHIPPING_STATUSES, true)
                && in_array($newStatus, self::ACTIVE_SHIPPING_STATUSES, true)
            ) {
                $this->stockService->adjustSourceStock($pengiriman->persetujuan?->rekomendasi, -1);
            }

            $pengiriman->update($this->buildUpdatePayload($validated, $tglKirim, $estimasiTiba));
            $this->syncPermintaanStatusOnUpdate($pengiriman->persetujuan?->rekomendasi?->permintaan, $validated['status'] ?? null);
        });

        $pengiriman->load(self::API_RELATIONS);

        LogAktivitas::record(
            'UPDATE_SURAT_JALAN_PENGIRIMAN',
            "Memperbarui Surat Jalan {$pengiriman->no_surat_jalan} (status: {$pengiriman->status}).",
            'pengiriman',
            $pengiriman->id,
            $user->id,
            $user->faskes_id
        );

        return $this->ok("Surat jalan {$pengiriman->no_surat_jalan} berhasil diperbarui.", $pengiriman);
    }

    public function delete(User $user, int $id): array
    {
        if ($error = $this->guardActiveAccount($user)) {
            return $error;
        }

        $pengiriman = Pengiriman::with(['persetujuan.rekomendasi.permintaan'])->find($id);
        if (! $pengiriman) {
            return $this->fail("Surat jalan pengiriman dengan ID {$id} tidak ditemukan.", 404);
        }

        if ($error = $this->authorizeSupplierMutation($user, $pengiriman)) {
            return $error;
        }

        $permintaan = $pengiriman->persetujuan?->rekomendasi?->permintaan;

        if ($pengiriman->status === Pengiriman::STATUS_DITERIMA || $permintaan?->status === Permintaan::STATUS_DITERIMA) {
            return $this->fail('Surat jalan tidak dapat dihapus karena barang sudah diterima oleh faskes peminta.', 422);
        }

        $noSuratJalan = $pengiriman->no_surat_jalan;

        DB::transaction(function () use ($pengiriman, $permintaan) {
            if ($permintaan && $permintaan->pengiriman_id === $pengiriman->id) {
                $update = ['pengiriman_id' => null];
                if ($permintaan->status === Permintaan::STATUS_DIKIRIM) {
                    $update['status'] = Permintaan::STATUS_DISETUJUI;
                }
                $permintaan->update($update);
            }

            if (in_array($pengiriman->status, self::ACTIVE_SHIPPING_STATUSES, true)) {
                $this->stockService->adjustSourceStock($pengiriman->persetujuan?->rekomendasi, 1);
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

        return $this->ok("Surat jalan {$noSuratJalan} berhasil dihapus.", null);
    }

    public function confirmReceipt(User $user, int $id): array
    {
        if ($error = $this->guardActiveAccount($user)) {
            return $error;
        }

        $pengiriman = Pengiriman::with(['persetujuan.rekomendasi.permintaan.faskes'])->find($id);
        if (! $pengiriman) {
            return $this->fail("Surat jalan pengiriman dengan ID {$id} tidak ditemukan.", 404);
        }

        $permintaan = $pengiriman->persetujuan?->rekomendasi?->permintaan;

        if ($user->hasRole(['faskes', 'penyedia']) && (! $permintaan || $permintaan->faskes_id !== $user->faskes_id)) {
            return $this->fail('Akses ditolak: hanya fasilitas kesehatan peminta tujuan yang dapat mengonfirmasi penerimaan obat.', 403);
        }

        if ($pengiriman->status === Pengiriman::STATUS_DITERIMA) {
            return $this->fail('Pengiriman ini sudah berstatus diterima sebelumnya.', 422);
        }

        if (! in_array($pengiriman->status, self::ACTIVE_SHIPPING_STATUSES, true)) {
            return $this->fail('Penerimaan hanya dapat dikonfirmasi setelah pengiriman berstatus dikirim atau dalam perjalanan.', 422);
        }

        DB::transaction(function () use ($pengiriman, $permintaan) {
            $this->stockService->adjustDestinationStock($pengiriman->persetujuan?->rekomendasi);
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

        return $this->ok("Penerimaan obat untuk Surat Jalan {$pengiriman->no_surat_jalan} berhasil dikonfirmasi.", $pengiriman);
    }

    private function scopedQuery(User $user): Builder
    {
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

        return $query;
    }

    private function applySearch(Builder $query, string $keyword): void
    {
        $search = '%' . $keyword . '%';

        $query->where(function ($q) use ($search) {
            $q->where('no_surat_jalan', 'like', $search)
                ->orWhere('instruksi', 'like', $search)
                ->orWhereHas('kurir', fn ($kq) => $kq->where('nama_kurir', 'like', $search)->orWhere('plat_nomor', 'like', $search))
                ->orWhereHas('persetujuan.rekomendasi.penyediaFaskes', fn ($fq) => $fq->where('nama_faskes', 'like', $search))
                ->orWhereHas('persetujuan.rekomendasi.permintaan.faskes', fn ($fq) => $fq->where('nama_faskes', 'like', $search));
        });
    }

    private function validateCanIssue(User $user, Persetujuan $persetujuan): ?array
    {
        if ($persetujuan->rekomendasi->penyedia_faskes_id !== $user->faskes_id) {
            return $this->fail('Akses ditolak: hanya fasilitas penyedia yang menyetujui bantuan yang dapat menerbitkan surat jalan.', 403);
        }

        if ($persetujuan->status !== Persetujuan::STATUS_DISETUJUI) {
            return $this->fail('Surat jalan hanya dapat diterbitkan untuk persetujuan bantuan yang berstatus disetujui.', 422);
        }

        if ($persetujuan->pengiriman()->exists()) {
            return $this->fail('Surat jalan pengiriman untuk persetujuan ini sudah diterbitkan sebelumnya.', 422);
        }

        return null;
    }

    private function validateUpdateConstraints(User $user, Pengiriman $pengiriman, array $validated): ?array
    {
        if ($pengiriman->status === Pengiriman::STATUS_DITERIMA) {
            return $this->fail('Surat jalan yang barangnya sudah diterima tidak dapat diubah.', 422);
        }

        if (! empty($validated['status'])) {
            $nextRank = self::STATUS_RANK[$validated['status']] ?? -1;
            $currentRank = self::STATUS_RANK[$pengiriman->status] ?? -1;

            if ($nextRank < $currentRank) {
                return $this->fail('Status pengiriman tidak boleh mundur ke tahap sebelumnya.', 422);
            }
        }

        if (! empty($validated['kurir_id']) && (int) $validated['kurir_id'] !== $pengiriman->kurir_id) {
            return $this->validateKurirForSupplier(Kendaraan::find($validated['kurir_id']), $user, 'tidak siap bertugas');
        }

        return null;
    }

    private function validateKurirForSupplier(?Kendaraan $kurir, User $user, string $reason): ?array
    {
        if (! $kurir || $kurir->faskes_id !== $user->faskes_id) {
            return $this->fail('Kurir/kendaraan yang dipilih bukan milik fasilitas penyedia Anda.', 422);
        }

        if ($kurir->status !== 'aktif') {
            return $this->fail("Kurir/kendaraan \"{$kurir->nama_kurir}\" berstatus \"{$kurir->status}\" dan {$reason}.", 422);
        }

        return null;
    }

    private function resolveSchedule(Pengiriman $pengiriman, array $validated): array
    {
        $tglKirim = array_key_exists('tgl_kirim', $validated) && $validated['tgl_kirim'] !== null
            ? Carbon::parse($validated['tgl_kirim'])
            : $pengiriman->tgl_kirim;

        $estimasiTiba = array_key_exists('estimasi_tiba', $validated)
            ? ($validated['estimasi_tiba'] !== null ? Carbon::parse($validated['estimasi_tiba']) : null)
            : $pengiriman->estimasi_tiba;

        return [$tglKirim, $estimasiTiba];
    }

    private function buildUpdatePayload(array $validated, mixed $tglKirim, mixed $estimasiTiba): array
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

    private function syncPermintaanStatusOnUpdate(?Permintaan $permintaan, ?string $status): void
    {
        if (! $permintaan || empty($status)) {
            return;
        }

        if (in_array($status, self::ACTIVE_SHIPPING_STATUSES, true)) {
            $permintaan->update(['status' => Permintaan::STATUS_DIKIRIM]);
        } elseif ($status === Pengiriman::STATUS_DITERIMA) {
            $permintaan->update(['status' => Permintaan::STATUS_DITERIMA]);
        }
    }

    private function authorizeSupplierMutation(User $user, Pengiriman $pengiriman): ?array
    {
        $rekomendasi = $pengiriman->persetujuan?->rekomendasi;

        if ($user->hasRole(['penyedia', 'faskes']) && $rekomendasi && $rekomendasi->penyedia_faskes_id === $user->faskes_id) {
            return null;
        }

        if ($rekomendasi && $rekomendasi->permintaan?->faskes_id === $user->faskes_id) {
            return $this->fail('Akses ditolak: faskes peminta tidak dapat mengubah atau menghapus surat jalan penyedia.', 403);
        }

        return $this->fail("Surat jalan pengiriman dengan ID {$pengiriman->id} tidak ditemukan.", 404);
    }

    private function guardActiveAccount(User $user): ?array
    {
        if (! $user->is_active) {
            return $this->fail('Akun Anda tidak aktif. Hubungi administrator sistem.', 403);
        }

        if ($user->hasRole(['penyedia', 'faskes']) && $user->faskes_id === null) {
            return $this->fail('Akun Anda belum terhubung dengan fasilitas kesehatan.', 403);
        }

        return null;
    }

    private function ok(string $message, mixed $data, int $code = 200): array
    {
        return [
            'status' => 'success',
            'message' => $message,
            'data' => $data,
            'code' => $code,
        ];
    }

    private function fail(string $message, int $code): array
    {
        return [
            'status' => 'error',
            'message' => $message,
            'code' => $code,
        ];
    }
}
