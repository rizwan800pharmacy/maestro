<?php

namespace App\Policies;

use App\Models\Contact;
use App\Models\User;
use App\Services\Auth\PermissionService;

class ContactPolicy
{
    public function __construct(
        private readonly PermissionService $permissionService
    ) {
    }

    public function viewAny(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'crm.contacts.view');
    }

    public function view(User $user, Contact $contact): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'crm.contacts.create');
    }

    public function update(User $user, Contact $contact): bool
    {
        return $this->permissionService->hasPermission($user, 'crm.contacts.update');
    }

    public function delete(User $user, Contact $contact): bool
    {
        return $this->permissionService->hasPermission($user, 'crm.contacts.delete');
    }
}
