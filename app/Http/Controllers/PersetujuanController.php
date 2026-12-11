<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PersetujuanController extends Controller
{
    /**
     * PBI-13: Halaman Tanggapan & Persetujuan Bantuan Penyedia.
     */
    public function index(): View
    {
        $user = Auth::user()->load('faskes');
        $canRespond = $user->hasRole(['penyedia', 'faskes', 'dinkes', 'admin'])
            && (bool) $user->is_active;

        return view('persetujuan.index', compact('user', 'canRespond'));
    }
}
