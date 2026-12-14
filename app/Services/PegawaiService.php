<?php

namespace App\Services;

use App\Models\LogAktivitas;
use App\Models\PicFaskes;
use App\Models\User;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PegawaiService
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function filteredQuery(User $actor, array $filters = []): Builder
    {
        $query = PicFaskes::query()->with([
            'user:id,name,email,role,jabatan,faskes_id,is_active,last_login_at',
            'faskes:id,nama_faskes,jenis,kota,wilayah_id',
            'faskes.wilayah:id,nama_wilayah',
        ]);

        if ($actor->hasRole('faskes')) {
            $query->byFaskes($actor->faskes_id ?? -1);
        } elseif (! empty($filters['faskes_id']) && ctype_digit((string) $filters['faskes_id'])) {
            $query->byFaskes((int) $filters['faskes_id']);
        }

        $search = $filters['search'] ?? $filters['q'] ?? null;
        if (! empty($search)) {
            $query->search((string) $search);
        }

        if (! empty($filters['role'])) {
            $query->byRole((string) $filters['role']);
        }

        $status = (string) ($filters['status'] ?? '');
        if ($status === 'aktif' || $status === '1') {
            $query->active(true);
        } elseif ($status === 'nonaktif' || $status === '0') {
            $query->active(false);
        }

        return $query->orderBy('nama_lengkap');
    }

    /**
     * Ringkasan statistik PIC faskes sesuai cakupan peran pengguna.
     *
     * @return array{total: int, aktif: int, nonaktif: int, faskes_terhubung: int}
     */
    public function stats(User $actor): array
    {
        $base = PicFaskes::query();
        if ($actor->hasRole('faskes')) {
            $base->byFaskes($actor->faskes_id ?? -1);
        }

        return [
            'total'            => (clone $base)->count(),
            'aktif'            => (clone $base)->active(true)->count(),
            'nonaktif'         => (clone $base)->active(false)->count(),
            'faskes_terhubung' => (clone $base)->whereNotNull('faskes_id')->distinct('faskes_id')->count('faskes_id'),
        ];
    }

    /**
     * Membuat akun User dan profil PicFaskes secara atomik dalam DB transaction.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, ?User $actor = null): PicFaskes
    {
        return DB::transaction(function () use ($data, $actor) {
            $statusAktif = array_key_exists('status_aktif', $data) && $data['status_aktif'] !== null
                ? (bool) $data['status_aktif']
                : true;

            $faskesId = ! empty($data['faskes_id']) ? (int) $data['faskes_id'] : null;

            $user = User::create([
                'name'      => $data['nama_lengkap'],
                'email'     => $data['email'],
                'password'  => Hash::make((string) $data['password']),
                'role'      => $data['role'],
                'jabatan'   => $data['jabatan'],
                'faskes_id' => $faskesId,
                'is_active' => $statusAktif,
            ]);

            $pic = PicFaskes::create([
                'user_id'      => $user->id,
                'faskes_id'    => $faskesId,
                'nip'          => $data['nip'] ?? null,
                'nama_lengkap' => $data['nama_lengkap'],
                'jabatan'      => $data['jabatan'],
                'telepon'      => $data['telepon'] ?? null,
                'status_aktif' => $statusAktif,
                'catatan'      => $data['catatan'] ?? null,
            ]);

            $this->recordLog(
                'TAMBAH_PEGAWAI',
                "Menambahkan pegawai/PIC '{$pic->nama_lengkap}' ({$user->role}, email: {$user->email}).",
                $pic->id,
                $actor?->id,
                $pic->faskes_id
            );

            return $pic->load(['user', 'faskes.wilayah']);
        });
    }

    /**
     * Memperbarui data User dan PicFaskes secara atomik dalam DB transaction.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(PicFaskes $pic, array $data, ?User $actor = null): PicFaskes
    {
        $actorId = $actor?->id ?? Auth::id();
        $statusAktif = array_key_exists('status_aktif', $data) && $data['status_aktif'] !== null
            ? (bool) $data['status_aktif']
            : $pic->status_aktif;

        if ($actorId !== null && (int) $pic->user_id === (int) $actorId && ! $statusAktif) {
            throw new DomainException('Anda tidak dapat menonaktifkan akun Anda sendiri yang sedang login.');
        }

        return DB::transaction(function () use ($pic, $data, $statusAktif, $actorId) {
            $faskesId = array_key_exists('faskes_id', $data)
                ? (! empty($data['faskes_id']) ? (int) $data['faskes_id'] : null)
                : $pic->faskes_id;

            $userPayload = [
                'name'      => $data['nama_lengkap'],
                'email'     => $data['email'],
                'role'      => $data['role'],
                'jabatan'   => $data['jabatan'],
                'faskes_id' => $faskesId,
                'is_active' => $statusAktif,
            ];

            if (! empty($data['password'])) {
                $userPayload['password'] = Hash::make((string) $data['password']);
            }

            $pic->loadMissing('user');
            $pic->user->updateOrFail($userPayload);

            $pic->update([
                'faskes_id'    => $faskesId,
                'nip'          => array_key_exists('nip', $data) ? $data['nip'] : $pic->nip,
                'nama_lengkap' => $data['nama_lengkap'],
                'jabatan'      => $data['jabatan'],
                'telepon'      => array_key_exists('telepon', $data) ? $data['telepon'] : $pic->telepon,
                'status_aktif' => $statusAktif,
                'catatan'      => array_key_exists('catatan', $data) ? $data['catatan'] : $pic->catatan,
            ]);

            $this->recordLog(
                'UPDATE_PEGAWAI',
                "Memperbarui data pegawai/PIC '{$pic->nama_lengkap}' ({$data['role']}, email: {$data['email']}).",
                $pic->id,
                $actorId,
                $pic->faskes_id
            );

            return $pic->fresh(['user', 'faskes.wilayah']);
        });
    }

    /**
     * Mengubah status aktif PIC dan akun login User secara bersamaan.
     */
    public function toggleStatus(PicFaskes $pic, ?User $actor = null): PicFaskes
    {
        $actorId = $actor?->id ?? Auth::id();
        if ($actorId !== null && (int) $pic->user_id === (int) $actorId) {
            throw new DomainException('Anda tidak dapat mengubah status aktif akun Anda sendiri yang sedang login.');
        }

        return DB::transaction(function () use ($pic, $actorId) {
            $newStatus = ! $pic->status_aktif;

            $pic->loadMissing('user');
            $pic->update(['status_aktif' => $newStatus]);
            $pic->user->updateOrFail(['is_active' => $newStatus]);

            $label = $newStatus ? 'Aktif' : 'Nonaktif';
            $this->recordLog(
                'UBAH_STATUS_PEGAWAI',
                "Mengubah status aktif pegawai/PIC '{$pic->nama_lengkap}' menjadi {$label}.",
                $pic->id,
                $actorId,
                $pic->faskes_id
            );

            return $pic->fresh(['user', 'faskes.wilayah']);
        });
    }

    /**
     * Mereset kata sandi akun User terkait PIC.
     */
    public function resetPassword(PicFaskes $pic, string $newPassword, ?User $actor = null): PicFaskes
    {
        $actorId = $actor?->id ?? Auth::id();

        return DB::transaction(function () use ($pic, $newPassword, $actorId) {
            $pic->loadMissing('user');
            $pic->user->update(['password' => Hash::make($newPassword)]);

            $this->recordLog(
                'RESET_PASSWORD_PEGAWAI',
                "Mereset kata sandi akun pegawai/PIC '{$pic->nama_lengkap}' ({$pic->user->email}).",
                $pic->id,
                $actorId,
                $pic->faskes_id
            );

            return $pic->fresh(['user', 'faskes.wilayah']);
        });
    }

    /**
     * Menghapus (soft delete) data PIC dan menonaktifkan akun User setelah validasi keamanan.
     */
    public function delete(PicFaskes $pic, ?User $actor = null): void
    {
        $actorId = $actor?->id ?? Auth::id();

        if ($actorId !== null && (int) $pic->user_id === (int) $actorId) {
            throw new DomainException('Anda tidak dapat menghapus akun Anda sendiri yang sedang login.');
        }

        $blockers = $pic->activeDataBlockers();
        if ($blockers !== []) {
            throw new DomainException(
                "Data pegawai/PIC \"{$pic->nama_lengkap}\" tidak dapat dihapus karena masih terikat pada "
                . implode(', ', $blockers) . '.'
            );
        }

        DB::transaction(function () use ($pic, $actorId) {
            $pic->loadMissing('user');
            $email = $pic->user?->email ?? '-';
            $nama = $pic->nama_lengkap;
            $picId = $pic->id;
            $faskesId = $pic->faskes_id;

            $this->recordLog(
                'HAPUS_PEGAWAI',
                "Menghapus pegawai/PIC '{$nama}' (email: {$email}).",
                $picId,
                $actorId,
                $faskesId
            );

            $pic->update(['status_aktif' => false]);
            $pic->user?->update(['is_active' => false]);
            $pic->delete();
        });
    }

    /**
     * Mengekspor daftar pegawai / PIC faskes terfilter ke file CSV.
     *
     * @param  array<string, mixed>  $filters
     */
    public function exportCsv(User $actor, array $filters = []): StreamedResponse
    {
        $rows = $this->filteredQuery($actor, $filters)->get();
        $filename = 'data-pegawai-pic-faskes-' . now()->format('Ymd-His') . '.csv';

        $this->recordLog(
            'EKSPOR_PEGAWAI_CSV',
            "Mengekspor {$rows->count()} data pegawai/PIC faskes ke CSV.",
            null,
            $actor->id,
            $actor->faskes_id
        );

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // UTF-8 BOM agar Excel membaca karakter Indonesia dengan benar
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'ID',
                'NIP',
                'Nama Lengkap',
                'Email',
                'Peran',
                'Jabatan',
                'Fasilitas Kesehatan',
                'Telepon',
                'Status',
                'Catatan',
                'Terdaftar Pada',
            ]);

            foreach ($rows as $item) {
                fputcsv($handle, [
                    $item->id,
                    $this->sanitizeCsvCell($item->nip ?? '-'),
                    $this->sanitizeCsvCell($item->nama_lengkap),
                    $this->sanitizeCsvCell($item->user?->email ?? '-'),
                    $this->sanitizeCsvCell($item->user?->role_label ?? '-'),
                    $this->sanitizeCsvCell($item->jabatan),
                    $this->sanitizeCsvCell($item->faskes?->nama_faskes ?? 'Otoritas Terpusat'),
                    $this->sanitizeCsvCell($item->telepon ?? '-'),
                    $item->status_aktif ? 'Aktif' : 'Nonaktif',
                    $this->sanitizeCsvCell($item->catatan ?? '-'),
                    $item->created_at?->format('Y-m-d H:i:s') ?? '-',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    private function sanitizeCsvCell(string $value): string
    {
        $trimmed = ltrim($value);
        if ($trimmed !== '' && in_array($trimmed[0], ['=', '+', '@'], true)) {
            return "'" . $value;
        }

        return $value;
    }

    private function recordLog(
        string $aktivitas,
        string $deskripsi,
        ?int $idReferensi = null,
        ?int $userId = null,
        ?int $faskesId = null
    ): void {
        if (! class_exists(LogAktivitas::class)) {
            return;
        }

        LogAktivitas::record(
            $aktivitas,
            $deskripsi,
            'pic_faskes',
            $idReferensi,
            $userId,
            $faskesId
        );
    }
}
