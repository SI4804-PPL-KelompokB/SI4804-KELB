<?php

namespace App\Http\Requests;

use App\Models\LaporanObatBermasalah;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLaporanObatBermasalahRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Otorisasi detail (hanya faskes peminta pemilik berita acara) dicek di controller.
        return true;
    }

    public function rules(): array
    {
        return [
            'berita_acara_id' => ['required', 'integer', 'exists:berita_acara_penerimaan,id'],
            'berita_acara_item_id' => ['nullable', 'integer', 'exists:berita_acara_penerimaan_items,id'],
            'nama_obat' => ['required', 'string', 'max:150'],
            'satuan' => ['nullable', 'string', 'max:50'],
            'jumlah_bermasalah' => ['required', 'integer', 'min:1'],
            'kategori_masalah' => ['required', 'string', Rule::in(array_keys(LaporanObatBermasalah::KATEGORI_LABELS))],
            'deskripsi' => ['required', 'string', 'max:2000'],
            // Opsional sementara; ubah ke 'required' bila kebijakan tim mewajibkan foto bukti.
            'foto_bukti' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'berita_acara_id.required' => 'Berita acara penerimaan wajib dipilih.',
            'berita_acara_id.exists' => 'Berita acara penerimaan tidak ditemukan.',
            'berita_acara_item_id.exists' => 'Item berita acara tidak ditemukan.',
            'nama_obat.required' => 'Nama obat bermasalah wajib diisi.',
            'jumlah_bermasalah.required' => 'Jumlah obat bermasalah wajib diisi.',
            'jumlah_bermasalah.integer' => 'Jumlah obat bermasalah harus berupa angka bulat.',
            'jumlah_bermasalah.min' => 'Jumlah obat bermasalah minimal 1.',
            'kategori_masalah.required' => 'Kategori masalah wajib dipilih.',
            'kategori_masalah.in' => 'Kategori masalah hanya boleh rusak, kadaluarsa, atau tidak_sesuai.',
            'deskripsi.required' => 'Deskripsi/kronologi masalah wajib diisi.',
            'deskripsi.max' => 'Deskripsi maksimal 2000 karakter.',
            'foto_bukti.mimes' => 'Foto bukti harus berformat JPG, JPEG, atau PNG.',
            'foto_bukti.max' => 'Ukuran foto bukti maksimal 5 MB.',
        ];
    }
}
