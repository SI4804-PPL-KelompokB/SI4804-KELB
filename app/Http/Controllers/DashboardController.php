<?php

namespace App\Http\Controllers;

use App\Models\Rekomendasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Redirect central dashboard ke role masing-masing
     */
    public function index(): RedirectResponse
    {
        $role = strtolower(Auth::user()->role ?? '');

        return match ($role) {
            'admin' => redirect()->route('admin.dashboard'),
            'dinkes' => redirect()->route('dinkes.dashboard'),
            'penyedia' => redirect()->route('penyedia.dashboard'),
            default => redirect()->route('faskes.dashboard'),
        };
    }

    /**
     * Dashboard Fasilitas Kesehatan (Faskes)
     */
    public function faskes(): View
    {
        $user = Auth::user()->load('faskes');

        return view('dashboard.faskes', compact('user'));
    }

    /**
     * Dashboard Dinas Kesehatan (Dinkes)
     */
    public function dinkes(): View
    {
        $user = Auth::user();

        return view('dashboard.dinkes', compact('user'));
    }

    /**
     * Dashboard Penyedia Obat (Gudang Farmasi / Apotek)
     */
    public function penyedia(): View
    {
        $user = Auth::user()->load('faskes');

        $pendingBantuanCount = 0;
        if ($user->faskes_id !== null) {
            $pendingBantuanCount = Rekomendasi::where('penyedia_faskes_id', $user->faskes_id)
                ->where('status', Rekomendasi::STATUS_MENUNGGU)
                ->whereDoesntHave('persetujuan')
                ->count();
        }

        return view('dashboard.penyedia', compact('user', 'pendingBantuanCount'));
    }

    /**
     * Dashboard Administrator Sistem (Admin)
     */
    public function admin(): View
    {
        $user = Auth::user();

        return view('dashboard.admin', compact('user'));
    }
}
