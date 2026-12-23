<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRekomendasiRequest;
use App\Http\Requests\UpdateRekomendasiRequest;
use App\Models\Faskes;
use App\Models\Inbox;
use App\Models\LogAktivitas;
use App\Models\PenawaranItem;
use App\Models\Permintaan;
use App\Models\Persetujuan;
use App\Models\Rekomendasi;
use App\Models\User;
use App\Services\RekomendasiDistribusiService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RekomendasiController extends Controller
{
    public function __construct(
        private readonly RekomendasiDistribusiService $rekomendasiService
    ) {}

    public function rekomendasiDistribusi(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($guardError = $this->guardActiveAccount($user)) {
            return $guardError;
        }

        $query = Permintaan::with([
            'faskes.wilayah',
            'urgensi',
            'items',
        ]);

        if ($user->hasRole('faskes')) {
            $query->where('faskes_id', $user->faskes_id);
        }

        if ($request->filled('permintaan_id')) {
            $query->where('id', (int) $request->query('permintaan_id'));
        }

        if ($request->filled('urgensi_id')) {
            $query->where('urgensi_id', (int) $request->query('urgensi_id'));
        }

        if ($request->filled('wilayah_id')) {
            $wilayahId = (int) $request->query('wilayah_id');
            $query->whereHas('faskes', function ($faskesQuery) use ($wilayahId) {
                $faskesQuery->where('wilayah_id', $wilayahId);
            });
        }

        if ($request->filled('status') && $request->query('status') !== 'all') {
            $query->where('status', $request->query('status'));
        } elseif (! $request->filled('status')) {
            $query->whereIn('status', ['diajukan', 'diproses']);
        }

        if ($request->filled('search')) {
            $search = '%' . trim((string) $request->query('search')) . '%';
            $query->where(function ($q) use ($search) {
                $q->whereHas('faskes', function ($faskesQuery) use ($search) {
                    $faskesQuery->where('nama_faskes', 'like', $search);
                })->orWhereHas('items', function ($itemQuery) use ($search) {
                    $itemQuery->where('nama_obat', 'like', $search);
                });
            });
        }

        $permintaanList = $query->latest()->get();
        $hasil = $this->rekomendasiService->ringkasanPermintaanDenganKandidat($permintaanList);

        return response()->json([
            'status' => 'success',
            'message' => 'Rekomendasi pencocokan distribusi obat berhasil dihitung.',
            'data' => $hasil,
        ]);
    }

    public function forPermintaan(Request $request, int $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($guardError = $this->guardActiveAccount($user)) {
            return $guardError;
        }

        $query = Permintaan::with(['faskes.wilayah', 'urgensi', 'items']);

        if ($user->hasRole('faskes')) {
            $query->where('faskes_id', $user->faskes_id);
        }

        $permintaan = $query->find($id);

        if (! $permintaan) {
            return response()->json([
                'status' => 'error',
                'message' => "Dokumen permintaan dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        $kandidat = $this->rekomendasiService->cariKandidatUntukPermintaan($permintaan);
        $rekomendasiTersimpan = Rekomendasi::with(['penyediaFaskes.wilayah', 'penawaranItem.obat',
            'penawaranItem.stok', 'dinkesUser:id,name,role'])
            ->where('permintaan_id', $permintaan->id)
            ->latest()
            ->get();

        return response()->json([
            'status' => 'success',
            'message' => 'Pencocokan stok surplus untuk permintaan berhasil dilakukan.',
            'data' => [
                'permintaan' => $permintaan,
                'total_kandidat' => count($kandidat),
                'kandidat_penyedia' => $kandidat,
                'rekomendasi_tersimpan' => $rekomendasiTersimpan,
            ],
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($guardError = $this->guardActiveAccount($user)) {
            return $guardError;
        }

        $query = Rekomendasi::with([
            'permintaan.faskes.wilayah',
            'permintaan.urgensi',
            'permintaan.items',
            'penyediaFaskes.wilayah',
            'penawaranItem.obat',
            'penawaranItem.stok',
            'dinkesUser:id,name,role',
            'latestPersetujuan.pengiriman:id,persetujuan_id,no_surat_jalan,status',
        ]);

        if ($user->hasRole('penyedia')) {
            $query->where('penyedia_faskes_id', $user->faskes_id);
        } elseif ($user->hasRole('faskes')) {
            $faskesId = $user->faskes_id;
            $query->where(function ($q) use ($faskesId) {
                $q->where('penyedia_faskes_id', $faskesId)
                    ->orWhereHas('permintaan', function ($permQuery) use ($faskesId) {
                        $permQuery->where('faskes_id', $faskesId);
                    });
            });
        }

        if ($request->filled('permintaan_id')) {
            $query->where('permintaan_id', (int) $request->query('permintaan_id'));
        }

        if ($request->filled('penyedia_faskes_id')) {
            $query->where('penyedia_faskes_id', (int) $request->query('penyedia_faskes_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        if ($request->filled('urgensi_id')) {
            $urgensiId = (int) $request->query('urgensi_id');
            $query->whereHas('permintaan', function ($q) use ($urgensiId) {
                $q->where('urgensi_id', $urgensiId);
            });
        }

        if ($request->filled('wilayah_id')) {
            $wilayahId = (int) $request->query('wilayah_id');
            $query->where(function ($q) use ($wilayahId) {
                $q->whereHas('penyediaFaskes', fn ($f) => $f->where('wilayah_id', $wilayahId))
                    ->orWhereHas('permintaan.faskes', fn ($f) => $f->where('wilayah_id', $wilayahId));
            });
        }

        if ($request->filled('search')) {
            $searchTerm = '%' . trim((string) $request->query('search')) . '%';
            $query->where(function ($q) use ($searchTerm) {
                $q->whereHas('penyediaFaskes', fn ($f) => $f->where('nama_faskes', 'like', $searchTerm))
                    ->orWhereHas('permintaan.faskes', fn ($f) => $f->where('nama_faskes', 'like', $searchTerm));
            });
        }

        $rekomendasi = $query->latest()->get();

        return response()->json([
            'status' => 'success',
            'message' => 'Daftar rekomendasi distribusi berhasil diambil.',
            'data' => $rekomendasi,
        ]);
    }

    public function store(StoreRekomendasiRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();

        $permintaan = Permintaan::with(['faskes', 'urgensi', 'items'])->find($validated['permintaan_id']);
        $penyedia = Faskes::find($validated['penyedia_faskes_id']);

        if (! $permintaan || ! $penyedia) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data permintaan atau fasilitas kesehatan penyedia tidak ditemukan.',
            ], 404);
        }

        if ($permintaan->faskes_id === (int) $validated['penyedia_faskes_id']) {
            return response()->json([
                'status' => 'error',
                'message' => 'Fasilitas kesehatan peminta tidak dapat ditunjuk sebagai penyedia untuk permintaannya sendiri.',
            ], 422);
        }

        if ($permintaan->status === Permintaan::STATUS_DITERIMA) {
            return response()->json([
                'status' => 'error',
                'message' => 'Permintaan darurat ini sudah diterima dan selesai.',
            ], 422);
        }

        $duplicateExists = Rekomendasi::where('permintaan_id', $permintaan->id)
            ->where('penyedia_faskes_id', $penyedia->id)
            ->where('penawaran_item_id', $validated['penawaran_item_id'] ?? null)
            ->where('status', '!=', Rekomendasi::STATUS_DITOLAK)
            ->exists();

        if ($duplicateExists) {
            return response()->json([
                'status' => 'error',
                'message' => 'Rekomendasi distribusi untuk kombinasi permintaan, penyedia, dan item penawaran ini sudah diterbitkan.',
            ], 422);
        }

        $penawaranItem = null;
        $qtyDiminta = $permintaan->items->first()?->qty ?? 1;

        if (! empty($validated['penawaran_item_id'])) {
            $penawaranItem = PenawaranItem::with(['penawaran', 'obat'])->find($validated['penawaran_item_id']);

            if (! $penawaranItem || (int) $penawaranItem->penawaran?->faskes_id !== $penyedia->id) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Item penawaran surplus tidak sesuai dengan fasilitas kesehatan penyedia yang dipilih.',
                ], 422);
            }

            if ($penawaranItem->tgl_kadaluwarsa && Carbon::parse($penawaranItem->tgl_kadaluwarsa)->lt(Carbon::today())) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Item penawaran surplus sudah melewati tanggal kedaluwarsa.',
                ], 422);
            }

            $matchedItem = $permintaan->items->first(function ($item) use ($penawaranItem) {
                return $penawaranItem->obat
                    && mb_strtolower(trim($item->nama_obat)) === mb_strtolower(trim($penawaranItem->obat->nama_obat));
            });

            if ($matchedItem) {
                $qtyDiminta = $matchedItem->qty;
            }
        }

        $skor = $this->rekomendasiService->hitungSkor(
            $permintaan,
            $permintaan->faskes,
            $penyedia,
            $penawaranItem,
            $qtyDiminta
        );

        $rekomendasi = DB::transaction(function () use ($permintaan, $penyedia, $penawaranItem, $user, $skor, $validated) {
            $rekomendasi = Rekomendasi::create([
                'permintaan_id' => $permintaan->id,
                'penyedia_faskes_id' => $penyedia->id,
                'penawaran_item_id' => $penawaranItem?->id,
                'dinkes_user_id' => $user->id,
                'skor_kecocokan' => $skor['total'],
                'catatan' => $validated['catatan'] ?? "Rekomendasi distribusi dari {$penyedia->nama_faskes} untuk {$permintaan->faskes->nama_faskes}.",
                'status' => Rekomendasi::STATUS_MENUNGGU,
            ]);

            if ($permintaan->status === Permintaan::STATUS_DIAJUKAN) {
                $permintaan->update(['status' => Permintaan::STATUS_DIPROSES]);
            }

            return $rekomendasi;
        });

        $rekomendasi->load([
            'permintaan.faskes.wilayah',
            'permintaan.urgensi',
            'permintaan.items',
            'penyediaFaskes.wilayah',
            'penawaranItem.obat',
            'penawaranItem.stok',
            'dinkesUser:id,name,role',
        ]);

        $this->notifyPenyediaViaInbox($user, $rekomendasi, $permintaan, $penyedia, $penawaranItem);

        LogAktivitas::record(
            'BUAT_REKOMENDASI_DISTRIBUSI',
            "Menerbitkan rekomendasi distribusi #{$rekomendasi->id} (Permintaan #{$permintaan->id} [{$permintaan->faskes->nama_faskes}] ke penyedia [{$penyedia->nama_faskes}] dengan skor {$skor['total']}).",
            'rekomendasi',
            $rekomendasi->id,
            $user->id,
            $user->faskes_id
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Rekomendasi distribusi berhasil dibuat.',
            'data' => $rekomendasi,
        ], 201);
    }

    /**
     * Kirim pemberitahuan otomatis ke kotak masuk (Inbox) seluruh akun aktif milik faskes penyedia
     * agar permintaan bantuan yang masuk segera terlihat dan dapat disetujui/ditolak.
     */
    private function notifyPenyediaViaInbox(
        User $pengirim,
        Rekomendasi $rekomendasi,
        Permintaan $permintaan,
        Faskes $penyedia,
        ?PenawaranItem $penawaranItem
    ): void {
        // Kirim ke seluruh akun aktif pada fasilitas penyedia. Beberapa data akun
        // lama menggunakan role 'faskes' meskipun bertindak sebagai penyedia.
        // Akun Dinkes/Admin tidak boleh menjadi penerima notifikasi operasional ini.
        $penerimaList = User::where('faskes_id', $penyedia->id)
            ->where('is_active', true)
            ->whereNotIn('role', ['admin', 'dinkes'])
            ->where('id', '!=', $pengirim->id)
            ->get(['id']);

        if ($penerimaList->isEmpty()) {
            return;
        }

        $namaPeminta = $permintaan->faskes?->nama_faskes ?? 'Fasilitas Kesehatan';
        $urgensi = $permintaan->urgensi?->nama_level ?? '-';
        $obatList = $permintaan->items
            ->map(fn ($it) => "{$it->nama_obat} ({$it->qty} {$it->satuan})")
            ->implode(', ');
        if ($obatList === '') {
            $obatList = $penawaranItem?->obat?->nama_obat ?? '-';
        }

        $subjek = "[Permintaan Bantuan] Rekomendasi #{$rekomendasi->id} - {$namaPeminta}";
        $isi = "Terdapat permintaan bantuan obat darurat baru yang ditujukan kepada {$penyedia->nama_faskes}.\n\n"
            . "Rekomendasi : #{$rekomendasi->id}\n"
            . "Peminta     : {$namaPeminta}\n"
            . "Urgensi     : {$urgensi}\n"
            . "Kebutuhan   : {$obatList}\n"
            . "Skor Cocok  : {$rekomendasi->skor_kecocokan}\n\n"
            . "Buka Persetujuan Bantuan untuk memilih Setujui atau Tidak Setuju. Setelah keputusan disimpan, surat keterangan dapat ditinjau dan dicetak. "
            . "Surat Keterangan Bersedia/Tidak Bersedia akan otomatis diterbitkan sesuai keputusan Anda.";

        foreach ($penerimaList as $penerima) {
            Inbox::create([
                'pengirim_id' => $pengirim->id,
                'penerima_id' => $penerima->id,
                'subjek' => $subjek,
                'isi' => $isi,
                'is_read' => false,
            ]);
        }
    }

    public function show(Request $request, int $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($guardError = $this->guardActiveAccount($user)) {
            return $guardError;
        }

        $query = Rekomendasi::with([
            'permintaan.faskes.wilayah',
            'permintaan.urgensi',
            'permintaan.items',
            'penyediaFaskes.wilayah',
            'penawaranItem.obat',
            'penawaranItem.stok',
            'dinkesUser:id,name,role',
            'latestPersetujuan.pengiriman:id,persetujuan_id,no_surat_jalan,status',
        ]);

        if ($user->hasRole('penyedia')) {
            $query->where('penyedia_faskes_id', $user->faskes_id);
        } elseif ($user->hasRole('faskes')) {
            $faskesId = $user->faskes_id;
            $query->where(function ($q) use ($faskesId) {
                $q->where('penyedia_faskes_id', $faskesId)
                    ->orWhereHas('permintaan', fn ($permQuery) => $permQuery->where('faskes_id', $faskesId));
            });
        }

        $rekomendasi = $query->find($id);

        if (! $rekomendasi) {
            return response()->json([
                'status' => 'error',
                'message' => "Rekomendasi distribusi dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Detail rekomendasi distribusi berhasil diambil.',
            'data' => $rekomendasi,
        ]);
    }

    public function update(UpdateRekomendasiRequest $request, int $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();

        $rekomendasi = Rekomendasi::with(['penyediaFaskes', 'permintaan.faskes', 'permintaan.urgensi', 'permintaan.items'])->find($id);

        if (! $rekomendasi) {
            return response()->json([
                'status' => 'error',
                'message' => "Rekomendasi distribusi dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        if ($rekomendasi->latestPersetujuan()->exists()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Rekomendasi tidak dapat dialihkan setelah penyedia memberikan tanggapan. Batalkan persetujuan terlebih dahulu jika belum ada surat jalan.',
            ], 422);
        }

        if ($rekomendasi->permintaan->faskes_id === (int) $validated['penyedia_faskes_id']) {
            return response()->json([
                'status' => 'error',
                'message' => 'Fasilitas kesehatan peminta tidak dapat ditunjuk sebagai penyedia untuk permintaannya sendiri.',
            ], 422);
        }

        $oldPenyedia = $rekomendasi->penyediaFaskes?->nama_faskes ?? 'Tidak ada';
        $newPenyedia = Faskes::find($validated['penyedia_faskes_id']);
        $penawaranItem = ! empty($validated['penawaran_item_id'])
            ? PenawaranItem::find($validated['penawaran_item_id'])
            : $rekomendasi->penawaranItem;

        $skor = $this->rekomendasiService->hitungSkor(
            $rekomendasi->permintaan,
            $rekomendasi->permintaan->faskes,
            $newPenyedia,
            $penawaranItem,
            $rekomendasi->permintaan->items->first()?->qty ?? 1
        );

        $payload = [
            'penyedia_faskes_id' => $newPenyedia->id,
            'penawaran_item_id' => $penawaranItem?->id,
            'skor_kecocokan' => $skor['total'],
        ];

        if (array_key_exists('catatan', $validated)) {
            $payload['catatan'] = $validated['catatan'];
        }

        $rekomendasi->update($payload);

        $rekomendasi->load([
            'permintaan.faskes.wilayah',
            'permintaan.urgensi',
            'permintaan.items',
            'penyediaFaskes.wilayah',
            'penawaranItem.obat',
            'penawaranItem.stok',
            'dinkesUser:id,name,role',
        ]);

        LogAktivitas::record(
            'UPDATE_REKOMENDASI_DISTRIBUSI',
            "Memperbarui rekomendasi distribusi #{$id} dari '{$oldPenyedia}' menjadi '{$newPenyedia->nama_faskes}'.",
            'rekomendasi',
            $rekomendasi->id,
            $user->id,
            $user->faskes_id
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Rekomendasi distribusi berhasil diperbarui.',
            'data' => $rekomendasi,
        ]);
    }

    public function updateStatus(Request $request, int $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($guardError = $this->guardActiveAccount($user)) {
            return $guardError;
        }

        $rekomendasi = Rekomendasi::with(['penyediaFaskes', 'permintaan.faskes'])->find($id);

        if (! $rekomendasi) {
            return response()->json([
                'status' => 'error',
                'message' => "Rekomendasi distribusi dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        if (! $user->hasRole(['faskes', 'penyedia']) || $rekomendasi->penyedia_faskes_id !== $user->faskes_id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akses ditolak: hanya fasilitas penyedia yang ditunjuk yang dapat memberikan tanggapan rekomendasi ini.',
            ], 403);
        }

        if ($rekomendasi->persetujuan()->whereHas('pengiriman')->exists()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Status rekomendasi tidak dapat diubah setelah surat jalan diterbitkan.',
            ], 422);
        }

        $validated = $request->validate([
            'status' => [
                'required',
                'string',
                Rule::in([Rekomendasi::STATUS_DISETUJUI, Rekomendasi::STATUS_DITOLAK]),
            ],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ], [
            'status.required' => 'Status keputusan wajib dipilih.',
            'status.in' => 'Status keputusan harus disetujui atau ditolak.',
        ]);

        DB::transaction(function () use ($rekomendasi, $validated, $user) {
            $catatan = $validated['catatan'] ?? $rekomendasi->catatan;

            $rekomendasi->update([
                'status' => $validated['status'],
                'catatan' => $catatan,
            ]);

            Persetujuan::updateOrCreate(
                ['rekomendasi_id' => $rekomendasi->id],
                [
                    'user_id' => $user->id,
                    'status' => $validated['status'],
                    'catatan' => $catatan,
                ]
            );

            $permintaan = $rekomendasi->permintaan;
            if ($permintaan && ! in_array($permintaan->status, [Permintaan::STATUS_DIKIRIM, Permintaan::STATUS_DITERIMA], true)) {
                $hasApprovedRecommendation = Rekomendasi::where('permintaan_id', $permintaan->id)
                    ->where('status', Rekomendasi::STATUS_DISETUJUI)
                    ->exists();

                $nextStatus = $hasApprovedRecommendation
                    ? Permintaan::STATUS_DISETUJUI
                    : Permintaan::STATUS_DIPROSES;

                if ($permintaan->status !== $nextStatus) {
                    $permintaan->update(['status' => $nextStatus]);
                }
            }
        });

        $aksi = $validated['status'] === Rekomendasi::STATUS_DISETUJUI
            ? 'SETUJUI_REKOMENDASI_DISTRIBUSI'
            : 'TOLAK_REKOMENDASI_DISTRIBUSI';

        LogAktivitas::record(
            $aksi,
            "Mengubah status rekomendasi distribusi #{$id} menjadi '{$validated['status']}'.",
            'rekomendasi',
            $rekomendasi->id,
            $user->id,
            $user->faskes_id
        );

        $rekomendasi->load([
            'permintaan.faskes.wilayah',
            'permintaan.urgensi',
            'penyediaFaskes.wilayah',
            'penawaranItem.obat',
            'penawaranItem.stok',
            'dinkesUser:id,name,role',
        ]);

        return response()->json([
            'status' => 'success',
            'message' => "Status rekomendasi distribusi berhasil diubah menjadi {$validated['status']}.",
            'data' => $rekomendasi,
        ]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($guardError = $this->guardActiveAccount($user)) {
            return $guardError;
        }

        $rekomendasi = Rekomendasi::with(['penyediaFaskes'])->find($id);

        if (! $rekomendasi) {
            return response()->json([
                'status' => 'error',
                'message' => "Rekomendasi distribusi dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        if ($rekomendasi->persetujuan()->whereHas('pengiriman')->exists()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Rekomendasi distribusi tidak dapat dihapus karena surat jalan pengiriman sudah diterbitkan.',
            ], 422);
        }

        $namaPenyedia = $rekomendasi->penyediaFaskes?->nama_faskes ?? "ID {$rekomendasi->penyedia_faskes_id}";
        $permintaanId = $rekomendasi->permintaan_id;

        LogAktivitas::record(
            'HAPUS_REKOMENDASI_DISTRIBUSI',
            "Menghapus rekomendasi distribusi #{$id} untuk penyedia '{$namaPenyedia}' pada Permintaan #{$permintaanId}.",
            'rekomendasi',
            $id,
            $user->id,
            $user->faskes_id
        );

        $rekomendasi->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Rekomendasi distribusi berhasil dihapus.',
            'data' => null,
        ]);
    }

    private function guardActiveAccount(User $user): ?JsonResponse
    {
        if (! $user->is_active) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akun Anda tidak aktif. Hubungi administrator sistem.',
            ], 403);
        }

        if ($user->hasRole(['faskes', 'penyedia']) && $user->faskes_id === null) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akun Anda belum terhubung dengan fasilitas kesehatan.',
            ], 403);
        }

        return null;
    }
}
