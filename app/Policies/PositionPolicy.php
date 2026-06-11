<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Position;
use App\Models\User;

class PositionPolicy
{
    /**
     * Same-org access is the baseline tenant guard for every action.
     */
    private function sameOrg(User $user, Position $position): bool
    {
        return $user->organization_id !== null
            && $user->organization_id === $position->organization_id;
    }

    public function viewAny(User $user): bool
    {
        return $user->organization_id !== null;
    }

    public function view(User $user, Position $position): bool
    {
        return $this->sameOrg($user, $position);
    }

    public function create(User $user): bool
    {
        return $user->organization_id !== null;
    }

    public function update(User $user, Position $position): bool
    {
        return $this->sameOrg($user, $position);
    }

    public function delete(User $user, Position $position): bool
    {
        return $this->sameOrg($user, $position);
    }
}
