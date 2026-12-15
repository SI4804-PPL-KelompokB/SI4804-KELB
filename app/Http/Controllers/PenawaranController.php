<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PenawaranController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($user && $user->is_active, 403, 'Akun Anda tidak aktif.');

        // Penyedia wajib terhubung dengan fasilitas kesehatan.
        if ($user->hasRole('penyedia') && $user->faskes_id === null) {
            abort(403, 'Akun penyedia belum terhubung dengan fasilitas kesehatan.');
        }

        $canManage = $user->hasRole(['faskes', 'penyedia'])
            && $user->faskes_id !== null;

        return view('penawaran.index', [
            'canManage' => $canManage,
        ]);
    }
}
