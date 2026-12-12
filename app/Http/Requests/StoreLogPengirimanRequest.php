<?php

namespace App\Http\Requests;

use App\Models\LogPengiriman;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLogPengirimanRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Hak akses detail (penyedia pemilik / faskes tujuan) dicek di controller.
        return true;
    }

    public function rules(): array
    {
        return [
            'pengiriman_id' => ['required', 'integer', 'exists:pengiriman,id'],
            'status' => ['required', 'string', Rule::in(array_keys(LogPengiriman::STATUS_LABELS))],
            'keterangan' => ['nullable', 'string', 'max:500'],
            'waktu_update' => ['nullable', 'date', 'before_or_equal:now'],
        ];
    }

    public function messages(): array
    {
        return [
            'pengiriman_id.required' => 'Surat jalan/pengiriman wajib dipilih.',
            'pengiriman_id.exists' => 'Pengiriman tidak ditemukan.',
            'status.required' => 'Status pengiriman wajib dipilih.',
            'status.in' => 'Status pengiriman tidak valid.',
            'keterangan.max' => 'Keterangan maksimal 500 karakter.',
            'waktu_update.before_or_equal' => 'Waktu pembaruan tidak boleh di masa depan.',
        ];
    }
}
