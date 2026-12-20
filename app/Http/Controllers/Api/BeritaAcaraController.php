<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBeritaAcaraRequest;
use App\Http\Requests\UpdateBeritaAcaraRequest;
use App\Models\BeritaAcaraPenerimaan;
use App\Models\BeritaAcaraPenerimaanItem;
use App\Models\LogAktivitas;
use App\Models\LogPengiriman;
use App\Models\Pengiriman;
use App\Models\Permintaan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * PBI-17: CRUD Berita Acara Penerimaan Obat (KEL-31).
 *
 * Endpoint:
 *   GET    /api/berita-acara                                  17b: riwayat penerimaan
 *   GET    /api/berita-acara/pengiriman/{pengiriman_id}       prefill form & cek status BAP untuk pengiriman
 *   GET    /api/berita-acara/{id}                             17b: detail berita acara
 *   GET    /api/berita-acara/{id}/lampiran                    unduh / lihat file lampiran pendukung
 *   POST   /api/berita-acara                                  17a: buat berita acara (status draft)
 *   PUT    /api/berita-acara/{id}                             17c: ubah jumlah diterima & kondisi (hanya draft)
 *   PATCH  /api/berita-acara/{id}/finalkan                    finalkan berita acara (mengunci data)
 *   DELETE /api/berita-acara/{id}                             17d: hapus berita acara (hanya draft)
 */
class BeritaAcaraController extends Controller
{
    private const DATETIME_FORMAT = 'Y-m-d H:i:s';

    /** @var array<int, ?Permintaan> */
    private array $permintaanCache = [];

