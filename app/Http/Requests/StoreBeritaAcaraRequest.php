<?php

namespace App\Http\Requests;

use App\Models\BeritaAcaraPenerimaanItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBeritaAcaraRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Otorisasi detail (hanya faskes peminta terkait) dicek di controller.
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('items'))) {
            $decoded = json_decode($this->input('items'), true);
            if (is_array($decoded)) {
                $this->merge(['items' => $decoded]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'pengiriman_id' => ['required', 'integer', 'exists:pengiriman,id'],
            'tgl_penerimaan' => ['nullable', 'date', 'before_or_equal:now'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'lampiran' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.permintaan_item_id' => ['nullable', 'integer', 'exists:permintaan_items,id'],
            'items.*.nama_obat' => ['required', 'string', 'max:150'],
            'items.*.satuan' => ['nullable', 'string', 'max:50'],
            'items.*.qty_dikirim' => ['nullable', 'integer', 'min:0'],
            'items.*.qty_diterima' => ['required', 'integer', 'min:0'],
            'items.*.kondisi' => ['required', 'string', Rule::in(array_keys(BeritaAcaraPenerimaanItem::KONDISI_LABELS))],
            'items.*.catatan' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'pengiriman_id.required' => 'Surat jalan/pengiriman wajib dipilih.',
            'pengiriman_id.exists' => 'Pengiriman tidak ditemukan.',
            'tgl_penerimaan.before_or_equal' => 'Tanggal penerimaan tidak boleh di masa depan.',
            'catatan.max' => 'Catatan maksimal 1000 karakter.',
            'lampiran.mimes' => 'Lampiran harus berupa file PDF, JPG, JPEG, atau PNG.',
            'lampiran.max' => 'Ukuran lampiran maksimal 5 MB.',
            'items.required' => 'Minimal satu item penerimaan obat wajib diisi.',
            'items.min' => 'Minimal satu item penerimaan obat wajib diisi.',
            'items.*.nama_obat.required' => 'Nama obat wajib diisi pada setiap baris.',
            'items.*.qty_dikirim.min' => 'Jumlah dikirim tidak boleh negatif.',
            'items.*.qty_diterima.required' => 'Jumlah diterima wajib diisi.',
            'items.*.qty_diterima.integer' => 'Jumlah diterima harus berupa angka bulat.',
            'items.*.qty_diterima.min' => 'Jumlah diterima tidak boleh negatif.',
            'items.*.kondisi.required' => 'Kondisi barang wajib dipilih.',
            'items.*.kondisi.in' => 'Kondisi barang hanya boleh baik atau rusak.',
        ];
    }
}
