<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\PicFaskes
 */
class PegawaiResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'user_id'      => $this->user_id,
            'faskes_id'    => $this->faskes_id,
            'nip'          => $this->nip,
            'nama_lengkap' => $this->nama_lengkap,
            'jabatan'      => $this->jabatan,
            'telepon'      => $this->telepon,
            'status_aktif' => (bool) $this->status_aktif,
            'catatan'      => $this->catatan,
            'user'         => $this->whenLoaded('user', function () {
                if (! $this->user) {
                    return null;
                }

                return [
                    'id'            => $this->user->id,
                    'name'          => $this->user->name,
                    'email'         => $this->user->email,
                    'role'          => $this->user->role,
                    'role_label'    => $this->user->role_label,
                    'is_active'     => (bool) $this->user->is_active,
                    'last_login_at' => $this->user->last_login_at?->toISOString(),
                ];
            }),
            'faskes'       => $this->whenLoaded('faskes', function () {
                if (! $this->faskes) {
                    return null;
                }

                return [
                    'id'          => $this->faskes->id,
                    'nama_faskes' => $this->faskes->nama_faskes,
                    'jenis'       => $this->faskes->jenis,
                    'kota'        => $this->faskes->kota,
                    'wilayah'     => $this->faskes->relationLoaded('wilayah') && $this->faskes->wilayah
                        ? [
                            'id'           => $this->faskes->wilayah->id,
                            'nama_wilayah' => $this->faskes->wilayah->nama_wilayah,
                        ]
                        : null,
                ];
            }),
            'created_at'   => $this->created_at?->toISOString(),
            'updated_at'   => $this->updated_at?->toISOString(),
        ];
    }
}
