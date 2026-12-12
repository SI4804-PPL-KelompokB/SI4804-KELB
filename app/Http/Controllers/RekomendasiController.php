<?php

namespace App\Http\Controllers;

use App\Models\Urgensi;
use App\Models\Wilayah;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RekomendasiController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        $urgensiList = Urgensi::orderBy('batas_waktu_jam')
            ->orderBy('nama_level')
            ->get(['id', 'nama_level', 'batas_waktu_jam']);

        $wilayahList = Wilayah::orderBy('nama_wilayah')
            ->get(['id', 'nama_wilayah']);

        $canManage = $user->hasRole(['admin', 'dinkes'])
            && (bool) $user->is_active;

        return view('rekomendasi.index', compact('urgensiList', 'wilayahList', 'canManage'));
    }
}
