<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Rubric;
use App\Models\User;

class RubricPolicy
{
    private function sameOrg(User $user, Rubric $rubric): bool
    {
        return $user->organization_id !== null
            && $user->organization_id === $rubric->organization_id;
    }

    public function view(User $user, Rubric $rubric): bool
    {
        return $this->sameOrg($user, $rubric);
    }

    public function update(User $user, Rubric $rubric): bool
    {
        return $this->sameOrg($user, $rubric);
    }

    /** Promote draft -> expert_reviewed. */
    public function review(User $user, Rubric $rubric): bool
    {
        return $this->sameOrg($user, $rubric);
    }

    /** Publish expert_reviewed -> live. */
    public function publish(User $user, Rubric $rubric): bool
    {
        return $this->sameOrg($user, $rubric);
    }
}
