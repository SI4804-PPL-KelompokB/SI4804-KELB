<?php

namespace App\Http\Controllers;

use App\Models\DrugCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class DrugCategoryController extends Controller
{
    public function index()
    {
        $categories = DrugCategory::orderBy('name')->get();
        $dipakai = $this->hitungObatPerKategori();

        return view('categories.index', compact('categories', 'dipakai'));
    }

    public function create()
    {
        return view('categories.form', ['category' => new DrugCategory]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100|unique:drug_categories,name',
        ], [
            'name.required' => 'Nama kategori obat wajib diisi.',
            'name.max' => 'Nama kategori obat maksimal 100 karakter.',
            'name.unique' => 'Nama kategori obat tersebut sudah ada.',
        ]);

        DrugCategory::create($data);

        return redirect()->route('categories.index')
            ->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function edit(DrugCategory $category)
    {
        return view('categories.form', compact('category'));
    }

    public function update(Request $request, DrugCategory $category)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100|unique:drug_categories,name,'.$category->id,
        ], [
            'name.required' => 'Nama kategori obat wajib diisi.',
            'name.max' => 'Nama kategori obat maksimal 100 karakter.',
            'name.unique' => 'Nama kategori obat tersebut sudah ada.',
        ]);

        $category->update($data);

        return redirect()->route('categories.index')
            ->with('success', 'Kategori berhasil diubah.');
    }

    public function destroy(DrugCategory $category)
    {
        if (($this->hitungObatPerKategori()[$category->id] ?? 0) > 0) {
            return back()->with('error', 'Kategori masih dipakai oleh data obat, tidak bisa dihapus.');
        }

        $category->delete();

        return redirect()->route('categories.index')
            ->with('success', 'Kategori berhasil dihapus.');
    }

    // Jumlah obat per kategori berdasarkan tabel master obat (kategori_id).
    private function hitungObatPerKategori(): array
    {
        if (! Schema::hasTable('obat')) {
            return [];
        }

        return \DB::table('obat')
            ->whereNotNull('kategori_id')
            ->selectRaw('kategori_id, count(*) as total')
            ->groupBy('kategori_id')
            ->pluck('total', 'kategori_id')
            ->all();
    }
}
