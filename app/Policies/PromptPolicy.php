<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Prompt;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class PromptPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Prompt');
    }

    public function view(AuthUser $authUser, Prompt $prompt): bool
    {
        return $authUser->can('View:Prompt');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:Prompt');
    }

    public function update(AuthUser $authUser, Prompt $prompt): bool
    {
        return $authUser->can('Update:Prompt');
    }

    public function delete(AuthUser $authUser, Prompt $prompt): bool
    {
        return $authUser->can('Delete:Prompt');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:Prompt');
    }

    public function restore(AuthUser $authUser, Prompt $prompt): bool
    {
        return $authUser->can('Restore:Prompt');
    }

    public function forceDelete(AuthUser $authUser, Prompt $prompt): bool
    {
        return $authUser->can('ForceDelete:Prompt');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:Prompt');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:Prompt');
    }

    public function replicate(AuthUser $authUser, Prompt $prompt): bool
    {
        return $authUser->can('Replicate:Prompt');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:Prompt');
    }
}
