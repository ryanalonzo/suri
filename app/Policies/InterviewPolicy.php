<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Interview;
use App\Models\User;

class InterviewPolicy
{
    private function sameOrg(User $user, Interview $interview): bool
    {
        return $user->organization_id !== null
            && $user->organization_id === $interview->organization_id;
    }

    public function viewAny(User $user): bool
    {
        return $user->organization_id !== null;
    }

    public function view(User $user, Interview $interview): bool
    {
        return $this->sameOrg($user, $interview);
    }

    public function create(User $user): bool
    {
        return $user->organization_id !== null;
    }

    public function update(User $user, Interview $interview): bool
    {
        return $this->sameOrg($user, $interview);
    }
}
