<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AccountRegistration;
use App\Models\Faskes;
use App\Models\Inbox;
use App\Models\PicFaskes;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AccountRegistrationController extends Controller
{
    /**
     * Menampilkan daftar pengajuan.
     */
    public function index(Request $request): View
    {
        $query = AccountRegistration::query();

        if ($request->filled('status') && in_array(
            $request->status,
            ['pending', 'approved', 'rejected'],
            true
        )) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $keyword = trim($request->search);

            $query->where(function ($q) use ($keyword) {
                $q->where('nama_lengkap', 'like', "%{$keyword}%")
                    ->orWhere('email', 'like', "%{$keyword}%")
                    ->orWhere('nama_institusi', 'like', "%{$keyword}%")
                    ->orWhere('kode_pendaftaran', 'like', "%{$keyword}%");
            });
        }

        $registrations = $query
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $counts = [
            'pending' => AccountRegistration::where('status', 'pending')->count(),
            'approved' => AccountRegistration::where('status', 'approved')->count(),
            'rejected' => AccountRegistration::where('status', 'rejected')->count(),
        ];

        return view('admin.registrations.index', compact(
            'registrations',
            'counts'
        ));
    }

    /**
     * Menampilkan detail pengajuan.
     */
    public function show(AccountRegistration $registration): View
    {
        $registration->load(['reviewer', 'user']);

        return view('admin.registrations.show', compact('registration'));
    }

    /**
     * Menyetujui pengajuan.
     */
    public function approve(AccountRegistration $registration): RedirectResponse
    {
        $admin = auth()->user();

        DB::transaction(function () use ($registration, $admin) {
            $application = AccountRegistration::whereKey($registration->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$application->isPending()) {
                throw ValidationException::withMessages([
                    'registration' => 'Pengajuan ini sudah pernah diproses.',
                ]);
            }

            if (!in_array($application->role, AccountRegistration::ALLOWED_ROLES, true)) {
                throw ValidationException::withMessages([
                    'registration' => 'Role pengajuan tidak valid.',
                ]);
            }

            if (User::where('email', $application->email)->exists()) {
                throw ValidationException::withMessages([
                    'registration' => 'Email sudah digunakan oleh akun lain.',
                ]);
            }

            $faskesId = null;

            // Buat institusi baru untuk Faskes dan Penyedia.
            if (in_array($application->role, ['faskes', 'penyedia'], true)) {
                $jenis = $application->role === 'penyedia'
                    ? 'Gudang Farmasi'
                    : $application->jenis_institusi;

                if (!in_array($jenis, Faskes::JENIS, true)) {
                    throw ValidationException::withMessages([
                        'registration' => 'Jenis institusi belum valid.',
                    ]);
                }

                if ($application->nip && PicFaskes::where('nip', $application->nip)->exists()) {
                    throw ValidationException::withMessages([
                        'registration' => 'NIP sudah digunakan oleh PIC lain.',
                    ]);
                }

                if (PicFaskes::where('telepon', $application->telepon)->exists()) {
                    throw ValidationException::withMessages([
                        'registration' => 'Nomor telepon sudah digunakan oleh PIC lain.',
                    ]);
                }

                $faskes = Faskes::create([
                    'nama_faskes' => $application->nama_institusi,
                    'jenis' => $jenis,
                    'alamat' => $application->alamat_institusi,
                    'kota' => 'Kota Bandung',
                    'telepon' => $application->telepon,
                ]);

                $faskesId = $faskes->id;
            }

            // Buat akun pengguna.
            $user = User::create([
                'name' => $application->nama_lengkap,
                'email' => $application->email,
                'password' => $application->password,
                'role' => $application->role,
                'jabatan' => $application->jabatan,
                'faskes_id' => $faskesId,
                'is_active' => true,
            ]);

            // Buat PIC untuk Faskes dan Penyedia.
            if (in_array($application->role, ['faskes', 'penyedia'], true)) {
                PicFaskes::create([
                    'user_id' => $user->id,
                    'faskes_id' => $faskesId,
                    'nip' => $application->nip,
                    'nama_lengkap' => $application->nama_lengkap,
                    'jabatan' => $application->jabatan ?: 'Penanggung Jawab',
                    'telepon' => $application->telepon,
                    'status_aktif' => true,
                    'catatan' => 'PIC dibuat melalui persetujuan pendaftaran MedStock.id.',
                ]);
            }

            // Perbarui status pengajuan.
            $application->update([
                'status' => 'approved',
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
                'alasan_penolakan' => null,
                'user_id' => $user->id,
            ]);

            Inbox::create([
                'pengirim_id' => $admin->id,
                'penerima_id' => $admin->id,
                'subjek' => 'Pengajuan Akun Disetujui',
                'isi' => "Pengajuan akun berhasil disetujui.\n\n"
                    . "Nama: {$application->nama_lengkap}\n"
                    . "Email: {$application->email}\n"
                    . "Institusi: {$application->nama_institusi}",
                'is_read' => false,
                'deleted_by_pengirim' => false,
                'deleted_by_penerima' => false,
            ]);
        });

        return redirect()
            ->route('admin.registrations.show', $registration)
            ->with('success', 'Pengajuan berhasil disetujui. Akun pengguna sudah dibuat.');
    }

    /**
     * Menolak pengajuan dengan alasan.
     */
    public function reject(Request $request, AccountRegistration $registration): RedirectResponse
    {
        $validated = $request->validate([
            'alasan_penolakan' => [
                'required',
                'string',
                'min:10',
                'max:2000',
            ],
        ], [
            'alasan_penolakan.required' => 'Alasan penolakan wajib diisi.',
            'alasan_penolakan.min' => 'Alasan penolakan minimal 10 karakter.',
            'alasan_penolakan.max' => 'Alasan penolakan maksimal 2000 karakter.',
        ]);

        $admin = auth()->user();

        DB::transaction(function () use ($registration, $validated, $admin) {
            $application = AccountRegistration::whereKey($registration->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$application->isPending()) {
                throw ValidationException::withMessages([
                    'registration' => 'Pengajuan ini sudah pernah diproses.',
                ]);
            }

            $application->update([
                'status' => 'rejected',
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
                'alasan_penolakan' => $validated['alasan_penolakan'],
            ]);

            Inbox::create([
                'pengirim_id' => $admin->id,
                'penerima_id' => $admin->id,
                'subjek' => 'Pengajuan Akun Ditolak',
                'isi' => "Pengajuan akun telah ditolak.\n\n"
                    . "Nama: {$application->nama_lengkap}\n"
                    . "Email: {$application->email}\n"
                    . "Institusi: {$application->nama_institusi}\n"
                    . "Alasan: {$validated['alasan_penolakan']}",
                'is_read' => false,
                'deleted_by_pengirim' => false,
                'deleted_by_penerima' => false,
            ]);
        });

        return redirect()
            ->route('admin.registrations.show', $registration)
            ->with('success', 'Pengajuan berhasil ditolak.');
    }
}
