<?php

namespace App\Policies;

use App\Models\RiskAiResult;
use App\Models\User;

class RiskAiResultPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:Skill');
    }

    public function view(User $user, RiskAiResult $record): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, RiskAiResult $record): bool
    {
        return false;
    }

    public function delete(User $user, RiskAiResult $record): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
