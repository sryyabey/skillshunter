<?php

namespace App\Policies;

use App\Models\RiskAiRun;
use App\Models\User;

class RiskAiRunPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:Skill');
    }

    public function view(User $user, RiskAiRun $record): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, RiskAiRun $record): bool
    {
        return false;
    }

    public function delete(User $user, RiskAiRun $record): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
