<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * PBI-17: Detail Item Berita Acara Penerimaan Obat.
 */
class BeritaAcaraPenerimaanItem extends Model
{
    use HasFactory;

    public const KONDISI_BAIK = 'baik';
    public const KONDISI_RUSAK = 'rusak';

    public const KONDISI_LABELS = [
        self::KONDISI_BAIK => 'Baik',
        self::KONDISI_RUSAK => 'Rusak',
    ];

    protected $table = 'berita_acara_penerimaan_items';

    protected $fillable = [
        'berita_acara_id',
        'permintaan_item_id',
        'nama_obat',
        'satuan',
        'qty_dikirim',
        'qty_diterima',
        'kondisi',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'berita_acara_id' => 'integer',
            'permintaan_item_id' => 'integer',
            'qty_dikirim' => 'integer',
            'qty_diterima' => 'integer',
        ];
    }

    public function beritaAcara(): BelongsTo
    {
        return $this->belongsTo(BeritaAcaraPenerimaan::class, 'berita_acara_id');
    }

    public function permintaanItem(): BelongsTo
    {
        return $this->belongsTo(PermintaanItem::class, 'permintaan_item_id');
    }

    public function getKondisiLabelAttribute(): string
    {
        return self::KONDISI_LABELS[$this->kondisi] ?? ucfirst((string) $this->kondisi);
    }
}
