<?php

namespace App\Policies;

use App\Models\PicFaskes;
use App\Models\User;

class PegawaiPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(['admin', 'dinkes', 'faskes']);
    }

    public function view(User $user, PicFaskes $picFaskes): bool
    {
        if ($user->hasRole(['admin', 'dinkes'])) {
            return true;
        }

        return $user->hasRole('faskes')
            && $user->faskes_id !== null
            && (int) $picFaskes->faskes_id === (int) $user->faskes_id;
    }

    public function export(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(['admin', 'dinkes']);
    }

    public function update(User $user, PicFaskes $picFaskes): bool
    {
        return $this->canManageTarget($user, $picFaskes);
    }

    public function delete(User $user, PicFaskes $picFaskes): bool
    {
        return $this->canManageTarget($user, $picFaskes);
    }

    public function toggleStatus(User $user, PicFaskes $picFaskes): bool
    {
        return $this->canManageTarget($user, $picFaskes);
    }

    public function resetPassword(User $user, PicFaskes $picFaskes): bool
    {
        return $this->canManageTarget($user, $picFaskes);
    }

    private function canManageTarget(User $user, PicFaskes $picFaskes): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        if ($user->hasRole('dinkes')) {
            $targetRole = strtolower((string) ($picFaskes->user?->role ?? ''));

            return $targetRole !== 'admin';
        }

        return false;
    }
}
