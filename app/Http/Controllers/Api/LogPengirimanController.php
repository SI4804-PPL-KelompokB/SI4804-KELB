<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLogPengirimanRequest;
use App\Http\Requests\UpdateLogPengirimanRequest;
use App\Models\LogAktivitas;
use App\Models\LogPengiriman;
use App\Models\Pengiriman;
use App\Models\Permintaan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * PBI-16: CRUD Log Status Pengiriman (Tracking).
 *
 * Endpoint:
 *   GET    /api/log-pengiriman?pengiriman_id=   timeline status
 *   POST   /api/log-pengiriman                  tambah status baru
 *   GET    /api/log-pengiriman/{id}             detail satu log
 *   PUT    /api/log-pengiriman/{id}             ubah jam pembaruan/keterangan
 *   DELETE /api/log-pengiriman/{id}             hapus log salah input (hanya log terakhir)
 */
class LogPengirimanController extends Controller
{
    // ── R: timeline ──────────────────────────────────────────────

    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'pengiriman_id' => ['required', 'integer', 'exists:pengiriman,id'],
        ]);

        $user = $request->user();
        $pengiriman = Pengiriman::findOrFail($request->integer('pengiriman_id'));

        if (! $this->bolehMelihat($pengiriman, $user)) {
            return $this->forbidden();
        }

        $logs = LogPengiriman::with('user:id,name,role')
            ->where('pengiriman_id', $pengiriman->id)
            ->orderBy('id')
            ->get();

        $terakhir = $logs->last();
        $berikutnya = LogPengiriman::statusBerikutnya($terakhir?->status);
        $bap = $pengiriman->beritaAcara;
        $adalahFaskesTujuan = $user->hasRole('faskes')
            && $user->faskes_id !== null
            && $this->tujuanFaskesId($pengiriman) === (int) $user->faskes_id;

        return response()->json([
            'status' => 'success',
            'data' => [
                'pengiriman_id' => $pengiriman->id,
                'info' => $this->info($pengiriman),
                'status_terakhir' => $terakhir?->status,
                'status_terakhir_label' => $terakhir?->status_label,
                'status_berikutnya' => $berikutnya,
                'status_berikutnya_label' => $berikutnya ? LogPengiriman::STATUS_LABELS[$berikutnya] : null,
                // true bila tombol Berita Acara (PBI-17) boleh aktif
                'barang_diterima' => $terakhir?->status === LogPengiriman::STATUS_DITERIMA,
                'berita_acara' => $bap ? [
                    'id' => $bap->id,
                    'no_berita_acara' => $bap->no_berita_acara,
                    'status' => $bap->status,
                    'status_label' => $bap->status_label,
                ] : null,
                // seluruh tahap baku, agar tampilan dapat menampilkan tahap yang belum tercapai
                'tahapan' => collect(LogPengiriman::STATUS_LABELS)
                    ->map(fn (string $label, string $status) => ['status' => $status, 'label' => $label])
                    ->values(),
                // hak pengguna saat ini, dipakai tampilan untuk menampilkan/menyembunyikan tombol
                'izin' => [
                    'boleh_tambah' => $berikutnya !== null
                        && $this->bolehMengubah($pengiriman, $user, $berikutnya),
                    'boleh_buat_berita_acara' => $adalahFaskesTujuan
                        && $terakhir?->status === LogPengiriman::STATUS_DITERIMA
                        && $bap === null,
                    'adalah_faskes_tujuan' => $adalahFaskesTujuan,
                ],
                'timeline' => $logs->map(function (LogPengiriman $log) use ($pengiriman, $user, $terakhir) {
                    $dapatDiubah = $this->bolehMengubah($pengiriman, $user, $log->status);

                    return $this->format($log) + [
                        'dapat_diubah' => $dapatDiubah,
                        'dapat_dihapus' => $dapatDiubah && $terakhir && $log->id === $terakhir->id,
                    ];
                })->values(),
            ],
        ]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $logPengiriman = LogPengiriman::findOrFail($id);
        $logPengiriman->load(['user:id,name,role', 'pengiriman']);

        if (! $this->bolehMelihat($logPengiriman->pengiriman, $request->user())) {
            return $this->forbidden();
        }

        return response()->json([
            'status' => 'success',
            'data' => $this->format($logPengiriman),
        ]);
    }

    // ── C: tambah status baru ────────────────────────────────────

    public function store(StoreLogPengirimanRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();

        return DB::transaction(function () use ($data, $user) {
            // Kunci baris pengiriman agar dua input bersamaan tidak membuat status ganda.
            $pengiriman = Pengiriman::lockForUpdate()->findOrFail($data['pengiriman_id']);

            if (! $this->bolehMengubah($pengiriman, $user, $data['status'])) {
                return $this->forbidden();
            }

            $terakhir = LogPengiriman::terakhirUntuk($pengiriman->id);
            $berikutnya = LogPengiriman::statusBerikutnya($terakhir?->status);

            if ($berikutnya === null) {
                return $this->error('Pengiriman sudah selesai, status tidak dapat ditambah lagi.', 409);
            }

            if ($data['status'] !== $berikutnya) {
                return $this->error(
                    'Urutan status tidak valid. Status berikutnya: ' . LogPengiriman::STATUS_LABELS[$berikutnya] . '.',
                    422
                );
            }

            $waktu = isset($data['waktu_update']) ? Carbon::parse($data['waktu_update']) : now();

            if ($terakhir && $waktu->lt($terakhir->waktu_update)) {
                return $this->error('Waktu pembaruan tidak boleh lebih awal dari status sebelumnya.', 422);
            }

            $log = LogPengiriman::create([
                'pengiriman_id' => $pengiriman->id,
                'user_id' => $user->id,
                'status' => $data['status'],
                'keterangan' => $data['keterangan'] ?? null,
                'waktu_update' => $waktu,
            ]);

            $this->terapkanStatus($pengiriman, $log->status);

            LogAktivitas::record(
                'tambah_log_pengiriman',
                "Menambah status pengiriman #{$pengiriman->id}: {$log->status_label}",
                'log_pengiriman',
                $log->id
            );

            return response()->json([
                'status' => 'success',
                'message' => 'Status pengiriman berhasil dicatat.',
                'data' => $this->format($log->load('user:id,name,role')),
            ], 201);
        });
    }

    // ── U: ubah jam pembaruan / keterangan ───────────────────────

    public function update(UpdateLogPengirimanRequest $request, int $id): JsonResponse
    {
        $logPengiriman = LogPengiriman::findOrFail($id);
        $data = $request->validated();
        $user = $request->user();

        return DB::transaction(function () use ($data, $user, $logPengiriman) {
            $pengiriman = Pengiriman::lockForUpdate()->findOrFail($logPengiriman->pengiriman_id);

            if (! $this->bolehMengubah($pengiriman, $user, $logPengiriman->status)) {
                return $this->forbidden();
            }

            $waktu = Carbon::parse($data['waktu_update']);
            [$sebelum, $sesudah] = $logPengiriman->tetangga();

            if ($sebelum && $waktu->lt($sebelum->waktu_update)) {
                return $this->error('Waktu pembaruan tidak boleh lebih awal dari status sebelumnya.', 422);
            }

            if ($sesudah && $waktu->gt($sesudah->waktu_update)) {
                return $this->error('Waktu pembaruan tidak boleh lebih akhir dari status sesudahnya.', 422);
            }

            $logPengiriman->update([
                'waktu_update' => $waktu,
                'keterangan' => $data['keterangan'] ?? $logPengiriman->keterangan,
            ]);

            LogAktivitas::record(
                'ubah_log_pengiriman',
                "Mengubah log status pengiriman #{$pengiriman->id}: {$logPengiriman->status_label}",
                'log_pengiriman',
                $logPengiriman->id
            );

            return response()->json([
                'status' => 'success',
                'message' => 'Log status pengiriman berhasil diperbarui.',
                'data' => $this->format($logPengiriman->load('user:id,name,role')),
            ]);
        });
    }

    // ── D: hapus log salah input ─────────────────────────────────

    public function destroy(Request $request, int $id): JsonResponse
    {
        $logPengiriman = LogPengiriman::findOrFail($id);
        $user = $request->user();

        return DB::transaction(function () use ($user, $logPengiriman) {
            $pengiriman = Pengiriman::lockForUpdate()->findOrFail($logPengiriman->pengiriman_id);

            if (! $this->bolehMengubah($pengiriman, $user, $logPengiriman->status)) {
                return $this->forbidden();
            }

            $terakhir = LogPengiriman::terakhirUntuk($pengiriman->id);

            // Hanya log terakhir yang boleh dihapus agar timeline tidak berlubang.
            if (! $terakhir || $terakhir->id !== $logPengiriman->id) {
                return $this->error('Hanya status terakhir yang dapat dihapus.', 409);
            }

            if ($logPengiriman->status === LogPengiriman::STATUS_DITERIMA && $pengiriman->beritaAcara()->exists()) {
                return $this->error(
                    'Status Barang Diterima tidak dapat dihapus karena pengiriman ini sudah memiliki Berita Acara Penerimaan.',
                    409
                );
            }

            $label = $logPengiriman->status_label;
            $id = $logPengiriman->id;
            $statusDihapus = $logPengiriman->status;
            $logPengiriman->delete();

            $this->batalkanStatus($pengiriman, $statusDihapus);

            LogAktivitas::record(
                'hapus_log_pengiriman',
                "Menghapus log status pengiriman #{$pengiriman->id}: {$label}",
                'log_pengiriman',
                $id
            );

            return response()->json([
                'status' => 'success',
                'message' => 'Log status pengiriman berhasil dihapus.',
            ]);
        });
    }

    // ── Hak akses ────────────────────────────────────────────────

    /** @var array<int, ?Permintaan> */
    private array $permintaanCache = [];

    /**
     * Faskes penyedia = penyedia_faskes_id pada rekomendasi yang disetujui
     * (pengiriman -> persetujuan -> rekomendasi). Sama dengan logika
     * PengirimanController (PBI-15) untuk menentukan "isSupplier".
     */
    private function penyediaFaskesId(Pengiriman $pengiriman): ?int
    {
        $id = $pengiriman->persetujuan?->rekomendasi?->penyedia_faskes_id;

        return $id !== null ? (int) $id : null;
    }

    /**
     * Permintaan yang dilayani pengiriman ini. Jalur utama lewat rekomendasi;
     * cadangan lewat kolom permintaan.pengiriman_id.
     */
    private function permintaanTerkait(Pengiriman $pengiriman): ?Permintaan
    {
        if (! array_key_exists($pengiriman->id, $this->permintaanCache)) {
            $this->permintaanCache[$pengiriman->id] = $pengiriman->persetujuan?->rekomendasi?->permintaan
                ?? Permintaan::where('pengiriman_id', $pengiriman->id)->first();
        }

        return $this->permintaanCache[$pengiriman->id];
    }

    /** Faskes tujuan = faskes peminta pada permintaan terkait. */
    private function tujuanFaskesId(Pengiriman $pengiriman): ?int
    {
        $id = $this->permintaanTerkait($pengiriman)?->faskes_id;

        return $id !== null ? (int) $id : null;
    }

    // ── Sinkronisasi status pengiriman (PBI-15) ──────────────────

    /**
     * Saat log baru dicatat, samakan kolom pengiriman.status agar tidak ada
     * dua sumber kebenaran. Status awal ("dikirim") tidak diubah oleh
     * tahap "disetujui" dan "surat_jalan_terbit".
     * Status permintaan.status sengaja tidak diubah di sini (urusan PBI-17).
     */
    private function terapkanStatus(Pengiriman $pengiriman, string $statusLog): void
    {
        $peta = [
            LogPengiriman::STATUS_DALAM_PERJALANAN => Pengiriman::STATUS_DALAM_PERJALANAN,
            LogPengiriman::STATUS_DITERIMA => Pengiriman::STATUS_DITERIMA,
        ];

        if (isset($peta[$statusLog])) {
            $pengiriman->update(['status' => $peta[$statusLog]]);
        }
    }

    /** Kebalikan dari terapkanStatus() ketika log terakhir dihapus. */
    private function batalkanStatus(Pengiriman $pengiriman, string $statusLogDihapus): void
    {
        $peta = [
            LogPengiriman::STATUS_DALAM_PERJALANAN => Pengiriman::STATUS_DIKIRIM,
            LogPengiriman::STATUS_DITERIMA => Pengiriman::STATUS_DALAM_PERJALANAN,
        ];

        if (isset($peta[$statusLogDihapus])) {
            $pengiriman->update(['status' => $peta[$statusLogDihapus]]);
        }
    }

    /** Ringkasan surat jalan untuk header halaman pelacakan. */
    private function info(Pengiriman $pengiriman): array
    {
        $pengiriman->loadMissing(['kurir', 'persetujuan.rekomendasi.penyediaFaskes']);
        $permintaan = $this->permintaanTerkait($pengiriman);
        $permintaan?->loadMissing('faskes');
        $kurir = $pengiriman->kurir;

        return [
            'no_surat_jalan' => $pengiriman->no_surat_jalan,
            'status_pengiriman' => $pengiriman->status,
            'estimasi_tiba' => $pengiriman->estimasi_tiba?->format('Y-m-d H:i:s'),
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

    /**
     * Admin/Dinkes: semua pengiriman.
     * Role faskes/penyedia: hanya pengiriman yang melibatkan faskes miliknya,
     * baik sebagai pihak penyedia maupun sebagai faskes tujuan.
     *
     * Hak akses dinilai dari faskes_id (bukan dari nama role), karena pada
     * implementasi tim penawaran surplus dibuat oleh role `faskes`, sedangkan
     * kendaraan/surat jalan dikelola role `penyedia`.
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
     * Pihak penyedia mengelola status sebelum "diterima".
     * Faskes tujuan hanya mengelola status "diterima".
     */
    private function bolehMengubah(Pengiriman $pengiriman, User $user, string $status): bool
    {
        if (! $user->hasRole(['faskes', 'penyedia'])) {
            return false;
        }

        $faskesId = $user->faskes_id !== null ? (int) $user->faskes_id : null;

        if ($faskesId === null) {
            return false;
        }

        if ($this->penyediaFaskesId($pengiriman) === $faskesId
            && in_array($status, LogPengiriman::STATUS_OLEH_PENYEDIA, true)) {
            return true;
        }

        return $this->tujuanFaskesId($pengiriman) === $faskesId
            && $status === LogPengiriman::STATUS_DITERIMA;
    }

    // ── Format respons ───────────────────────────────────────────

    private function format(LogPengiriman $log): array
    {
        return [
            'id' => $log->id,
            'pengiriman_id' => $log->pengiriman_id,
            'status' => $log->status,
            'status_label' => $log->status_label,
            'keterangan' => $log->keterangan,
            'waktu_update' => $log->waktu_update?->format('Y-m-d H:i:s'),
            'dicatat_oleh' => $log->user ? [
                'id' => $log->user->id,
                'name' => $log->user->name,
                'role' => $log->user->role,
            ] : null,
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
