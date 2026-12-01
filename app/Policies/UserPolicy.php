<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        if ($actor->isAdminKorwil()) {
            return true;
        }

        if ($actor->isAdminKementerian()) {
            return $actor->ministry !== null;
        }

        if ($actor->isAdminKomisariat()) {
            return $actor->komisariat_id !== null;
        }

        return $actor->isAdminDivisi()
            && $actor->komisariat_id !== null
            && $actor->division !== null;
    }

    public function create(User $actor): bool
    {
        return $this->viewAny($actor);
    }

    public function updateRole(User $actor, User $target): bool
    {
        if ($actor->id === $target->id) {
            return false;
        }

        if ($actor->isAdminKorwil()) {
            return true;
        }

        return $actor->isAdminKomisariat()
            && $actor->komisariat_id !== null
            && $target->komisariat_id === $actor->komisariat_id
            && ! in_array($target->role, [UserRole::AdminKorwil, UserRole::AdminKementerian], true);
    }
}
