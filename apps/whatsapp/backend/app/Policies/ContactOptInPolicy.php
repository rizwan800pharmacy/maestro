<?php

namespace App\Policies;

use App\Models\ContactOptIn;
use App\Models\User;
use App\Services\Auth\PermissionService;

class ContactOptInPolicy
{
    public function __construct(
        private readonly PermissionService $permissionService
    ) {
    }

    public function viewAny(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'crm.optins.manage');
    }

    public function view(User $user, ContactOptIn $optIn): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'crm.optins.manage');
    }
}
