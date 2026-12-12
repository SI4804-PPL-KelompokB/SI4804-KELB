<?php

namespace App\Http\Requests;

use App\Models\Pengiriman;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePengirimanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user
            && $user->hasRole(['penyedia', 'faskes'])
            && (bool) $user->is_active
            && $user->faskes_id !== null;
    }

    public function rules(): array
    {
        return [
            'instruksi' => ['nullable', 'string', 'max:1000'],
            'kurir_id' => ['sometimes', 'required', 'integer', 'exists:kendaraan,id'],
            'tgl_kirim' => ['nullable', 'date'],
            'estimasi_tiba' => ['nullable', 'date'],
            'status' => ['sometimes', 'required', 'string', Rule::in([Pengiriman::STATUS_DISIAPKAN, Pengiriman::STATUS_DIKIRIM, Pengiriman::STATUS_DALAM_PERJALANAN])],
        ];
    }

    public function messages(): array
    {
        return [
            'instruksi.max' => 'Instruksi pengiriman maksimal 1000 karakter.',
            'kurir_id.exists' => 'Data kurir / kendaraan tidak ditemukan.',
            'tgl_kirim.date' => 'Format tanggal kirim tidak valid.',
            'estimasi_tiba.date' => 'Format estimasi tiba tidak valid.',
            'status.in' => 'Status pengiriman harus disiapkan, dikirim, atau dalam perjalanan. Status diterima dicatat melalui berita acara penerimaan.',
        ];
    }
}
