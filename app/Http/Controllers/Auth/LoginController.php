<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    /**
     * Menampilkan halaman login.
     */
    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectBasedOnRole(Auth::user());
        }

        return view('auth.login');
    }

    /**
     * Memproses login pengguna.
     */
    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $user = User::where('email', $validated['email'])->first();

        // Periksa akun dan password.
        if (
            ! $user ||
            ! Auth::validate([
                'email' => $validated['email'],
                'password' => $validated['password'],
            ])
        ) {
            throw ValidationException::withMessages([
                'email' => 'Kombinasi email dan kata sandi yang Anda masukkan tidak sesuai.',
            ]);
        }

        // Periksa status akun.
        if (! $user->is_active) {
            throw ValidationException::withMessages([
                'email' => 'Akun Anda sedang dinonaktifkan. Hubungi Administrator.',
            ]);
        }

        // Login berdasarkan akun yang ditemukan.
        $remember = $request->boolean('remember');

        Auth::login($user, $remember);

        // Catat waktu login.
        $user->recordLogin();

        // Regenerasi session untuk keamanan.
        $request->session()->regenerate();

        // Arahkan berdasarkan role dari database.
        return $this->redirectBasedOnRole($user)
            ->with(
                'success',
                "Selamat datang kembali, {$user->name}! Berhasil masuk sebagai {$user->role_label}."
            );
    }

    /**
     * Logout pengguna.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('status', 'Anda telah berhasil keluar dari sistem MedStock.id.');
    }

    /**
     * Redirect sesuai role pengguna.
     */
    protected function redirectBasedOnRole(User $user): RedirectResponse
    {
        $role = strtolower($user->role ?? '');

        return match ($role) {
            'admin' => redirect()->route('admin.dashboard'),
            'dinkes' => redirect()->route('dinkes.dashboard'),
            'penyedia' => redirect()->route('penyedia.dashboard'),
            'faskes' => redirect()->route('faskes.dashboard'),
            default => abort(403, 'Role akun tidak dikenali.'),
        };
    }
}
