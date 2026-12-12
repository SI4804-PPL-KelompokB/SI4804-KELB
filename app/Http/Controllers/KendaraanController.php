<?php

namespace App\Http\Controllers;

use App\Models\Kendaraan;
use App\Models\LogAktivitas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class KendaraanController extends Controller
{
    /**
     * PBI-14: Menampilkan daftar kendaraan/kurir internal milik penyedia
     * (R: Read - Lihat daftar)
     */
    public function index(): View|RedirectResponse
    {
        $user = Auth::user()->load('faskes');
        $faskesId = $user->faskes_id;

        if (! $faskesId) {
            return redirect()->route('dashboard')
                ->with('error', 'Akun Anda belum terhubung dengan fasilitas kesehatan.');
        }

        $kendaraan = Kendaraan::where('faskes_id', $faskesId)
            ->orderBy('created_at', 'desc')
            ->get();

        return view('penyedia.kendaraan.index', compact('user', 'kendaraan'));
    }

    /**
     * PBI-14: Form tambah kendaraan/kurir baru
     * (C: Create - Tambah kurir/ambulans)
     */
    public function create(): View|RedirectResponse
    {
        $user = Auth::user()->load('faskes');
        if (! $user->faskes_id) {
            return redirect()->route('dashboard')
                ->with('error', 'Akun Anda belum terhubung dengan fasilitas kesehatan.');
        }

        $jenisKendaraan = Kendaraan::JENIS_KENDARAAN;

        return view('penyedia.kendaraan.create', compact('user', 'jenisKendaraan'));
    }

    /**
     * PBI-14: Simpan data kendaraan/kurir baru ke database
     */
    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if (! $user->faskes_id) {
            return redirect()->route('dashboard')
                ->with('error', 'Akun Anda belum terhubung dengan fasilitas kesehatan.');
        }

        $validated = $request->validate([
            'nama_kurir' => ['required', 'string', 'max:255'],
            'jenis_kendaraan' => ['required', 'string', 'in:'.implode(',', Kendaraan::JENIS_KENDARAAN)],
            'plat_nomor' => ['required', 'string', 'max:20', 'unique:kendaraan,plat_nomor'],
            'nomor_telepon' => ['nullable', 'string', 'max:20'],
            'status' => ['required', 'string', 'in:aktif,nonaktif,maintenance'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ], [
            'nama_kurir.required' => 'Nama kurir wajib diisi.',
            'jenis_kendaraan.required' => 'Jenis kendaraan wajib dipilih.',
            'jenis_kendaraan.in' => 'Jenis kendaraan yang dipilih tidak valid.',
            'plat_nomor.required' => 'Plat nomor wajib diisi.',
            'plat_nomor.unique' => 'Plat nomor sudah terdaftar di sistem.',
            'status.required' => 'Status kendaraan wajib dipilih.',
            'status.in' => 'Status kendaraan yang dipilih tidak valid.',
        ]);

        $validated['faskes_id'] = $user->faskes_id;

        $kendaraan = Kendaraan::create($validated);

        LogAktivitas::record(
            'TAMBAH_KURIR_KENDARAAN',
            "Menambahkan kurir/kendaraan '{$kendaraan->nama_kurir}' ({$kendaraan->jenis_kendaraan} - {$kendaraan->plat_nomor}).",
            'kendaraan',
            $kendaraan->id,
            $user->id,
            $user->faskes_id
        );

        return redirect()->route('penyedia.kendaraan.index')
            ->with('success', 'Data kendaraan/kurir "'.$validated['nama_kurir'].'" berhasil ditambahkan.');
    }

    /**
     * PBI-14: Form edit data kendaraan/kurir
     * (U: Update - Edit plat nomor dan data lainnya)
     */
    public function edit(Kendaraan $kendaraan): View|RedirectResponse
    {
        $user = Auth::user()->load('faskes');

        // Pastikan kendaraan milik faskes penyedia ini
        if ($kendaraan->faskes_id !== $user->faskes_id) {
            return redirect()->route('penyedia.kendaraan.index')
                ->with('error', 'Akses ditolak: Kendaraan ini bukan milik fasilitas Anda.');
        }

        $jenisKendaraan = Kendaraan::JENIS_KENDARAAN;

        return view('penyedia.kendaraan.edit', compact('user', 'kendaraan', 'jenisKendaraan'));
    }

    /**
     * PBI-14: Update data kendaraan/kurir di database
     */
    public function update(Request $request, Kendaraan $kendaraan): RedirectResponse
    {
        $user = Auth::user();

        // Pastikan kendaraan milik faskes penyedia ini
        if ($kendaraan->faskes_id !== $user->faskes_id) {
            return redirect()->route('penyedia.kendaraan.index')
                ->with('error', 'Akses ditolak: Kendaraan ini bukan milik fasilitas Anda.');
        }

        $validated = $request->validate([
            'nama_kurir' => ['required', 'string', 'max:255'],
            'jenis_kendaraan' => ['required', 'string', 'in:'.implode(',', Kendaraan::JENIS_KENDARAAN)],
            'plat_nomor' => ['required', 'string', 'max:20', 'unique:kendaraan,plat_nomor,'.$kendaraan->id],
            'nomor_telepon' => ['nullable', 'string', 'max:20'],
            'status' => ['required', 'string', 'in:aktif,nonaktif,maintenance'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ], [
            'nama_kurir.required' => 'Nama kurir wajib diisi.',
            'jenis_kendaraan.required' => 'Jenis kendaraan wajib dipilih.',
            'jenis_kendaraan.in' => 'Jenis kendaraan yang dipilih tidak valid.',
            'plat_nomor.required' => 'Plat nomor wajib diisi.',
            'plat_nomor.unique' => 'Plat nomor sudah terdaftar oleh kendaraan lain.',
            'status.required' => 'Status kendaraan wajib dipilih.',
            'status.in' => 'Status kendaraan yang dipilih tidak valid.',
        ]);

        $oldPlat = $kendaraan->plat_nomor;
        $kendaraan->update($validated);

        LogAktivitas::record(
            'UPDATE_KURIR_KENDARAAN',
            "Memperbarui kurir/kendaraan '{$kendaraan->nama_kurir}' (plat: {$oldPlat} -> {$kendaraan->plat_nomor}, status: {$kendaraan->status}).",
            'kendaraan',
            $kendaraan->id,
            $user->id,
            $user->faskes_id
        );

        return redirect()->route('penyedia.kendaraan.index')
            ->with('success', 'Data kendaraan/kurir "'.$validated['nama_kurir'].'" berhasil diperbarui.');
    }

    /**
     * PBI-14: Hapus data kendaraan/kurir
     * (D: Delete - Hapus kurir)
     */
    public function destroy(Kendaraan $kendaraan): RedirectResponse
    {
        $user = Auth::user();

        // Pastikan kendaraan milik faskes penyedia ini
        if ($kendaraan->faskes_id !== $user->faskes_id) {
            return redirect()->route('penyedia.kendaraan.index')
                ->with('error', 'Akses ditolak: Kendaraan ini bukan milik fasilitas Anda.');
        }

        if ($kendaraan->isReferenced()) {
            return redirect()->route('penyedia.kendaraan.index')
                ->with('error', 'Kendaraan/kurir "'.$kendaraan->nama_kurir.'" tidak dapat dihapus karena masih digunakan pada surat jalan pengiriman.');
        }

        $kendaraanId = $kendaraan->id;
        $namaKurir = $kendaraan->nama_kurir;
        $platNomor = $kendaraan->plat_nomor;

        LogAktivitas::record(
            'HAPUS_KURIR_KENDARAAN',
            "Menghapus kurir/kendaraan '{$namaKurir}' ({$platNomor}).",
            'kendaraan',
            $kendaraanId,
            $user->id,
            $user->faskes_id
        );

        $kendaraan->delete();

        return redirect()->route('penyedia.kendaraan.index')
            ->with('success', 'Data kendaraan/kurir "'.$namaKurir.'" berhasil dihapus dari sistem.');
    }
}
