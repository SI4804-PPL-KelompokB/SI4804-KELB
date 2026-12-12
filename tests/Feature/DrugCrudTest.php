<?php

namespace Tests\Feature;

use App\Models\Drug;
use App\Models\DrugCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DrugCrudTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        return User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    private function makeFaskes(): User
    {
        return User::factory()->create([
            'role' => 'faskes',
            'is_active' => true,
        ]);
    }

    public function test_non_admin_cannot_access_drugs_index(): void
    {
        $faskes = $this->makeFaskes();

        $this->actingAs($faskes)
            ->get(route('drugs.index'))
            ->assertForbidden();
    }

    public function test_admin_can_create_filter_update_and_delete_drug(): void
    {
        $admin = $this->makeAdmin();
        $catA = DrugCategory::create(['name' => 'Resusitasi Darurat']);
        $catB = DrugCategory::create(['name' => 'Antikonvulsan']);

        $this->actingAs($admin)
            ->get(route('drugs.create'))
            ->assertOk()
            ->assertSee('Tambah Data Obat Baru');

        $this->actingAs($admin)
            ->post(route('drugs.store'), [
                'category_id' => $catA->id,
                'name' => 'Epinephrine 1 mg/mL Inj',
                'composition' => 'Epinephrine 1 mg per ampul',
            ])
            ->assertRedirect(route('drugs.index', ['category_id' => $catA->id]));

        $this->assertDatabaseHas('drugs', [
            'category_id' => $catA->id,
            'name' => 'Epinephrine 1 mg/mL Inj',
        ]);

        Drug::create([
            'category_id' => $catB->id,
            'name' => 'Diazepam 5 mg/mL Inj',
            'composition' => 'Diazepam 10 mg',
        ]);

        $this->actingAs($admin)
            ->get(route('drugs.index', ['q' => 'Epinephrine', 'category_id' => $catA->id]))
            ->assertOk()
            ->assertSee('Epinephrine 1 mg/mL Inj')
            ->assertDontSee('Diazepam 5 mg/mL Inj');

        $drug = Drug::where('name', 'Epinephrine 1 mg/mL Inj')->firstOrFail();

        $this->actingAs($admin)
            ->put(route('drugs.update', $drug), [
                'category_id' => $catA->id,
                'name' => 'Epinephrine 1 mg/mL Injeksi',
                'composition' => 'Epinephrine bitartrate 1 mg/mL',
            ])
            ->assertRedirect(route('drugs.index', ['category_id' => $catA->id]));

        $this->assertDatabaseHas('drugs', [
            'id' => $drug->id,
            'name' => 'Epinephrine 1 mg/mL Injeksi',
        ]);

        $this->actingAs($admin)
            ->delete(route('drugs.destroy', $drug))
            ->assertRedirect(route('drugs.index', ['category_id' => $catA->id]));

        $this->assertDatabaseMissing('drugs', ['id' => $drug->id]);
    }

    public function test_duplicate_drug_name_fails_validation(): void
    {
        $admin = $this->makeAdmin();
        $category = DrugCategory::create(['name' => 'Analgesik']);

        Drug::create([
            'category_id' => $category->id,
            'name' => 'Morfin Sulfat 10 mg',
        ]);

        $this->actingAs($admin)
            ->post(route('drugs.store'), [
                'category_id' => $category->id,
                'name' => 'Morfin Sulfat 10 mg',
            ])
            ->assertSessionHasErrors('name');
    }
}