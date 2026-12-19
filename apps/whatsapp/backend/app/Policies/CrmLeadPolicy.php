<?php

namespace App\Policies;

use App\Models\CrmLead;
use App\Models\User;
use App\Services\Auth\PermissionService;

class CrmLeadPolicy
{
    public function __construct(
        private readonly PermissionService $permissionService
    ) {
    }

    public function viewAny(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'crm.leads.view');
    }

    public function view(User $user, CrmLead $lead): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'crm.leads.create');
    }

    public function update(User $user, CrmLead $lead): bool
    {
        return $this->permissionService->hasPermission($user, 'crm.leads.update');
    }
}
