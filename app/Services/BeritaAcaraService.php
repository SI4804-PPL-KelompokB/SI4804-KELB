<?php

namespace App\Services;

use App\Models\BeritaAcaraPenerimaan;
use App\Models\BeritaAcaraPenerimaanItem;
use App\Models\LogAktivitas;
use App\Models\Pengiriman;
use App\Models\Permintaan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Logika bisnis & transaksi database untuk PBI-17 (Berita Acara Penerimaan Obat).
 */
class BeritaAcaraService
{
    private const DETAIL_RELATIONS = [
        'user:id,name,role',
        'items',
        'pengiriman.kurir',
        'pengiriman.persetujuan.rekomendasi.penyediaFaskes',
        'pengiriman.persetujuan.rekomendasi.permintaan.faskes',
        'pengiriman.permintaan.faskes',
    ];

    public function __construct(
        private readonly BeritaAcaraAccessService $access
    ) {}

    public function listForUser(Request $request, User $user): Collection
    {
        $query = BeritaAcaraPenerimaan::with(self::DETAIL_RELATIONS)->orderByDesc('id');

        if ($request->filled('status')) {
            $status = $request->string('status')->toString();
            if (array_key_exists($status, BeritaAcaraPenerimaan::STATUS_LABELS)) {
                $query->where('status', $status);
            }
        }

        if ($request->filled('pengiriman_id')) {
            $query->where('pengiriman_id', $request->integer('pengiriman_id'));
        }

        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());
            $query->where(function ($q) use ($search) {
                $q->where('no_berita_acara', 'like', "%{$search}%")
                    ->orWhereHas('pengiriman', fn ($pq) => $pq->where('no_surat_jalan', 'like', "%{$search}%"));
            });
        }

        return $query->get()
            ->filter(fn (BeritaAcaraPenerimaan $bap) => $bap->pengiriman !== null && $this->access->bolehMelihat($bap->pengiriman, $user))
            ->values();
    }

    public function findAuthorized(int $id, User $user): BeritaAcaraPenerimaan
    {
        $bap = BeritaAcaraPenerimaan::with(self::DETAIL_RELATIONS)->findOrFail($id);

        if (! $this->access->bolehMelihat($bap->pengiriman, $user)) {
            $this->forbidden();
        }

        return $bap;
    }

    public function findPengirimanAuthorized(int $pengirimanId, User $user): Pengiriman
    {
        $pengiriman = Pengiriman::with([
            'kurir',
            'persetujuan.rekomendasi.penyediaFaskes',
            'persetujuan.rekomendasi.penawaranItem.obat',
            'persetujuan.rekomendasi.permintaan.faskes',
            'persetujuan.rekomendasi.permintaan.items',
            'permintaan.faskes',
            'permintaan.items',
            'beritaAcara.user:id,name,role',
            'beritaAcara.items',
        ])->findOrFail($pengirimanId);

        if (! $this->access->bolehMelihat($pengiriman, $user)) {
            $this->forbidden();
        }

        return $pengiriman;
    }

    public function createDraft(array $data, ?UploadedFile $file, User $user): BeritaAcaraPenerimaan
    {
        return DB::transaction(function () use ($data, $file, $user) {
            $pengiriman = Pengiriman::lockForUpdate()->findOrFail($data['pengiriman_id']);

            if (! $this->access->bolehMengelola($pengiriman, $user)) {
                $this->forbidden();
            }

            if (! $this->access->sudahDiterima($pengiriman)) {
                $this->fail('Berita acara penerimaan hanya dapat dibuat setelah status pengiriman mencapai "Barang Diterima".', 422);
            }

            if (BeritaAcaraPenerimaan::where('pengiriman_id', $pengiriman->id)->exists()) {
                $this->fail('Pengiriman ini sudah memiliki berita acara penerimaan.', 409);
            }

            $this->validasiPermintaanItems($data['items'], $this->access->permintaanTerkait($pengiriman));
            [$lampiranPath, $lampiranNama] = $this->simpanLampiran($file);

            $bap = BeritaAcaraPenerimaan::create([
                'pengiriman_id' => $pengiriman->id,
                'user_id' => $user->id,
                'no_berita_acara' => BeritaAcaraPenerimaan::generateNoBeritaAcara(),
                'tgl_penerimaan' => isset($data['tgl_penerimaan']) ? Carbon::parse($data['tgl_penerimaan']) : now(),
                'status' => BeritaAcaraPenerimaan::STATUS_DRAFT,
                'catatan' => $data['catatan'] ?? null,
                'lampiran_path' => $lampiranPath,
                'lampiran_nama' => $lampiranNama,
            ]);

            $this->simpanItems($bap, $data['items']);
            LogAktivitas::record(
                'buat_berita_acara',
                "Membuat draft berita acara penerimaan {$bap->no_berita_acara} untuk pengiriman #{$pengiriman->id}",
                'berita_acara_penerimaan',
                $bap->id
            );

            return $bap->load(self::DETAIL_RELATIONS);
        });
    }

    public function updateDraft(int $id, array $data, ?UploadedFile $file, bool $hapusLampiran, User $user): BeritaAcaraPenerimaan
    {
        return DB::transaction(function () use ($id, $data, $file, $hapusLampiran, $user) {
            $bap = BeritaAcaraPenerimaan::lockForUpdate()->findOrFail($id);
            $pengiriman = Pengiriman::findOrFail($bap->pengiriman_id);

            $this->pastikanDraftDikelola($bap, $pengiriman, $user, 'Berita acara yang sudah final terkunci dan tidak dapat diubah.');
            $this->validasiPermintaanItems($data['items'], $this->access->permintaanTerkait($pengiriman));

            [$lampiranPath, $lampiranNama] = $this->perbaruiLampiran($bap, $file, $hapusLampiran);

            $bap->update([
                'tgl_penerimaan' => isset($data['tgl_penerimaan']) ? Carbon::parse($data['tgl_penerimaan']) : $bap->tgl_penerimaan,
                'catatan' => array_key_exists('catatan', $data) ? $data['catatan'] : $bap->catatan,
                'lampiran_path' => $lampiranPath,
                'lampiran_nama' => $lampiranNama,
            ]);

            $bap->items()->delete();
            $this->simpanItems($bap, $data['items']);

            LogAktivitas::record(
                'ubah_berita_acara',
                "Mengubah draft berita acara penerimaan {$bap->no_berita_acara} untuk pengiriman #{$pengiriman->id}",
                'berita_acara_penerimaan',
                $bap->id
            );

            return $bap->load(self::DETAIL_RELATIONS);
        });
    }

    public function finalize(int $id, User $user): BeritaAcaraPenerimaan
    {
        return DB::transaction(function () use ($id, $user) {
            $bap = BeritaAcaraPenerimaan::lockForUpdate()->findOrFail($id);
            $pengiriman = Pengiriman::lockForUpdate()->findOrFail($bap->pengiriman_id);

            $this->pastikanDraftDikelola($bap, $pengiriman, $user, 'Berita acara penerimaan sudah berstatus final.');

            if (! $bap->items()->exists()) {
                $this->fail('Berita acara harus memiliki minimal satu item sebelum difinalkan.', 422);
            }

            $bap->update([
                'status' => BeritaAcaraPenerimaan::STATUS_FINAL,
                'finalized_at' => now(),
            ]);

            $permintaan = $this->access->permintaanTerkait($pengiriman);
            $permintaan?->update(['status' => Permintaan::STATUS_DITERIMA]);

            LogAktivitas::record(
                'finalkan_berita_acara',
                "Memfinalkan berita acara penerimaan {$bap->no_berita_acara} untuk pengiriman #{$pengiriman->id}",
                'berita_acara_penerimaan',
                $bap->id
            );

            return $bap->load(self::DETAIL_RELATIONS);
        });
    }

    public function deleteDraft(int $id, User $user): void
    {
        DB::transaction(function () use ($id, $user) {
            $bap = BeritaAcaraPenerimaan::lockForUpdate()->findOrFail($id);
            $pengiriman = Pengiriman::findOrFail($bap->pengiriman_id);

            $this->pastikanDraftDikelola($bap, $pengiriman, $user, 'Berita acara yang sudah final tidak dapat dihapus.');

            $noBap = $bap->no_berita_acara;
            $bapId = $bap->id;
            $pengirimanId = $bap->pengiriman_id;
            $lampiranPath = $bap->lampiran_path;

            $bap->delete();

            if ($lampiranPath) {
                Storage::disk('local')->delete($lampiranPath);
            }

            LogAktivitas::record(
                'hapus_berita_acara',
                "Menghapus draft berita acara penerimaan {$noBap} untuk pengiriman #{$pengirimanId}",
                'berita_acara_penerimaan',
                $bapId
            );
        });
    }

    private function pastikanDraftDikelola(BeritaAcaraPenerimaan $bap, Pengiriman $pengiriman, User $user, string $pesanTerkunci): void
    {
        if (! $this->access->bolehMengelola($pengiriman, $user)) {
            $this->forbidden();
        }

        if (! $bap->isDraft()) {
            $this->fail($pesanTerkunci, 409);
        }
    }

    private function simpanItems(BeritaAcaraPenerimaan $bap, array $items): void
    {
        foreach ($items as $item) {
            BeritaAcaraPenerimaanItem::create([
                'berita_acara_id' => $bap->id,
                'permintaan_item_id' => $item['permintaan_item_id'] ?? null,
                'nama_obat' => trim((string) $item['nama_obat']),
                'satuan' => ! empty($item['satuan']) ? trim((string) $item['satuan']) : 'Box',
                'qty_dikirim' => (int) ($item['qty_dikirim'] ?? 0),
                'qty_diterima' => (int) $item['qty_diterima'],
                'kondisi' => $item['kondisi'],
                'catatan' => $item['catatan'] ?? null,
            ]);
        }
    }

    private function validasiPermintaanItems(array $items, ?Permintaan $permintaan): void
    {
        if (! $permintaan) {
            return;
        }

        $validIds = $permintaan->items()->pluck('id')->all();

        foreach ($items as $item) {
            if (! empty($item['permintaan_item_id']) && ! in_array((int) $item['permintaan_item_id'], $validIds, true)) {
                $this->fail('Item permintaan yang dirujuk tidak sesuai dengan pengiriman ini.', 422);
            }
        }
    }

    /** @return array{0: ?string, 1: ?string} */
    private function simpanLampiran(?UploadedFile $file): array
    {
        if (! $file) {
            return [null, null];
        }

        return [$file->store('berita-acara', 'local'), $file->getClientOriginalName()];
    }

    /** @return array{0: ?string, 1: ?string} */
    private function perbaruiLampiran(BeritaAcaraPenerimaan $bap, ?UploadedFile $file, bool $hapusLampiran): array
    {
        $path = $bap->lampiran_path;
        $nama = $bap->lampiran_nama;

        if ($hapusLampiran && $path) {
            Storage::disk('local')->delete($path);
            $path = null;
            $nama = null;
        }

        if ($file) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }

            return $this->simpanLampiran($file);
        }

        return [$path, $nama];
    }

    private function forbidden(): never
    {
        $this->fail('Akses ditolak: Anda tidak memiliki wewenang untuk melakukan operasi ini.', 403);
    }

    private function fail(string $message, int $code): never
    {
        throw new HttpResponseException(
            response()->json(['status' => 'error', 'message' => $message], $code)
        );
    }
}
