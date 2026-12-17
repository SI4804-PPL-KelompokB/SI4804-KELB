<?php

namespace App\Http\Controllers;

class GuestController extends Controller
{
    /**
     * Menampilkan halaman utama untuk pengunjung.
     */
    public function index()
    {
        return view('guest.index');
    }
}
