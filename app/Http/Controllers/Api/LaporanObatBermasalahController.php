<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLaporanObatBermasalahRequest;
use App\Http\Requests\TanggapiLaporanObatBermasalahRequest;
use App\Http\Requests\UpdateLaporanObatBermasalahRequest;
use App\Models\BeritaAcaraPenerimaan;
use App\Models\LaporanObatBermasalah;
use App\Models\LogAktivitas;
use App\Models\Pengiriman;
use App\Models\Permintaan;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * PBI-18: CRUD Pelaporan Obat Bermasalah dan Retur (KEL-32).
 *
 * Endpoint:
 *   GET    /api/laporan-obat-bermasalah                      18b: daftar laporan & status penanganan
 *   GET    /api/laporan-obat-bermasalah/berita-acara-siap    daftar BAP final milik faskes peminta (dropdown form)
 *   GET    /api/laporan-obat-bermasalah/{id}                 18b: detail laporan + status + izin
 *   GET    /api/laporan-obat-bermasalah/{id}/foto            akses/unduh foto bukti terotorisasi
 *   POST   /api/laporan-obat-bermasalah                      18a: buat laporan baru (status: dilaporkan)
 *   PUT    /api/laporan-obat-bermasalah/{id}                 18c: ubah laporan / ganti foto (hanya saat dilaporkan)
 *   DELETE /api/laporan-obat-bermasalah/{id}                 18d: batalkan/hapus laporan (hanya saat dilaporkan)
 *   PATCH  /api/laporan-obat-bermasalah/{id}/tanggapi        tanggapi & perbarui status retur (penyedia terkait / dinkes)
 */
class LaporanObatBermasalahController extends Controller
{
    /** @var array<int, ?Permintaan> */
    private array $permintaanCache = [];

    // ── 18b: Daftar laporan ──────────────────────────────────────

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = LaporanObatBermasalah::with([
            'pelapor:id,name,role',
            'penanggap:id,name,role',
            'beritaAcara.pengiriman.persetujuan.rekomendasi.penyediaFaskes',
            'beritaAcara.pengiriman.persetujuan.rekomendasi.permintaan.faskes',
            'beritaAcara.pengiriman.permintaan.faskes',
        ])->orderByDesc('id');

        if ($request->filled('status')) {
            $status = $request->string('status')->toString();
            if (array_key_exists($status, LaporanObatBermasalah::STATUS_LABELS)) {
                $query->where('status', $status);
            }
        }

        if ($request->filled('kategori_masalah')) {
            $kategori = $request->string('kategori_masalah')->toString();
            if (array_key_exists($kategori, LaporanObatBermasalah::KATEGORI_LABELS)) {
                $query->where('kategori_masalah', $kategori);
            }
        }

