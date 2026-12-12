<?php

namespace App\Http\Controllers;

use App\Models\Obat;
use App\Models\Penawaran;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PenawaranItemController extends Controller
{
    public function index(Request $request, int $penawaranId): View
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($user && $user->is_active, 403, 'Akun Anda tidak aktif.');

        $query = Penawaran::query();
        if ($user->hasRole(['faskes', 'penyedia'])) {
            $query->where('faskes_id', $user->faskes_id);
        }

        $penawaran = $query->with('faskes')->findOrFail($penawaranId);

        $canManage = $user->hasRole(['faskes', 'penyedia'])
            && $user->faskes_id !== null
            && $penawaran->isEditable();

        $obatList = Obat::with('kategori')->orderBy('nama_obat')->get();

        return view('penawaran.items', [
            'penawaran' => $penawaran,
            'canManage' => $canManage,
            'obatList'  => $obatList,
        ]);
    }
}
