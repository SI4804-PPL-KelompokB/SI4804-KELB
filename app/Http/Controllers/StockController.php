<?php

namespace App\Http\Controllers;

use App\Models\Drug;
use App\Models\Stock;
use Illuminate\Http\Request;

class StockController extends Controller
{
    public function index(Request $request)
    {
        $stocks = Stock::with('drug.category')
            ->where('faskes_id', $this->faskesId())
            ->when($request->filled('q'), fn ($q) => $q->whereHas('drug', fn ($d) => $d->where('name', 'like', '%' . $request->q . '%')))
            ->orderBy('expiry_date')
            ->get();

        return view('stocks.index', compact('stocks'));
    }

    public function create()
    {
        return view('stocks.form', [
            'stock' => new Stock,
            'drugs' => Drug::with('category')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        Stock::create($this->validated($request) + ['faskes_id' => $this->faskesId()]);

        return redirect()->route('stocks.index')->with('success', 'Stok berhasil ditambahkan.');
    }

    public function edit(Stock $stock)
    {
        $this->pastikanMilikSendiri($stock);

        return view('stocks.form', [
            'stock' => $stock,
            'drugs' => Drug::with('category')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Stock $stock)
    {
        $this->pastikanMilikSendiri($stock);
        $stock->update($this->validated($request));

        return redirect()->route('stocks.index')->with('success', 'Stok berhasil diubah.');
    }

    public function destroy(Stock $stock)
    {
        $this->pastikanMilikSendiri($stock);
        $stock->delete();

        return redirect()->route('stocks.index')->with('success', 'Stok berhasil dihapus.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'drug_id'     => 'required|exists:drugs,id',
            'quantity'    => 'required|integer|min:0|max:1000000',
            'expiry_date' => 'required|date',
        ]);
    }

    // Faskes milik user yang login. User tanpa faskes ditolak.
    private function faskesId(): int
    {
        $id = auth()->user()->faskes_id;
        abort_if($id === null, 403, 'Akun Anda belum terhubung ke fasilitas kesehatan.');

        return $id;
    }

    // Mencegah faskes lain mengubah atau menghapus stok yang bukan miliknya.
    private function pastikanMilikSendiri(Stock $stock): void
    {
        abort_if($stock->faskes_id !== $this->faskesId(), 403);
    }
}