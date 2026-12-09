<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\PromptJob;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class PromptJobPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:PromptJob');
    }

    public function view(AuthUser $authUser, PromptJob $promptJob): bool
    {
        return $authUser->can('View:PromptJob');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:PromptJob');
    }

    public function update(AuthUser $authUser, PromptJob $promptJob): bool
    {
        return $authUser->can('Update:PromptJob');
    }

    public function delete(AuthUser $authUser, PromptJob $promptJob): bool
    {
        return $authUser->can('Delete:PromptJob');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:PromptJob');
    }

    public function restore(AuthUser $authUser, PromptJob $promptJob): bool
    {
        return $authUser->can('Restore:PromptJob');
    }

    public function forceDelete(AuthUser $authUser, PromptJob $promptJob): bool
    {
        return $authUser->can('ForceDelete:PromptJob');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:PromptJob');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:PromptJob');
    }

    public function replicate(AuthUser $authUser, PromptJob $promptJob): bool
    {
        return $authUser->can('Replicate:PromptJob');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:PromptJob');
    }
}
