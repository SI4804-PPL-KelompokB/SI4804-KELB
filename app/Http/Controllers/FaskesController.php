<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFaskesRequest;
use App\Http\Requests\UpdateFaskesRequest;
use App\Models\Faskes;
use App\Models\Wilayah;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class FaskesController extends Controller
{
    /**
     * GET /faskes
     * Menampilkan halaman daftar fasilitas kesehatan.
     */
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = Auth::user();

        $filters = [
            'q'          => trim((string) $request->query('q', '')),
            'jenis'      => (string) $request->query('jenis', ''),
            'wilayah_id' => (string) $request->query('wilayah_id', ''),
        ];

        if (! in_array($filters['jenis'], Faskes::JENIS, true)) {
            $filters['jenis'] = '';
        }

        if (! ctype_digit($filters['wilayah_id'])) {
            $filters['wilayah_id'] = '';
        }

        $query = Faskes::with('wilayah')
            ->filter($filters)
            ->orderBy('nama_faskes');

        $faskes = $query->paginate(10)->withQueryString();
        $wilayah = Wilayah::orderBy('nama_wilayah')->get();
        $totalFaskes = Faskes::count();
        $canManage = $user->hasRole(['admin', 'dinkes']);
        $hasFilter = $filters['q'] !== ''
            || $filters['jenis'] !== ''
            || $filters['wilayah_id'] !== '';

        return view('faskes.index', compact(
            'faskes',
            'wilayah',
            'canManage',
            'totalFaskes',
            'filters',
            'hasFilter'
        ));
    }

    /**
     * POST /faskes
     * Menyimpan faskes baru dari form Blade.
     */
    public function store(StoreFaskesRequest $request): RedirectResponse
    {
        $faskes = Faskes::create($request->validated());

        Faskes::recordLog(
            'TAMBAH_FASKES',
            "Menambahkan fasilitas kesehatan '{$faskes->nama_faskes}' ({$faskes->jenis}).",
            $faskes->id,
            $faskes->id
        );

        return redirect()->route('faskes.index')
            ->with('success', "Fasilitas Kesehatan \"{$faskes->nama_faskes}\" berhasil ditambahkan.");
    }

    /**
     * PUT /faskes/{faskes}
     * Memperbarui data faskes.
     */
    public function update(
        UpdateFaskesRequest $request,
        Faskes $faskes
    ): RedirectResponse {
        $oldNama = $faskes->nama_faskes;

        $faskes->update($request->validated());

        Faskes::recordLog(
            'UPDATE_FASKES',
            "Memperbarui fasilitas kesehatan '{$oldNama}' menjadi '{$faskes->nama_faskes}' ({$faskes->jenis}).",
            $faskes->id,
            $faskes->id
        );

        return redirect()->route('faskes.index')
            ->with('success', "Fasilitas Kesehatan \"{$faskes->nama_faskes}\" berhasil diperbarui.");
    }

    /**
     * DELETE /faskes/{faskes}
     * Menghapus data faskes.
     */
        public function destroy(Faskes $faskes): RedirectResponse
    {
        $blockers = $faskes->deletionBlockers();

        if ($blockers !== []) {
            return redirect()->route('faskes.index')
                ->with(
                    'error',
                    "Fasilitas Kesehatan \"{$faskes->nama_faskes}\" tidak dapat dihapus karena masih memiliki "
                    . implode(', ', $blockers) . '.'
                );
        }

        $namaFaskes = $faskes->nama_faskes;
        $jenis = $faskes->jenis;
        $faskesId = $faskes->id;

        Faskes::recordLog(
            'HAPUS_FASKES',
            "Menghapus fasilitas kesehatan '{$namaFaskes}' ({$jenis}).",
            $faskesId
        );

        $faskes->delete();

        return redirect()->route('faskes.index')
            ->with('success', "Fasilitas Kesehatan \"{$namaFaskes}\" berhasil dihapus.");
    }
}
