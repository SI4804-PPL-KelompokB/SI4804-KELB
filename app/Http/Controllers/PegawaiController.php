<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePegawaiRequest;
use App\Http\Requests\UpdatePegawaiRequest;
use App\Models\Faskes;
use App\Models\LogAktivitas;
use App\Models\PicFaskes;
use App\Models\User;
use App\Services\PegawaiService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PegawaiController extends Controller
{
    public function __construct(
        private readonly PegawaiService $pegawaiService
    ) {
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', PicFaskes::class);

        /** @var User $user */
        $user = Auth::user();

        $filters = [
            'q'         => trim((string) ($request->query('q', $request->query('search', '')))),
            'faskes_id' => (string) $request->query('faskes_id', ''),
            'role'      => strtolower(trim((string) $request->query('role', ''))),
            'status'    => strtolower(trim((string) $request->query('status', ''))),
        ];

        if ($user->hasRole('faskes') || ! ctype_digit($filters['faskes_id'])) {
            $filters['faskes_id'] = '';
        }

        if (! in_array($filters['role'], PicFaskes::ROLES, true)) {
            $filters['role'] = '';
        }

        if (! in_array($filters['status'], ['aktif', 'nonaktif'], true)) {
            $filters['status'] = '';
        }

        $pegawai = $this->pegawaiService
            ->filteredQuery($user, $filters)
            ->paginate(10)
            ->withQueryString();

        $stats = $this->pegawaiService->stats($user);

        $faskesList = $user->hasRole('faskes')
            ? Faskes::whereKey($user->faskes_id)->orderBy('nama_faskes')->get()
            : Faskes::orderBy('nama_faskes')->get();

        $canManage = $user->hasRole(['admin', 'dinkes']);
        $allowedRoles = $user->hasRole('admin')
            ? PicFaskes::ROLES
            : ['dinkes', 'faskes', 'penyedia'];

        $hasFilter = $filters['q'] !== ''
            || $filters['faskes_id'] !== ''
            || $filters['role'] !== ''
            || $filters['status'] !== '';

        return view('pegawai.index', compact(
            'pegawai',
            'stats',
            'faskesList',
            'canManage',
            'allowedRoles',
            'filters',
            'hasFilter',
            'user'
        ));
    }

    public function show(PicFaskes $pegawai): View
    {
        $pegawai->load(['user', 'faskes.wilayah']);
        Gate::authorize('view', $pegawai);

        /** @var User $user */
        $user = Auth::user();
        $canManage = $user->can('update', $pegawai);

        $logs = class_exists(LogAktivitas::class)
            ? LogAktivitas::with('user:id,name')
                ->where(function ($query) use ($pegawai) {
                    $query->where('user_id', $pegawai->user_id)
                        ->orWhere(function ($sub) use ($pegawai) {
                            $sub->where('tabel_terkait', 'pic_faskes')
                                ->where('id_referensi', $pegawai->id);
                        });
                })
                ->latest()
                ->limit(15)
                ->get()
            : collect();

        return view('pegawai.show', compact('pegawai', 'logs', 'canManage', 'user'));
    }

    public function store(StorePegawaiRequest $request): RedirectResponse
    {
        $pic = $this->pegawaiService->create($request->validated(), Auth::user());

        return redirect()->route('pegawai.index')
            ->with('success', "Pegawai / PIC \"{$pic->nama_lengkap}\" berhasil ditambahkan.");
    }

    public function update(UpdatePegawaiRequest $request, PicFaskes $pegawai): RedirectResponse
    {
        try {
            $updated = $this->pegawaiService->update($pegawai, $request->validated(), Auth::user());
        } catch (DomainException $e) {
            return redirect()->route('pegawai.index')
                ->with('error', $e->getMessage());
        }

        return redirect()->route('pegawai.index')
            ->with('success', "Data pegawai / PIC \"{$updated->nama_lengkap}\" berhasil diperbarui.");
    }

    public function destroy(PicFaskes $pegawai): RedirectResponse
    {
        $pegawai->loadMissing('user');
        Gate::authorize('delete', $pegawai);

        $nama = $pegawai->nama_lengkap;

        try {
            $this->pegawaiService->delete($pegawai, Auth::user());
        } catch (DomainException $e) {
            return redirect()->route('pegawai.index')
                ->with('error', $e->getMessage());
        }

        return redirect()->route('pegawai.index')
            ->with('success', "Data pegawai / PIC \"{$nama}\" berhasil dihapus.");
    }

    public function toggleStatus(PicFaskes $pegawai): RedirectResponse
    {
        $pegawai->loadMissing('user');
        Gate::authorize('toggleStatus', $pegawai);

        try {
            $updated = $this->pegawaiService->toggleStatus($pegawai, Auth::user());
        } catch (DomainException $e) {
            return redirect()->route('pegawai.index')
                ->with('error', $e->getMessage());
        }

        $statusLabel = $updated->status_aktif ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->route('pegawai.index')
            ->with('success', "Akun PIC \"{$updated->nama_lengkap}\" berhasil {$statusLabel}.");
    }

    public function resetPassword(Request $request, PicFaskes $pegawai): RedirectResponse
    {
        $pegawai->loadMissing('user');
        Gate::authorize('resetPassword', $pegawai);

        $passwordRules = ['required', 'string', 'min:8'];
        if ($request->has('password_confirmation')) {
            $passwordRules[] = 'confirmed';
        }

        $validated = $request->validate([
            'password' => $passwordRules,
        ], [
            'password.required'  => 'Kata sandi baru wajib diisi.',
            'password.min'       => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $this->pegawaiService->resetPassword($pegawai, $validated['password'], Auth::user());

        return redirect()->route('pegawai.index')
            ->with('success', "Kata sandi untuk \"{$pegawai->nama_lengkap}\" berhasil direset.");
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        Gate::authorize('export', PicFaskes::class);

        $filters = $request->only(['q', 'search', 'faskes_id', 'role', 'status']);

        return $this->pegawaiService->exportCsv(Auth::user(), $filters);
    }
}
