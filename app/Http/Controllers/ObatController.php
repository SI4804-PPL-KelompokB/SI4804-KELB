<?php

namespace App\Http\Controllers;

use App\Models\DrugCategory;
use App\Models\LogAktivitas;
use App\Models\Obat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ObatController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $kategoriId = (string) $request->query('kategori_id', '');

        $query = Obat::with('kategori')->withCount('penawaranItem')->orderBy('nama_obat');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama_obat', 'like', "%{$search}%")
                    ->orWhere('komposisi', 'like', "%{$search}%");
            });
        }

        if (ctype_digit($kategoriId)) {
            $query->where('kategori_id', (int) $kategoriId);
        } else {
            $kategoriId = '';
        }

        $obatList = $query->paginate(12)->withQueryString();
        $categories = DrugCategory::orderBy('name')->get();

        return view('obat.index', compact('obatList', 'categories', 'search', 'kategoriId'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_obat' => ['required', 'string', 'max:150', 'unique:obat,nama_obat'],
            'kategori_id' => ['nullable', 'integer', 'exists:drug_categories,id'],
            'satuan' => ['required', 'string', 'max:50'],
            'komposisi' => ['nullable', 'string', 'max:1000'],
        ], [
            'nama_obat.required' => 'Nama obat wajib diisi.',
            'nama_obat.max' => 'Nama obat maksimal 150 karakter.',
            'nama_obat.unique' => 'Nama obat tersebut sudah terdaftar.',
            'kategori_id.exists' => 'Kategori obat yang dipilih tidak valid.',
            'satuan.required' => 'Satuan obat wajib diisi.',
            'satuan.max' => 'Satuan obat maksimal 50 karakter.',
        ]);

        $obat = Obat::create([
            'nama_obat' => trim($validated['nama_obat']),
            'kategori_id' => $validated['kategori_id'] ?? null,
            'satuan' => trim($validated['satuan']),
            'komposisi' => isset($validated['komposisi']) && trim((string) $validated['komposisi']) !== ''
                ? trim((string) $validated['komposisi'])
                : null,
        ]);

        LogAktivitas::record(
            'TAMBAH_MASTER_OBAT',
            "Menambahkan master obat '{$obat->nama_obat}' ({$obat->satuan}).",
            'obat',
            $obat->id
        );

        return redirect()->route('obat.index')
            ->with('success', "Master obat \"{$obat->nama_obat}\" berhasil ditambahkan.");
    }

    public function update(Request $request, Obat $obat): RedirectResponse
    {
        $validated = $request->validate([
            'nama_obat' => ['required', 'string', 'max:150', 'unique:obat,nama_obat,'.$obat->id],
            'kategori_id' => ['nullable', 'integer', 'exists:drug_categories,id'],
            'satuan' => ['required', 'string', 'max:50'],
            'komposisi' => ['nullable', 'string', 'max:1000'],
        ], [
            'nama_obat.required' => 'Nama obat wajib diisi.',
            'nama_obat.max' => 'Nama obat maksimal 150 karakter.',
            'nama_obat.unique' => 'Nama obat tersebut sudah terdaftar.',
            'kategori_id.exists' => 'Kategori obat yang dipilih tidak valid.',
            'satuan.required' => 'Satuan obat wajib diisi.',
            'satuan.max' => 'Satuan obat maksimal 50 karakter.',
        ]);

        $obat->update([
            'nama_obat' => trim($validated['nama_obat']),
            'kategori_id' => $validated['kategori_id'] ?? null,
            'satuan' => trim($validated['satuan']),
            'komposisi' => isset($validated['komposisi']) && trim((string) $validated['komposisi']) !== ''
                ? trim((string) $validated['komposisi'])
                : null,
        ]);

        LogAktivitas::record(
            'UPDATE_MASTER_OBAT',
            "Memperbarui master obat #{$obat->id}: '{$obat->nama_obat}' ({$obat->satuan}).",
            'obat',
            $obat->id
        );

        return redirect()->route('obat.index')
            ->with('success', "Master obat \"{$obat->nama_obat}\" berhasil diperbarui.");
    }

    public function destroy(Obat $obat): RedirectResponse
    {
        if ($obat->penawaranItem()->exists()) {
            return redirect()->route('obat.index')
                ->with('error', "Master obat \"{$obat->nama_obat}\" tidak dapat dihapus karena masih digunakan pada data penawaran surplus.");
        }

        $namaObat = $obat->nama_obat;
        $obatId = $obat->id;

        LogAktivitas::record(
            'HAPUS_MASTER_OBAT',
            "Menghapus master obat '{$namaObat}'.",
            'obat',
            $obatId
        );

        $obat->delete();

        return redirect()->route('obat.index')
            ->with('success', "Master obat \"{$namaObat}\" berhasil dihapus.");
    }
}
