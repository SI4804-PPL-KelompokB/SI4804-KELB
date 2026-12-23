<?php

namespace App\Http\Requests;

use App\Models\LaporanObatBermasalah;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TanggapiLaporanObatBermasalahRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Otorisasi detail (penyedia terkait atau dinkes/admin) dicek di controller.
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in([
                LaporanObatBermasalah::STATUS_DITANGGAPI,
                LaporanObatBermasalah::STATUS_PROSES_RETUR,
                LaporanObatBermasalah::STATUS_SELESAI,
            ])],
            'tanggapan' => ['required', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Status penanganan wajib dipilih.',
            'status.in' => 'Status penanganan hanya boleh ditanggapi, proses_retur, atau selesai.',
            'tanggapan.required' => 'Catatan tanggapan penanganan wajib diisi.',
            'tanggapan.max' => 'Tanggapan maksimal 2000 karakter.',
        ];
    }
}
