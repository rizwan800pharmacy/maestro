<?php

namespace App\Policies;

use App\Models\ContactNote;
use App\Models\User;
use App\Services\Auth\PermissionService;

class ContactNotePolicy
{
    public function __construct(
        private readonly PermissionService $permissionService
    ) {
    }

    public function viewAny(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'crm.notes.view');
    }

    public function view(User $user, ContactNote $note): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'crm.notes.create');
    }

    public function update(User $user, ContactNote $note): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, ContactNote $note): bool
    {
        return $this->create($user);
    }
}
