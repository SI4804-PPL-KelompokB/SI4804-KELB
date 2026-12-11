<?php

namespace Database\Factories;

use App\Models\Faskes;
use App\Models\PicFaskes;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PicFaskes>
 */
class PicFaskesFactory extends Factory
{
    protected $model = PicFaskes::class;

    public function definition(): array
    {
        $nama = fake('id_ID')->name();
        $jabatan = fake()->randomElement([
            'Apoteker Penanggung Jawab',
            'Petugas Farmasi',
            'Kepala Instalasi Farmasi',
            'Koordinator Logistik Obat',
            'Tenaga Teknis Kefarmasian',
        ]);

        return [
            'faskes_id' => fn () => Faskes::query()->inRandomOrder()->value('id') ?? Faskes::create([
                'nama_faskes' => 'Puskesmas ' . fake('id_ID')->city(),
                'jenis'       => 'Puskesmas',
                'alamat'      => fake('id_ID')->streetAddress(),
                'kota'        => 'Kota Bandung',
            ])->id,
            'user_id' => function (array $attributes) use ($nama, $jabatan) {
                return User::factory()->create([
                    'name'      => $nama,
                    'role'      => 'faskes',
                    'jabatan'   => $jabatan,
                    'faskes_id' => $attributes['faskes_id'],
                    'is_active' => $attributes['status_aktif'] ?? true,
                ])->id;
            },
            'nip'          => fake()->unique()->numerify('198#########00##'),
            'nama_lengkap' => $nama,
            'jabatan'      => $jabatan,
            'telepon'      => fake()->unique()->numerify('0812########'),
            'status_aktif' => true,
            'catatan'      => null,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => [
            'status_aktif' => false,
        ]);
    }
}
