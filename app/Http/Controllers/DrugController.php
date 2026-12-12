<?php

namespace App\Http\Controllers;

use App\Models\Drug;
use App\Models\DrugCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DrugController extends Controller
{
    public function index(Request $request)
    {
        $drugs = Drug::with('category')
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->category_id))
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%' . $request->q . '%'))
            ->orderBy('name')
            ->get();

        $categories = DrugCategory::orderBy('name')->get();

        return view('drugs.index', compact('drugs', 'categories'));
    }

    public function create(Request $request)
    {
        $categories = DrugCategory::orderBy('name')->get();
        $selectedCategoryId = $request->filled('category_id')
            ? (int) $request->category_id
            : $categories->first()?->id;

        return view('drugs.form', [
            'drug'       => new Drug(['category_id' => $selectedCategoryId]),
            'categories' => $categories,
            'category'   => $categories->firstWhere('id', $selectedCategoryId),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        Drug::create($data);

        return redirect()->route('drugs.index', ['category_id' => $data['category_id']])
            ->with('success', 'Obat berhasil ditambahkan.');
    }

    public function edit(Drug $drug)
    {
        $categories = DrugCategory::orderBy('name')->get();

        return view('drugs.form', [
            'drug'       => $drug,
            'categories' => $categories,
            'category'   => $drug->category,
        ]);
    }

    public function update(Request $request, Drug $drug)
    {
        $data = $this->validated($request, $drug);
        $drug->update($data);

        return redirect()->route('drugs.index', ['category_id' => $drug->category_id])
            ->with('success', 'Obat berhasil diubah.');
    }

    public function destroy(Drug $drug)
    {
        if ($this->sudahDipakai($drug)) {
            return back()->with('error', 'Obat sudah dipakai di data stok, permintaan, atau penawaran, tidak bisa dihapus.');
        }

        $categoryId = $drug->category_id;
        $drug->delete();

        return redirect()->route('drugs.index', ['category_id' => $categoryId])
            ->with('success', 'Obat berhasil dihapus.');
    }

    private function validated(Request $request, ?Drug $drug = null): array
    {
        return $request->validate([
            'category_id' => 'required|exists:drug_categories,id',
            'name'        => 'required|string|max:150|unique:drugs,name' . ($drug ? ',' . $drug->id : ''),
            'composition' => 'nullable|string|max:1000',
        ], [
            'category_id.required' => 'Kategori obat wajib dipilih.',
            'category_id.exists'   => 'Kategori obat yang dipilih tidak valid.',
            'name.required'        => 'Nama obat wajib diisi.',
            'name.max'             => 'Nama obat maksimal 150 karakter.',
            'name.unique'          => 'Nama obat sudah terdaftar.',
            'composition.max'      => 'Komposisi maksimal 1000 karakter.',
        ]);
    }

    private function sudahDipakai(Drug $drug): bool
    {
        $checks = [
            ['table' => 'stocks', 'column' => 'drug_id'],
            ['table' => 'permintaan_items', 'column' => 'drug_id'],
            ['table' => 'penawaran', 'column' => 'drug_id'],
        ];

        foreach ($checks as $check) {
            $table = $check['table'];
            $column = $check['column'];

            if (
                Schema::hasTable($table)
                && Schema::hasColumn($table, $column)
                && DB::table($table)->where($column, $drug->id)->exists()
            ) {
                return true;
            }
        }

        return false;
    }
}
