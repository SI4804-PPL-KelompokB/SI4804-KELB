<?php

namespace App\Http\Requests;

use App\Models\Pengiriman;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePengirimanRequest extends FormRequest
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
            'persetujuan_id' => ['required', 'integer', 'exists:persetujuan,id'],
            'kurir_id' => ['required', 'integer', 'exists:kendaraan,id'],
            'instruksi' => ['nullable', 'string', 'max:1000'],
            'tgl_kirim' => ['nullable', 'date'],
            'estimasi_tiba' => ['nullable', 'date', 'after_or_equal:tgl_kirim'],
            'status' => ['nullable', 'string', Rule::in([
                Pengiriman::STATUS_DISIAPKAN,
                Pengiriman::STATUS_DIKIRIM,
            ])],
        ];
    }

    public function messages(): array
    {
        return [
            'persetujuan_id.required' => 'Persetujuan bantuan wajib dipilih.',
            'persetujuan_id.exists' => 'Data persetujuan bantuan tidak ditemukan.',
            'kurir_id.required' => 'Kurir / armada pengiriman wajib dipilih.',
            'kurir_id.exists' => 'Data kurir / kendaraan tidak ditemukan.',
            'instruksi.max' => 'Instruksi pengiriman maksimal 1000 karakter.',
            'tgl_kirim.date' => 'Format tanggal kirim tidak valid.',
            'estimasi_tiba.date' => 'Format estimasi tiba tidak valid.',
            'estimasi_tiba.after_or_equal' => 'Estimasi tiba harus sama atau setelah tanggal kirim.',
            'status.in' => 'Status awal pengiriman harus disiapkan atau dikirim.',
        ];
    }
}
