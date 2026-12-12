<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStokRequest;
use App\Http\Requests\UpdateStokRequest;
use App\Models\Faskes;
use App\Models\LogAktivitas;
use App\Models\Obat;
use App\Models\Stok;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Web Controller untuk Halaman Inventaris / Stok Obat Internal (PBI-06 / F7).
 */
class StokController extends Controller
{
    /**
     * GET /stok
     * Menampilkan halaman daftar stok obat internal.
     */
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = Auth::user();
        $status = $request->query('status', 'all');
        $search = $request->query('search');
        $faskesIdFilter = $request->query('faskes_id');

        $isOwnerRole = $user->hasRole(['faskes', 'penyedia']);
        $canManage = $isOwnerRole && $user->faskes_id !== null;

        $baseQuery = Stok::query();
        if ($isOwnerRole) {
            $baseQuery->forFaskes($user->faskes_id);
        } elseif (! empty($faskesIdFilter)) {
            $baseQuery->forFaskes((int) $faskesIdFilter);
        }

        // Hitung ringkasan statistik
        $totalBatch = (clone $baseQuery)->count();
        $totalUnit = (clone $baseQuery)->sum('jumlah');
        $nearExpiredCount = (clone $baseQuery)->filterStatus('mendekati_kadaluwarsa')->count();
        $expiredCount = (clone $baseQuery)->filterStatus('kadaluwarsa')->count();

        $query = (clone $baseQuery)->with([
            'faskes:id,nama_faskes,jenis',
            'obat.kategori:id,name',
        ]);

        if (! empty($status) && $status !== 'all') {
            $query->filterStatus($status);
        }

        if (! empty($search)) {
            $query->search($search);
        }

        $stok = $query->orderBy('tgl_kadaluwarsa', 'asc')
            ->paginate(12)
            ->withQueryString();

        $obatList = Obat::with('kategori:id,name')->orderBy('nama_obat')->get();
        $faskesList = $isOwnerRole ? collect() : Faskes::orderBy('nama_faskes')->get(['id', 'nama_faskes', 'jenis']);

        return view('stok.index', compact(
            'stok',
            'obatList',
            'faskesList',
            'status',
            'search',
            'faskesIdFilter',
            'totalBatch',
            'totalUnit',
            'nearExpiredCount',
            'expiredCount',
            'canManage',
            'isOwnerRole'
        ));
    }

    /**
     * POST /stok
     * Menyimpan stok obat baru dari form Blade.
     */
    public function store(StoreStokRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $validated = $request->validated();

        $stok = Stok::create([
            'faskes_id'       => (int) $user->faskes_id,
            'obat_id'         => (int) $validated['obat_id'],
            'jumlah'          => (int) $validated['jumlah'],
            'tgl_kadaluwarsa' => $validated['tgl_kadaluwarsa'],
            'no_batch'        => trim((string) $validated['no_batch']),
        ]);

        $namaObat = $stok->obat?->nama_obat ?? "ID {$stok->obat_id}";
        LogAktivitas::record(
            'TAMBAH_STOK_OBAT',
            "Menambahkan stok obat '{$namaObat}' (Batch: {$stok->no_batch}) sebanyak {$stok->jumlah} unit.",
            'stok',
            $stok->id
        );

        return redirect()->route('stok.index')
            ->with('success', "Stok obat \"{$namaObat}\" (Batch {$stok->no_batch}) berhasil ditambahkan.");
    }

    /**
     * PUT /stok/{id}
     * Memperbarui sisa jumlah & tanggal kedaluwarsa dari form Blade.
     */
    public function update(UpdateStokRequest $request, int $id): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $stok = Stok::forFaskes($user->faskes_id)->findOrFail($id);
        $validated = $request->validated();
        $oldJumlah = $stok->jumlah;

        $stok->update([
            'obat_id'         => array_key_exists('obat_id', $validated) ? (int) $validated['obat_id'] : $stok->obat_id,
            'jumlah'          => (int) $validated['jumlah'],
            'tgl_kadaluwarsa' => $validated['tgl_kadaluwarsa'],
            'no_batch'        => array_key_exists('no_batch', $validated)
                ? trim((string) $validated['no_batch'])
                : $stok->no_batch,
        ]);

        $namaObat = $stok->obat?->nama_obat ?? "ID {$stok->obat_id}";
        LogAktivitas::record(
            'UPDATE_STOK_OBAT',
            "Memperbarui stok '{$namaObat}' (Batch: {$stok->no_batch}) dari {$oldJumlah} menjadi {$stok->jumlah} unit.",
            'stok',
            $stok->id
        );

        return redirect()->route('stok.index')
            ->with('success', "Data stok \"{$namaObat}\" berhasil diperbarui.");
    }

    /**
     * DELETE /stok/{id}
     * Menghapus rekaman stok obat dari form Blade.
     */
    public function destroy(int $id): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $stok = Stok::with('obat:id,nama_obat')
            ->forFaskes($user->faskes_id)
            ->findOrFail($id);

        $namaObat = $stok->obat?->nama_obat ?? "ID {$stok->obat_id}";
        $noBatch = $stok->no_batch;

        LogAktivitas::record(
            'HAPUS_STOK_OBAT',
            "Menghapus rekaman stok '{$namaObat}' (Batch: {$noBatch}).",
            'stok',
            $stok->id
        );

        $stok->delete();

        return redirect()->route('stok.index')
            ->with('success', "Rekaman stok \"{$namaObat}\" (Batch {$noBatch}) berhasil dihapus.");
    }
}
