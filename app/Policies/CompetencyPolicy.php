<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Competency;
use App\Models\User;

class CompetencyPolicy
{
    private function sameOrg(User $user, Competency $competency): bool
    {
        return $user->organization_id !== null
            && $user->organization_id === $competency->organization_id;
    }

    public function update(User $user, Competency $competency): bool
    {
        return $this->sameOrg($user, $competency);
    }

    public function delete(User $user, Competency $competency): bool
    {
        return $this->sameOrg($user, $competency);
    }
}
