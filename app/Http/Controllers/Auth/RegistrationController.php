<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AccountRegistration;
use App\Models\Inbox;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RegistrationController extends Controller
{
    /**
     * Menampilkan halaman formulir pendaftaran.
     */
    public function create()
    {
        return view('auth.register');
    }

    /**
     * Menyimpan pengajuan pendaftaran akun.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:255'],

            'email' => [
                'required',
                'email',
                'max:255',
                'lowercase',
                Rule::notIn([]),
            ],

            'role' => [
                'required',
                Rule::in(AccountRegistration::ALLOWED_ROLES),
            ],

            'nama_institusi' => ['required', 'string', 'max:255'],

            'jenis_institusi' => [
                'nullable',
                Rule::in([
                    'Puskesmas',
                    'Rumah Sakit',
                    'Klinik',
                    'Gudang Farmasi',
                ]),
            ],

            'alamat_institusi' => ['required', 'string'],

            'telepon' => ['required', 'string', 'max:30'],

            'jabatan' => ['nullable', 'string', 'max:120'],

            'nip' => ['nullable', 'string', 'max:50'],

            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'role.required' => 'Silakan pilih jenis akun.',
            'role.in' => 'Jenis akun yang dipilih tidak valid.',
            'nama_institusi.required' => 'Nama institusi wajib diisi.',
            'alamat_institusi.required' => 'Alamat institusi wajib diisi.',
            'telepon.required' => 'Nomor telepon wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak sesuai.',
        ]);

        // Validasi domain email berdasarkan role.
        $domainRole = [
            'faskes' => '@faskes.co.id',
            'penyedia' => '@penyedia.co.id',
            'dinkes' => '@dinkes.co.id',
        ];

        $email = strtolower(trim($validated['email']));
        $role = $validated['role'];

        if (!Str::endsWith($email, $domainRole[$role])) {
            throw ValidationException::withMessages([
                'email' => 'Email untuk role ' . ucfirst($role)
                    . ' harus menggunakan domain '
                    . $domainRole[$role],
            ]);
        }

        // Pastikan email belum digunakan oleh akun yang sudah ada.
        if (User::where('email', $email)->exists()) {
            throw ValidationException::withMessages([
                'email' => 'Email ini sudah terdaftar. Silakan gunakan email lain.',
            ]);
        }

        // Pengajuan pending atau approved tidak boleh didaftarkan ulang.
        $hasActiveRegistration = AccountRegistration::where('email', $email)
            ->whereIn('status', [
                AccountRegistration::STATUS_PENDING,
                AccountRegistration::STATUS_APPROVED,
            ])
            ->exists();

        if ($hasActiveRegistration) {
            throw ValidationException::withMessages([
                'email' => 'Email ini sudah memiliki pengajuan aktif.',
            ]);
        }

        $admin = User::where('role', 'admin')
            ->where('is_active', true)
            ->first();

        if (!$admin) {
            return back()
                ->withInput($request->except(['password', 'password_confirmation']))
                ->withErrors([
                    'email' => 'Pendaftaran belum dapat diproses. Admin belum tersedia.',
                ]);
        }

        // Buat kode pendaftaran yang unik.
        do {
            $kodePendaftaran = 'MS-' . strtoupper(Str::random(12));
        } while (
            AccountRegistration::where('kode_pendaftaran', $kodePendaftaran)->exists()
        );

        // Simpan pengajuan dan notifikasi dalam satu transaksi.
        $registration = DB::transaction(function () use (
            $validated,
            $email,
            $role,
            $kodePendaftaran,
            $admin
        ) {
            $registration = AccountRegistration::create([
                'nama_lengkap' => $validated['nama_lengkap'],
                'email' => $email,
                'password' => $validated['password'],
                'role' => $role,
                'nama_institusi' => $validated['nama_institusi'],
                'jenis_institusi' => $validated['jenis_institusi'] ?? null,
                'alamat_institusi' => $validated['alamat_institusi'],
                'telepon' => $validated['telepon'],
                'jabatan' => $validated['jabatan'] ?? null,
                'nip' => $validated['nip'] ?? null,
                'kode_pendaftaran' => $kodePendaftaran,
                'status' => AccountRegistration::STATUS_PENDING,
            ]);

            Inbox::create([
                'pengirim_id' => $admin->id,
                'penerima_id' => $admin->id,
                'subjek' => 'Pengajuan Pendaftaran Akun Baru',
                'isi' => "Ada pengajuan pendaftaran akun baru.\n\n"
                    . "Nama: {$registration->nama_lengkap}\n"
                    . "Email: {$registration->email}\n"
                    . "Role: {$registration->role}\n"
                    . "Institusi: {$registration->nama_institusi}\n"
                    . "Kode Pendaftaran: {$registration->kode_pendaftaran}\n\n"
                    . "Silakan periksa pengajuan melalui menu pendaftaran akun.",
                'is_read' => false,
                'deleted_by_pengirim' => false,
                'deleted_by_penerima' => false,
            ]);

            return $registration;
        });

        return redirect()
            ->back()
            ->with('success', 'Pengajuan berhasil dikirim. Simpan kode pendaftaran Anda.')
            ->with('kode_pendaftaran', $registration->kode_pendaftaran);
    }
}
