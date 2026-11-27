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
    $category = DrugCategory::find($request->category_id);

    if (! $category) {
        return redirect()->route('categories.index')
            ->with('error', 'Pilih kategori dulu lewat tombol Cek obat.');
    }

    return view('drugs.form', [
        'drug'     => new Drug(['category_id' => $category->id]),
        'category' => $category,
    ]);
}

public function store(Request $request)
{
    Drug::create($this->validated($request));

    return redirect()->route('drugs.index', ['category_id' => $request->category_id])
        ->with('success', 'Obat berhasil ditambahkan.');
}

public function edit(Drug $drug)
{
    return view('drugs.form', [
        'drug'     => $drug,
        'category' => $drug->category,
    ]);
}

public function update(Request $request, Drug $drug)
{
    $drug->update($this->validated($request, $drug));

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
        ]);
    }

    private function sudahDipakai(Drug $drug): bool
    {
        foreach (['stocks', 'request_items', 'offer_items'] as $tabel) {
            if (Schema::hasTable($tabel) && DB::table($tabel)->where('drug_id', $drug->id)->exists()) {
                return true;
            }
        }

        return false;
    }
}