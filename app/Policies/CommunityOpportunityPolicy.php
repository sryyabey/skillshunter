<?php

namespace App\Policies;

use App\Models\CommunityOpportunity;
use App\Models\User;

class CommunityOpportunityPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->hasRole(config('filament-shield.super_admin.name')) ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:CommunityOpportunity');
    }

    public function view(User $user, CommunityOpportunity $record): bool
    {
        return $user->can('View:CommunityOpportunity');
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, CommunityOpportunity $record): bool
    {
        return $user->can('Update:CommunityOpportunity');
    }

    public function delete(User $user, CommunityOpportunity $record): bool
    {
        return false;
    }
}
