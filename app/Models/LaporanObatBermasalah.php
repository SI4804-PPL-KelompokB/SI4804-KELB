<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * PBI-18: Pelaporan Obat Bermasalah dan Retur (KEL-32).
 *
 * Alur status:
 *   dilaporkan (Belum Ditanggapi) -> ditanggapi -> proses_retur -> selesai (Retur Selesai).
 */
class LaporanObatBermasalah extends Model
{
    use HasFactory;

    public const KATEGORI_RUSAK = 'rusak';
    public const KATEGORI_KADALUARSA = 'kadaluarsa';
    public const KATEGORI_TIDAK_SESUAI = 'tidak_sesuai';

    public const KATEGORI_LABELS = [
        self::KATEGORI_RUSAK => 'Rusak',
        self::KATEGORI_KADALUARSA => 'Kadaluarsa',
        self::KATEGORI_TIDAK_SESUAI => 'Tidak Sesuai',
    ];

    public const STATUS_DILAPORKAN = 'dilaporkan';
    public const STATUS_DITANGGAPI = 'ditanggapi';
    public const STATUS_PROSES_RETUR = 'proses_retur';
    public const STATUS_SELESAI = 'selesai';

    /** Urutan baku status penanganan retur. */
    public const STATUS_LABELS = [
        self::STATUS_DILAPORKAN => 'Belum Ditanggapi',
        self::STATUS_DITANGGAPI => 'Ditanggapi',
        self::STATUS_PROSES_RETUR => 'Proses Retur',
        self::STATUS_SELESAI => 'Retur Selesai',
    ];

    protected $table = 'laporan_obat_bermasalah';

    protected $fillable = [
        'berita_acara_id',
        'berita_acara_item_id',
        'user_id',
        'no_laporan',
        'nama_obat',
        'satuan',
        'jumlah_bermasalah',
        'kategori_masalah',
        'deskripsi',
        'foto_bukti_path',
        'foto_bukti_nama',
        'status',
        'tanggapan',
        'ditanggapi_oleh',
        'ditanggapi_at',
        'selesai_at',
    ];

    protected function casts(): array
    {
        return [
            'berita_acara_id' => 'integer',
            'berita_acara_item_id' => 'integer',
            'user_id' => 'integer',
            'jumlah_bermasalah' => 'integer',
            'ditanggapi_oleh' => 'integer',
            'ditanggapi_at' => 'datetime',
            'selesai_at' => 'datetime',
        ];
    }

    // ── Relasi ───────────────────────────────────────────────────

    public function beritaAcara(): BelongsTo
    {
        return $this->belongsTo(BeritaAcaraPenerimaan::class, 'berita_acara_id');
    }

    public function beritaAcaraItem(): BelongsTo
    {
        return $this->belongsTo(BeritaAcaraPenerimaanItem::class, 'berita_acara_item_id');
    }

    public function pelapor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function penanggap(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditanggapi_oleh');
    }

    // ── Accessor & Helper ────────────────────────────────────────

    public function getKategoriLabelAttribute(): string
    {
        return self::KATEGORI_LABELS[$this->kategori_masalah] ?? ucfirst((string) $this->kategori_masalah);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst(str_replace('_', ' ', (string) $this->status));
    }

    public function isDilaporkan(): bool
    {
        return $this->status === self::STATUS_DILAPORKAN;
    }

    public function isSelesai(): bool
    {
        return $this->status === self::STATUS_SELESAI;
    }

    /**
     * Daftar status berikutnya yang diperbolehkan dari status saat ini (hanya maju).
     *
     * @return list<string>
     */
    public static function statusTindakLanjutYangDiizinkan(string $statusSaatIni): array
    {
        $urutan = array_keys(self::STATUS_LABELS);
        $idx = array_search($statusSaatIni, $urutan, true);

        if ($idx === false || $idx >= count($urutan) - 1) {
            return [];
        }

        return array_values(array_slice($urutan, $idx + 1));
    }

    /**
     * Menghasilkan nomor laporan unik (contoh: LPR-20261219-0001).
     */
    public static function generateNoLaporan(): string
    {
        $prefix = 'LPR-' . now()->format('Ymd') . '-';
        $latest = self::where('no_laporan', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->first();

        $nextNumber = 1;
        if ($latest) {
            $suffix = (int) substr($latest->no_laporan, strlen($prefix));
            $nextNumber = $suffix + 1;
        }

        do {
            $candidate = $prefix . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
            $exists = self::where('no_laporan', $candidate)->exists();
            $nextNumber++;
        } while ($exists);

        return $candidate;
    }
}