        if ($request->filled('berita_acara_id')) {
            $query->where('berita_acara_id', $request->integer('berita_acara_id'));
        }

        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());
            $query->where(function ($q) use ($search) {
                $q->where('no_laporan', 'like', "%{$search}%")
                    ->orWhere('nama_obat', 'like', "%{$search}%")
                    ->orWhereHas('beritaAcara', function ($bq) use ($search) {
                        $bq->where('no_berita_acara', 'like', "%{$search}%")
                            ->orWhereHas('pengiriman', function ($pq) use ($search) {
                                $pq->where('no_surat_jalan', 'like', "%{$search}%");
                            });
                    });
            });
        }

        $records = $query->get()->filter(function (LaporanObatBermasalah $laporan) use ($user) {
            $pengiriman = $laporan->beritaAcara?->pengiriman;

            return $pengiriman !== null && $this->bolehMelihat($pengiriman, $user);
        })->values();

        return response()->json([
            'status' => 'success',
            'data' => $records->map(fn (LaporanObatBermasalah $l) => $this->format($l, $user))->values(),
        ]);
    }

    // ── Daftar Berita Acara Final milik faskes peminta ───────────

    public function beritaAcaraSiap(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user->hasRole('faskes') || $user->faskes_id === null) {
            return response()->json(['status' => 'success', 'data' => []]);
        }

        $baps = BeritaAcaraPenerimaan::with([
            'items',
            'pengiriman.persetujuan.rekomendasi.penyediaFaskes',
            'pengiriman.persetujuan.rekomendasi.permintaan.faskes',
            'pengiriman.permintaan.faskes',
        ])
            ->where('status', BeritaAcaraPenerimaan::STATUS_FINAL)
            ->orderByDesc('id')
            ->get()
            ->filter(function (BeritaAcaraPenerimaan $bap) use ($user) {
                return $bap->pengiriman !== null && $this->bolehMelapor($bap->pengiriman, $user);
            })
            ->values();

        return response()->json([
            'status' => 'success',
            'data' => $baps->map(fn (BeritaAcaraPenerimaan $bap) => [
                'id' => $bap->id,
                'no_berita_acara' => $bap->no_berita_acara,
                'pengiriman_id' => $bap->pengiriman_id,
                'no_surat_jalan' => $bap->pengiriman?->no_surat_jalan,
                'dari' => $bap->pengiriman?->persetujuan?->rekomendasi?->penyediaFaskes?->nama_faskes,
                'tgl_penerimaan' => $bap->tgl_penerimaan?->format('Y-m-d H:i:s'),
                'items' => $bap->items->map(fn ($it) => [
                    'id' => $it->id,
                    'nama_obat' => $it->nama_obat,
                    'satuan' => $it->satuan,
                    'qty_diterima' => $it->qty_diterima,
                    'kondisi' => $it->kondisi,
                ])->values(),
            ]),
        ]);
    }

    // ── 18b: Detail laporan ──────────────────────────────────────

    public function show(Request $request, int $id): JsonResponse
    {
        $laporan = $this->findWithRelations($id);

        if (! $laporan->beritaAcara?->pengiriman || ! $this->bolehMelihat($laporan->beritaAcara->pengiriman, $request->user())) {
            return $this->forbidden();
        }

        return response()->json([
            'status' => 'success',
            'data' => $this->format($laporan, $request->user()),
        ]);
    }

    // ── Foto bukti terotorisasi ──────────────────────────────────

    public function foto(Request $request, int $id): StreamedResponse|JsonResponse
    {
        $laporan = LaporanObatBermasalah::with([
            'beritaAcara.pengiriman.persetujuan.rekomendasi.permintaan',
            'beritaAcara.pengiriman.permintaan',
        ])->findOrFail($id);

        if (! $laporan->beritaAcara?->pengiriman || ! $this->bolehMelihat($laporan->beritaAcara->pengiriman, $request->user())) {
            return $this->forbidden();
        }

        if (! $laporan->foto_bukti_path || ! Storage::disk('local')->exists($laporan->foto_bukti_path)) {
            return $this->error('Foto bukti laporan tidak ditemukan.', 404);
        }

        $namaFile = $laporan->foto_bukti_nama ?: basename($laporan->foto_bukti_path);

        if ($request->boolean('download')) {
            return Storage::disk('local')->download($laporan->foto_bukti_path, $namaFile);
        }

        return Storage::disk('local')->response($laporan->foto_bukti_path, $namaFile);
    }

    // ── 18a: Buat laporan baru ───────────────────────────────────

    public function store(StoreLaporanObatBermasalahRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();

        return DB::transaction(function () use ($request, $data, $user) {
            $bap = BeritaAcaraPenerimaan::with([
                'pengiriman.persetujuan.rekomendasi.permintaan',
                'pengiriman.permintaan',
                'items',
            ])->lockForUpdate()->findOrFail($data['berita_acara_id']);

            if (! $bap->pengiriman || ! $this->bolehMelapor($bap->pengiriman, $user)) {
                return $this->forbidden();
            }

            if (! $bap->isFinal()) {
                return $this->error(
                    'Laporan obat bermasalah hanya dapat dibuat dari Berita Acara Penerimaan yang sudah berstatus Final.',
                    422
                );
            }

            if (! empty($data['berita_acara_item_id'])) {
                $itemCocok = $bap->items->contains('id', (int) $data['berita_acara_item_id']);
                if (! $itemCocok) {
                    return $this->error('Item berita acara yang dipilih tidak sesuai dengan berita acara ini.', 422);
                }
            }

            $fotoPath = null;
            $fotoNama = null;
            if ($request->hasFile('foto_bukti')) {
                $file = $request->file('foto_bukti');
                $fotoPath = $file->store('laporan-bermasalah', 'local');
                $fotoNama = $file->getClientOriginalName();
            }

            $laporan = LaporanObatBermasalah::create([
                'berita_acara_id' => $bap->id,
                'berita_acara_item_id' => $data['berita_acara_item_id'] ?? null,
                'user_id' => $user->id,
                'no_laporan' => LaporanObatBermasalah::generateNoLaporan(),
                'nama_obat' => trim((string) $data['nama_obat']),
                'satuan' => ! empty($data['satuan']) ? trim((string) $data['satuan']) : 'Box',
                'jumlah_bermasalah' => (int) $data['jumlah_bermasalah'],
                'kategori_masalah' => $data['kategori_masalah'],
                'deskripsi' => trim((string) $data['deskripsi']),
                'foto_bukti_path' => $fotoPath,
                'foto_bukti_nama' => $fotoNama,
                'status' => LaporanObatBermasalah::STATUS_DILAPORKAN,
            ]);

            LogAktivitas::record(
                'buat_laporan_obat_bermasalah',
                "Membuat laporan obat bermasalah {$laporan->no_laporan} ({$laporan->nama_obat}, {$laporan->kategori_label}) dari {$bap->no_berita_acara}",
                'laporan_obat_bermasalah',
                $laporan->id
            );

            return response()->json([
                'status' => 'success',
                'message' => 'Laporan obat bermasalah berhasil dibuat.',
                'data' => $this->format($this->findWithRelations($laporan->id), $user),
            ], 201);
        });
    }

    // ── 18c: Ubah laporan / ganti foto (hanya sebelum ditanggapi) ─

    public function update(UpdateLaporanObatBermasalahRequest $request, int $id): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();

        return DB::transaction(function () use ($request, $data, $user, $id) {
            $laporan = LaporanObatBermasalah::lockForUpdate()->findOrFail($id);
            $bap = BeritaAcaraPenerimaan::with(['pengiriman', 'items'])->findOrFail($laporan->berita_acara_id);

            if (! $bap->pengiriman || ! $this->bolehMelapor($bap->pengiriman, $user)) {
                return $this->forbidden();
            }

            if (! $laporan->isDilaporkan()) {
                return $this->error(
                    'Laporan yang sudah ditanggapi tidak dapat diubah lagi.',
                    409
                );
            }

            if (! empty($data['berita_acara_item_id'])) {
                $itemCocok = $bap->items->contains('id', (int) $data['berita_acara_item_id']);
                if (! $itemCocok) {
                    return $this->error('Item berita acara yang dipilih tidak sesuai dengan berita acara ini.', 422);
                }
            }

            $fotoPath = $laporan->foto_bukti_path;
            $fotoNama = $laporan->foto_bukti_nama;

            if ($request->boolean('hapus_foto_bukti') && $fotoPath) {
                Storage::disk('local')->delete($fotoPath);
                $fotoPath = null;
                $fotoNama = null;
            }

            if ($request->hasFile('foto_bukti')) {
                if ($fotoPath) {
                    Storage::disk('local')->delete($fotoPath);
                }
                $file = $request->file('foto_bukti');
                $fotoPath = $file->store('laporan-bermasalah', 'local');
                $fotoNama = $file->getClientOriginalName();
            }

            $laporan->update([
                'berita_acara_item_id' => array_key_exists('berita_acara_item_id', $data)
                    ? $data['berita_acara_item_id']
                    : $laporan->berita_acara_item_id,
                'nama_obat' => trim((string) $data['nama_obat']),
                'satuan' => ! empty($data['satuan']) ? trim((string) $data['satuan']) : 'Box',
                'jumlah_bermasalah' => (int) $data['jumlah_bermasalah'],
                'kategori_masalah' => $data['kategori_masalah'],
                'deskripsi' => trim((string) $data['deskripsi']),
                'foto_bukti_path' => $fotoPath,
                'foto_bukti_nama' => $fotoNama,
            ]);

            LogAktivitas::record(
                'ubah_laporan_obat_bermasalah',
                "Mengubah laporan obat bermasalah {$laporan->no_laporan} ({$laporan->nama_obat})",
                'laporan_obat_bermasalah',
                $laporan->id
            );

            return response()->json([
                'status' => 'success',
                'message' => 'Laporan obat bermasalah berhasil diperbarui.',
                'data' => $this->format($this->findWithRelations($laporan->id), $user),
            ]);
        });
    }

    // ── 18d: Batalkan / hapus laporan (hanya sebelum ditanggapi) ─

    public function destroy(Request $request, int $id): JsonResponse
    {
        $user = $request->user();

        return DB::transaction(function () use ($user, $id) {
            $laporan = LaporanObatBermasalah::lockForUpdate()->findOrFail($id);
            $bap = BeritaAcaraPenerimaan::with('pengiriman')->findOrFail($laporan->berita_acara_id);

            if (! $bap->pengiriman || ! $this->bolehMelapor($bap->pengiriman, $user)) {
                return $this->forbidden();
            }

            if (! $laporan->isDilaporkan()) {
                return $this->error(
                    'Laporan yang sudah ditanggapi tidak dapat dibatalkan.',
                    409
                );
            }

            $noLaporan = $laporan->no_laporan;
            $laporanId = $laporan->id;
            $fotoPath = $laporan->foto_bukti_path;

            $laporan->delete();

            if ($fotoPath) {
                Storage::disk('local')->delete($fotoPath);
            }

            LogAktivitas::record(
                'hapus_laporan_obat_bermasalah',
                "Membatalkan laporan obat bermasalah {$noLaporan}",
                'laporan_obat_bermasalah',
                $laporanId
            );

            return response()->json([
                'status' => 'success',
                'message' => 'Laporan obat bermasalah berhasil dibatalkan.',
            ]);
        });
    }

    // ── Tindak lanjut: Tanggapi & perbarui status retur ──────────

    public function tanggapi(TanggapiLaporanObatBermasalahRequest $request, int $id): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();

        return DB::transaction(function () use ($data, $user, $id) {
            $laporan = LaporanObatBermasalah::lockForUpdate()->findOrFail($id);
            $bap = BeritaAcaraPenerimaan::with('pengiriman')->findOrFail($laporan->berita_acara_id);

            if (! $bap->pengiriman || ! $this->bolehMenanggapi($bap->pengiriman, $user)) {
                return $this->forbidden();
            }

            if ($laporan->isSelesai()) {
                return $this->error('Penanganan retur untuk laporan ini sudah selesai dan terkunci.', 409);
            }

            $diizinkan = LaporanObatBermasalah::statusTindakLanjutYangDiizinkan($laporan->status);
            if (! in_array($data['status'], $diizinkan, true)) {
                return $this->error(
                    'Perubahan status tidak valid. Status hanya dapat maju ke tahap berikutnya.',
                    422
                );
            }

            $now = now();
            $laporan->update([
                'status' => $data['status'],
                'tanggapan' => trim((string) $data['tanggapan']),
                'ditanggapi_oleh' => $user->id,
                'ditanggapi_at' => $laporan->ditanggapi_at ?? $now,
                'selesai_at' => $data['status'] === LaporanObatBermasalah::STATUS_SELESAI ? $now : $laporan->selesai_at,
            ]);

            LogAktivitas::record(
                'tanggapi_laporan_obat_bermasalah',
                "Menanggapi laporan {$laporan->no_laporan} -> status: {$laporan->status_label}",
                'laporan_obat_bermasalah',
                $laporan->id
            );

            return response()->json([
                'status' => 'success',
                'message' => 'Tanggapan dan status penanganan berhasil diperbarui.',
                'data' => $this->format($this->findWithRelations($laporan->id), $user),
            ]);
        });
    }

    // ── Helper Hak Akses & Format ────────────────────────────────

    private function findWithRelations(int $id): LaporanObatBermasalah
    {
        return LaporanObatBermasalah::with([
            'pelapor:id,name,role',
            'penanggap:id,name,role',
            'beritaAcara.pengiriman.persetujuan.rekomendasi.penyediaFaskes',
            'beritaAcara.pengiriman.persetujuan.rekomendasi.permintaan.faskes',
            'beritaAcara.pengiriman.permintaan.faskes',
        ])->findOrFail($id);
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

    private function bolehMelihat(Pengiriman $pengiriman, User $user): bool
    {
        if ($user->hasRole(['admin', 'dinkes'])) {
            return true;
        }

        if (! $user->hasRole(['faskes', 'penyedia']) || $user->faskes_id === null) {
            return false;
        }

        $faskesId = (int) $user->faskes_id;

        return $this->penyediaFaskesId($pengiriman) === $faskesId
            || $this->tujuanFaskesId($pengiriman) === $faskesId;
    }

    /** Hanya faskes peminta (tujuan) yang berhak melapor, mengubah, dan membatalkan. */
    private function bolehMelapor(Pengiriman $pengiriman, User $user): bool
    {
        if (! $user->hasRole('faskes') || $user->faskes_id === null) {
            return false;
        }

        return $this->tujuanFaskesId($pengiriman) === (int) $user->faskes_id;
    }

    /** Penyedia pemilik pengiriman terkait dan Dinkes (atau Admin) berhak menanggapi & update status retur. */
    private function bolehMenanggapi(Pengiriman $pengiriman, User $user): bool
    {
        if ($user->hasRole(['dinkes', 'admin'])) {
            return true;
        }

        if (! $user->hasRole('penyedia') || $user->faskes_id === null) {
            return false;
        }

        return $this->penyediaFaskesId($pengiriman) === (int) $user->faskes_id;
    }

    private function format(LaporanObatBermasalah $laporan, User $user): array
    {
        $bap = $laporan->beritaAcara;
        $pengiriman = $bap?->pengiriman;
        $permintaan = $pengiriman ? $this->permintaanTerkait($pengiriman) : null;
        $permintaan?->loadMissing('faskes');

        $bolehLapor = $pengiriman ? $this->bolehMelapor($pengiriman, $user) : false;
        $bolehTanggapi = $pengiriman ? $this->bolehMenanggapi($pengiriman, $user) : false;
        $opsiStatus = $bolehTanggapi && ! $laporan->isSelesai()
            ? collect(LaporanObatBermasalah::statusTindakLanjutYangDiizinkan($laporan->status))
                ->map(fn (string $s) => ['status' => $s, 'label' => LaporanObatBermasalah::STATUS_LABELS[$s]])
                ->values()
                ->all()
            : [];

        return [
            'id' => $laporan->id,
            'no_laporan' => $laporan->no_laporan,
            'berita_acara_id' => $laporan->berita_acara_id,
            'berita_acara_item_id' => $laporan->berita_acara_item_id,
            'nama_obat' => $laporan->nama_obat,
            'satuan' => $laporan->satuan,
            'jumlah_bermasalah' => $laporan->jumlah_bermasalah,
            'kategori_masalah' => $laporan->kategori_masalah,
            'kategori_label' => $laporan->kategori_label,
            'deskripsi' => $laporan->deskripsi,
            'foto_bukti' => $laporan->foto_bukti_path ? [
                'nama' => $laporan->foto_bukti_nama ?: basename($laporan->foto_bukti_path),
                'url' => url("/api/laporan-obat-bermasalah/{$laporan->id}/foto"),
                'download_url' => url("/api/laporan-obat-bermasalah/{$laporan->id}/foto?download=1"),
            ] : null,
            'status' => $laporan->status,
            'status_label' => $laporan->status_label,
            'tanggapan' => $laporan->tanggapan,
            'ditanggapi_at' => $laporan->ditanggapi_at?->format('Y-m-d H:i:s'),
            'selesai_at' => $laporan->selesai_at?->format('Y-m-d H:i:s'),
            'pelapor' => $laporan->pelapor ? [
                'id' => $laporan->pelapor->id,
                'name' => $laporan->pelapor->name,
                'role' => $laporan->pelapor->role,
            ] : null,
            'penanggap' => $laporan->penanggap ? [
                'id' => $laporan->penanggap->id,
                'name' => $laporan->penanggap->name,
                'role' => $laporan->penanggap->role,
            ] : null,
            'info' => [
                'no_berita_acara' => $bap?->no_berita_acara,
                'pengiriman_id' => $pengiriman?->id,
                'no_surat_jalan' => $pengiriman?->no_surat_jalan,
                'dari' => $pengiriman?->persetujuan?->rekomendasi?->penyediaFaskes?->nama_faskes,
                'menuju' => $permintaan?->faskes?->nama_faskes,
            ],
            'tahapan' => collect(LaporanObatBermasalah::STATUS_LABELS)
                ->map(fn (string $label, string $status) => ['status' => $status, 'label' => $label])
                ->values(),
            'izin' => [
                'boleh_ubah' => $bolehLapor && $laporan->isDilaporkan(),
                'boleh_hapus' => $bolehLapor && $laporan->isDilaporkan(),
                'boleh_tanggapi' => $bolehTanggapi && ! $laporan->isSelesai(),
                'opsi_status_berikutnya' => $opsiStatus,
            ],
            'created_at' => $laporan->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $laporan->updated_at?->format('Y-m-d H:i:s'),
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