    // ── 17b: Riwayat penerimaan ──────────────────────────────────

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = BeritaAcaraPenerimaan::with([
            'user:id,name,role',
            'items',
            'pengiriman.kurir',
            'pengiriman.persetujuan.rekomendasi.penyediaFaskes',
            'pengiriman.persetujuan.rekomendasi.permintaan.faskes',
            'pengiriman.permintaan.faskes',
        ])->orderByDesc('id');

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
                    ->orWhereHas('pengiriman', function ($pq) use ($search) {
                        $pq->where('no_surat_jalan', 'like', "%{$search}%");
                    });
            });
        }

        $records = $query->get()->filter(function (BeritaAcaraPenerimaan $bap) use ($user) {
            return $bap->pengiriman !== null && $this->bolehMelihat($bap->pengiriman, $user);
        })->values();

        return response()->json([
            'status' => 'success',
            'data' => $records->map(fn (BeritaAcaraPenerimaan $bap) => $this->format($bap, $user))->values(),
        ]);
    }

    // ── Prefill form dari pengiriman ─────────────────────────────

    public function byPengiriman(Request $request, int $pengirimanId): JsonResponse
    {
        $user = $request->user();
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

        if (! $this->bolehMelihat($pengiriman, $user)) {
            return $this->forbidden();
        }

        $bap = $pengiriman->beritaAcara;
        $sudahDiterima = $this->sudahDiterima($pengiriman);
        $bolehKelola = $this->bolehMengelola($pengiriman, $user);

        return response()->json([
            'status' => 'success',
            'data' => [
                'pengiriman_id' => $pengiriman->id,
                'info' => $this->infoPengiriman($pengiriman),
                'barang_diterima' => $sudahDiterima,
                'default_items' => $this->defaultItems($pengiriman),
                'berita_acara' => $bap ? $this->format($bap, $user) : null,
                'izin' => [
                    'boleh_buat' => $bolehKelola && $sudahDiterima && $bap === null,
                    'boleh_ubah' => $bolehKelola && $bap !== null && $bap->isDraft(),
                    'boleh_finalkan' => $bolehKelola && $bap !== null && $bap->isDraft(),
                    'boleh_hapus' => $bolehKelola && $bap !== null && $bap->isDraft(),
                ],
            ],
        ]);
    }

    // ── 17b: Detail satu berita acara ────────────────────────────

    public function show(Request $request, int $id): JsonResponse
    {
        $bap = BeritaAcaraPenerimaan::with([
            'user:id,name,role',
            'items',
            'pengiriman.kurir',
            'pengiriman.persetujuan.rekomendasi.penyediaFaskes',
            'pengiriman.persetujuan.rekomendasi.permintaan.faskes',
            'pengiriman.permintaan.faskes',
        ])->findOrFail($id);

        if (! $this->bolehMelihat($bap->pengiriman, $request->user())) {
            return $this->forbidden();
        }

        return response()->json([
            'status' => 'success',
            'data' => $this->format($bap, $request->user()),
        ]);
    }

    // ── Lampiran pendukung ───────────────────────────────────────

    public function lampiran(Request $request, int $id): StreamedResponse|JsonResponse
    {
        $bap = BeritaAcaraPenerimaan::with([
            'pengiriman.persetujuan.rekomendasi.permintaan',
            'pengiriman.permintaan',
        ])->findOrFail($id);

        if (! $this->bolehMelihat($bap->pengiriman, $request->user())) {
            return $this->forbidden();
        }

        if (! $bap->lampiran_path || ! Storage::disk('local')->exists($bap->lampiran_path)) {
            return $this->error('Lampiran berita acara tidak ditemukan.', 404);
        }

        $namaFile = $bap->lampiran_nama ?: basename($bap->lampiran_path);

        if ($request->boolean('download')) {
            return Storage::disk('local')->download($bap->lampiran_path, $namaFile);
        }

        return Storage::disk('local')->response($bap->lampiran_path, $namaFile);
    }

    // ── 17a: Buat berita acara (draft) ───────────────────────────

    public function store(StoreBeritaAcaraRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();

        return DB::transaction(function () use ($request, $data, $user) {
            $pengiriman = Pengiriman::lockForUpdate()->findOrFail($data['pengiriman_id']);

            if (! $this->bolehMengelola($pengiriman, $user)) {
                return $this->forbidden();
            }

            if (! $this->sudahDiterima($pengiriman)) {
                return $this->error(
                    'Berita acara penerimaan hanya dapat dibuat setelah status pengiriman mencapai "Barang Diterima".',
                    422
                );
            }

            if (BeritaAcaraPenerimaan::where('pengiriman_id', $pengiriman->id)->exists()) {
                return $this->error('Pengiriman ini sudah memiliki berita acara penerimaan.', 409);
            }

            $permintaan = $this->permintaanTerkait($pengiriman);
            if ($err = $this->validasiPermintaanItems($data['items'], $permintaan)) {
                return $err;
            }

            $lampiranPath = null;
            $lampiranNama = null;
            if ($request->hasFile('lampiran')) {
                $file = $request->file('lampiran');
                $lampiranPath = $file->store('berita-acara', 'local');
                $lampiranNama = $file->getClientOriginalName();
            }

            $bap = BeritaAcaraPenerimaan::create([
                'pengiriman_id' => $pengiriman->id,
                'user_id' => $user->id,
                'no_berita_acara' => BeritaAcaraPenerimaan::generateNoBeritaAcara(),
                'tgl_penerimaan' => isset($data['tgl_penerimaan'])
                    ? Carbon::parse($data['tgl_penerimaan'])
                    : now(),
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

            $bap->load([
                'user:id,name,role',
                'items',
                'pengiriman.kurir',
                'pengiriman.persetujuan.rekomendasi.penyediaFaskes',
                'pengiriman.persetujuan.rekomendasi.permintaan.faskes',
                'pengiriman.permintaan.faskes',
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Draft berita acara penerimaan berhasil dibuat.',
                'data' => $this->format($bap, $user),
            ], 201);
        });
    }

    // ── 17c: Ubah berita acara (hanya selama draft) ──────────────

    public function update(UpdateBeritaAcaraRequest $request, int $id): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();

        return DB::transaction(function () use ($request, $data, $user, $id) {
            $bap = BeritaAcaraPenerimaan::lockForUpdate()->findOrFail($id);
            $pengiriman = Pengiriman::findOrFail($bap->pengiriman_id);

            if (! $this->bolehMengelola($pengiriman, $user)) {
                return $this->forbidden();
            }

            if (! $bap->isDraft()) {
                return $this->error('Berita acara yang sudah final terkunci dan tidak dapat diubah.', 409);
            }

            $permintaan = $this->permintaanTerkait($pengiriman);
            if ($err = $this->validasiPermintaanItems($data['items'], $permintaan)) {
                return $err;
            }

            $lampiranPath = $bap->lampiran_path;
            $lampiranNama = $bap->lampiran_nama;

            if ($request->boolean('hapus_lampiran') && $lampiranPath) {
                Storage::disk('local')->delete($lampiranPath);
                $lampiranPath = null;
                $lampiranNama = null;
            }

            if ($request->hasFile('lampiran')) {
                if ($lampiranPath) {
                    Storage::disk('local')->delete($lampiranPath);
                }
                $file = $request->file('lampiran');
                $lampiranPath = $file->store('berita-acara', 'local');
                $lampiranNama = $file->getClientOriginalName();
            }

            $bap->update([
                'tgl_penerimaan' => isset($data['tgl_penerimaan'])
                    ? Carbon::parse($data['tgl_penerimaan'])
                    : $bap->tgl_penerimaan,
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

            $bap->load([
                'user:id,name,role',
                'items',
                'pengiriman.kurir',
                'pengiriman.persetujuan.rekomendasi.penyediaFaskes',
                'pengiriman.persetujuan.rekomendasi.permintaan.faskes',
                'pengiriman.permintaan.faskes',
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Draft berita acara penerimaan berhasil diperbarui.',
                'data' => $this->format($bap, $user),
            ]);
        });
    }

    // ── Finalkan berita acara (draft -> final) ───────────────────

    public function finalkan(Request $request, int $id): JsonResponse
    {
        $user = $request->user();

        return DB::transaction(function () use ($user, $id) {
            $bap = BeritaAcaraPenerimaan::lockForUpdate()->findOrFail($id);
            $pengiriman = Pengiriman::lockForUpdate()->findOrFail($bap->pengiriman_id);

            if (! $this->bolehMengelola($pengiriman, $user)) {
                return $this->forbidden();
            }

            if (! $bap->isDraft()) {
                return $this->error('Berita acara penerimaan sudah berstatus final.', 409);
            }

            if (! $bap->items()->exists()) {
                return $this->error('Berita acara harus memiliki minimal satu item sebelum difinalkan.', 422);
            }

            $bap->update([
                'status' => BeritaAcaraPenerimaan::STATUS_FINAL,
                'finalized_at' => now(),
            ]);

            $permintaan = $this->permintaanTerkait($pengiriman);
            if ($permintaan) {
                $permintaan->update(['status' => Permintaan::STATUS_DITERIMA]);
            }

            LogAktivitas::record(
                'finalkan_berita_acara',
                "Memfinalkan berita acara penerimaan {$bap->no_berita_acara} untuk pengiriman #{$pengiriman->id}",
                'berita_acara_penerimaan',
                $bap->id
            );

            $bap->load([
                'user:id,name,role',
                'items',
                'pengiriman.kurir',
                'pengiriman.persetujuan.rekomendasi.penyediaFaskes',
                'pengiriman.persetujuan.rekomendasi.permintaan.faskes',
                'pengiriman.permintaan.faskes',
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Berita acara penerimaan berhasil difinalkan dan data sekarang terkunci.',
                'data' => $this->format($bap, $user),
            ]);
        });
    }

    // ── 17d: Hapus berita acara (hanya selama draft) ─────────────

    public function destroy(Request $request, int $id): JsonResponse
    {
        $user = $request->user();

        return DB::transaction(function () use ($user, $id) {
            $bap = BeritaAcaraPenerimaan::lockForUpdate()->findOrFail($id);
            $pengiriman = Pengiriman::findOrFail($bap->pengiriman_id);

            if (! $this->bolehMengelola($pengiriman, $user)) {
                return $this->forbidden();
            }

            if (! $bap->isDraft()) {
                return $this->error('Berita acara yang sudah final tidak dapat dihapus.', 409);
            }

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

            return response()->json([
                'status' => 'success',
                'message' => 'Draft berita acara penerimaan berhasil dihapus.',
            ]);
        });
    }

    // ── Helper internal ──────────────────────────────────────────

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

    private function validasiPermintaanItems(array $items, ?Permintaan $permintaan): ?JsonResponse
    {
        if (! $permintaan) {
            return null;
        }

        $validIds = $permintaan->items()->pluck('id')->all();

        foreach ($items as $item) {
            if (! empty($item['permintaan_item_id']) && ! in_array((int) $item['permintaan_item_id'], $validIds, true)) {
                return $this->error('Item permintaan yang dirujuk tidak sesuai dengan pengiriman ini.', 422);
            }
        }

        return null;
    }

    private function sudahDiterima(Pengiriman $pengiriman): bool
    {
        $terakhir = LogPengiriman::terakhirUntuk($pengiriman->id);

        return $terakhir?->status === LogPengiriman::STATUS_DITERIMA
            || $pengiriman->status === Pengiriman::STATUS_DITERIMA;
    }

    private function penyediaFaskesId(Pengiriman $pengiriman): ?int
    {
        $id = $pengiriman->persetujuan?->rekomendasi?->penyedia_faskes_id;

        return $id !== null ? (int) $id : null;
    }

    private function permintaanTerkait(Pengiriman $pengiriman): ?Permintaan
    {
        if (! array_key_exists($pengiriman->id, $this->permintaanCache)) {
            $this->permintaanCache[$pengiriman->id] = $pengiriman->persetujuan?->rekomendasi?->permintaan
                ?? Permintaan::where('pengiriman_id', $pengiriman->id)->first();
        }

        return $this->permintaanCache[$pengiriman->id];
    }

    private function tujuanFaskesId(Pengiriman $pengiriman): ?int
    {
        $id = $this->permintaanTerkait($pengiriman)?->faskes_id;

        return $id !== null ? (int) $id : null;
    }

    /**
     * Admin & Dinkes: melihat semua berita acara.
     * Faskes & Penyedia: hanya berita acara pada pengiriman yang melibatkan faskes miliknya.
     */
    private function bolehMelihat(Pengiriman $pengiriman, User $user): bool
    {
        if ($user->hasRole(['admin', 'dinkes'])) {
            return true;
        }

        if (! $user->hasRole(['faskes', 'penyedia'])) {
            return false;
        }

        $faskesId = $user->faskes_id !== null ? (int) $user->faskes_id : null;

        if ($faskesId === null) {
            return false;
        }

        return $this->penyediaFaskesId($pengiriman) === $faskesId
            || $this->tujuanFaskesId($pengiriman) === $faskesId;
    }

    /**
     * Hanya faskes peminta (tujuan) yang berhak membuat, mengubah, memfinalkan, dan menghapus berita acara.
     */
    private function bolehMengelola(Pengiriman $pengiriman, User $user): bool
    {
        if (! $user->hasRole('faskes')) {
            return false;
        }

        $faskesId = $user->faskes_id !== null ? (int) $user->faskes_id : null;

        if ($faskesId === null) {
            return false;
        }

        return $this->tujuanFaskesId($pengiriman) === $faskesId;
    }

    private function defaultItems(Pengiriman $pengiriman): array
    {
        $permintaan = $this->permintaanTerkait($pengiriman);
        $permintaan?->loadMissing('items');

        if ($permintaan && $permintaan->items->isNotEmpty()) {
            return $permintaan->items->map(fn ($item) => [
                'permintaan_item_id' => $item->id,
                'nama_obat' => $item->nama_obat,
                'satuan' => $item->satuan,
                'qty_dikirim' => (int) $item->qty,
                'qty_diterima' => (int) $item->qty,
                'kondisi' => BeritaAcaraPenerimaanItem::KONDISI_BAIK,
                'catatan' => '',
            ])->values()->all();
        }

        $penawaranItem = $pengiriman->persetujuan?->rekomendasi?->penawaranItem;
        if ($penawaranItem) {
            $penawaranItem->loadMissing('obat');

            return [[
                'permintaan_item_id' => null,
                'nama_obat' => $penawaranItem->obat?->nama_obat ?? 'Obat Distribusi',
                'satuan' => $penawaranItem->obat?->satuan ?? 'Box',
                'qty_dikirim' => (int) $penawaranItem->jumlah,
                'qty_diterima' => (int) $penawaranItem->jumlah,
                'kondisi' => BeritaAcaraPenerimaanItem::KONDISI_BAIK,
                'catatan' => '',
            ]];
        }

        return [];
    }

    private function infoPengiriman(Pengiriman $pengiriman): array
    {
        $pengiriman->loadMissing(['kurir', 'persetujuan.rekomendasi.penyediaFaskes']);
        $permintaan = $this->permintaanTerkait($pengiriman);
        $permintaan?->loadMissing('faskes');
        $kurir = $pengiriman->kurir;

        return [
            'id' => $pengiriman->id,
            'no_surat_jalan' => $pengiriman->no_surat_jalan,
            'status_pengiriman' => $pengiriman->status,
            'tgl_kirim' => $pengiriman->tgl_kirim?->format(self::DATETIME_FORMAT),
            'estimasi_tiba' => $pengiriman->estimasi_tiba?->format(self::DATETIME_FORMAT),
            'dari' => $pengiriman->persetujuan?->rekomendasi?->penyediaFaskes?->nama_faskes,
            'menuju' => $permintaan?->faskes?->nama_faskes,
            'kurir' => $kurir ? [
                'nama' => $kurir->nama_kurir,
                'jenis_kendaraan' => $kurir->jenis_kendaraan,
                'plat_nomor' => $kurir->plat_nomor,
                'telepon' => $kurir->nomor_telepon,
            ] : null,
        ];
    }

    private function format(BeritaAcaraPenerimaan $bap, User $user): array
    {
        $pengiriman = $bap->pengiriman;
        $bolehKelola = $pengiriman ? $this->bolehMengelola($pengiriman, $user) : false;
        $items = $bap->items;

        return [
            'id' => $bap->id,
            'pengiriman_id' => $bap->pengiriman_id,
            'no_berita_acara' => $bap->no_berita_acara,
            'tgl_penerimaan' => $bap->tgl_penerimaan?->format(self::DATETIME_FORMAT),
            'status' => $bap->status,
            'status_label' => $bap->status_label,
            'finalized_at' => $bap->finalized_at?->format(self::DATETIME_FORMAT),
            'catatan' => $bap->catatan,
            'lampiran' => $bap->lampiran_path ? [
                'nama' => $bap->lampiran_nama ?: basename($bap->lampiran_path),
                'url' => url("/api/berita-acara/{$bap->id}/lampiran"),
                'download_url' => url("/api/berita-acara/{$bap->id}/lampiran?download=1"),
            ] : null,
            'dibuat_oleh' => $bap->user ? [
                'id' => $bap->user->id,
                'name' => $bap->user->name,
                'role' => $bap->user->role,
            ] : null,
            'info' => $pengiriman ? $this->infoPengiriman($pengiriman) : null,
            'ringkasan' => [
                'jumlah_baris' => $items->count(),
                'total_dikirim' => (int) $items->sum('qty_dikirim'),
                'total_diterima' => (int) $items->sum('qty_diterima'),
                'total_baik' => (int) $items->where('kondisi', BeritaAcaraPenerimaanItem::KONDISI_BAIK)->sum('qty_diterima'),
                'total_rusak' => (int) $items->where('kondisi', BeritaAcaraPenerimaanItem::KONDISI_RUSAK)->sum('qty_diterima'),
            ],
            'items' => $items->map(fn (BeritaAcaraPenerimaanItem $item) => [
                'id' => $item->id,
                'permintaan_item_id' => $item->permintaan_item_id,
                'nama_obat' => $item->nama_obat,
                'satuan' => $item->satuan,
                'qty_dikirim' => $item->qty_dikirim,
                'qty_diterima' => $item->qty_diterima,
                'kondisi' => $item->kondisi,
                'kondisi_label' => $item->kondisi_label,
                'catatan' => $item->catatan,
            ])->values(),
            'izin' => [
                'boleh_ubah' => $bolehKelola && $bap->isDraft(),
                'boleh_finalkan' => $bolehKelola && $bap->isDraft(),
                'boleh_hapus' => $bolehKelola && $bap->isDraft(),
                'boleh_lapor_bermasalah' => $bolehKelola && $bap->isFinal(),
            ],
            'created_at' => $bap->created_at?->format(self::DATETIME_FORMAT),
            'updated_at' => $bap->updated_at?->format(self::DATETIME_FORMAT),
        ];
    }

    private function forbidden(): JsonResponse
    {
        return $this->error('Akses ditolak: Anda tidak memiliki wewenang untuk melakukan operasi ini.', 403);
    }

    private function error(string $message, int $code): JsonResponse
    {
        return response()->json(['status' => 'error', 'message' => $message], $code);
    }
}
