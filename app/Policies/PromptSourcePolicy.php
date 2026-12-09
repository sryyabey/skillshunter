<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\PromptSource;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class PromptSourcePolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:PromptSource');
    }

    public function view(AuthUser $authUser, PromptSource $promptSource): bool
    {
        return $authUser->can('View:PromptSource');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:PromptSource');
    }

    public function update(AuthUser $authUser, PromptSource $promptSource): bool
    {
        return $authUser->can('Update:PromptSource');
    }

    public function delete(AuthUser $authUser, PromptSource $promptSource): bool
    {
        return $authUser->can('Delete:PromptSource');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:PromptSource');
    }

    public function restore(AuthUser $authUser, PromptSource $promptSource): bool
    {
        return $authUser->can('Restore:PromptSource');
    }

    public function forceDelete(AuthUser $authUser, PromptSource $promptSource): bool
    {
        return $authUser->can('ForceDelete:PromptSource');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:PromptSource');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:PromptSource');
    }

    public function replicate(AuthUser $authUser, PromptSource $promptSource): bool
    {
        return $authUser->can('Replicate:PromptSource');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:PromptSource');
    }
}
