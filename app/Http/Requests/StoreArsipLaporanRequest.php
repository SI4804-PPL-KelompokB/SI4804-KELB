<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreArsipLaporanRequest extends FormRequest
{
    /**
     * Tentukan apakah pengguna diizinkan menyimpan arsip laporan bulanan.
     * Sesuai F20 & Use Case Diagram: hanya Dinkes (dan Admin).
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user && $user->hasRole(['admin', 'dinkes']);
    }

    /**
     * Aturan validasi pembuatan/penyimpanan arsip laporan bulanan.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'judul'   => ['required', 'string', 'max:200'],
            'periode' => ['required', 'string', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'catatan' => ['nullable', 'string', 'max:2000'],
            'file'    => ['nullable', 'file', 'mimes:pdf,csv,xlsx,xls,txt', 'max:5120'],
        ];
    }

    /**
     * Pesan kustom kesalahan validasi.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'judul.required'   => 'Judul arsip laporan wajib diisi.',
            'judul.max'        => 'Judul arsip laporan maksimal 200 karakter.',
            'periode.required' => 'Periode laporan wajib diisi.',
            'periode.regex'    => 'Format periode harus YYYY-MM (contoh: 2026-11).',
            'catatan.max'      => 'Catatan maksimal 2000 karakter.',
            'file.mimes'       => 'Format berkas harus PDF, CSV, XLSX, XLS, atau TXT.',
            'file.max'         => 'Ukuran berkas arsip maksimal 5 MB.',
        ];
    }
}
