<?php

namespace App\Policies;

use App\Models\CommunitySource;
use App\Models\User;

class CommunitySourcePolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->hasRole(config('filament-shield.super_admin.name')) ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:CommunitySource');
    }

    public function view(User $user, CommunitySource $record): bool
    {
        return $user->can('View:CommunitySource');
    }

    public function create(User $user): bool
    {
        return $user->can('Create:CommunitySource');
    }

    public function update(User $user, CommunitySource $record): bool
    {
        return $user->can('Update:CommunitySource');
    }

    public function delete(User $user, CommunitySource $record): bool
    {
        return false;
    }
}
