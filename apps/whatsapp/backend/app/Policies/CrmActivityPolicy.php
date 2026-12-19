<?php

namespace App\Policies;

use App\Models\CrmActivity;
use App\Models\User;
use App\Services\Auth\PermissionService;

class CrmActivityPolicy
{
    public function __construct(
        private readonly PermissionService $permissionService
    ) {
    }

    public function viewAny(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'crm.activities.view');
    }

    public function create(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'crm.activities.create');
    }

    public function complete(User $user, CrmActivity $activity): bool
    {
        if (!$this->permissionService->hasPermission($user, 'crm.activities.complete')) {
            return false;
        }

        if (!empty($user->is_admin) || !empty($user->is_super_admin)) {
            return true;
        }

        return (int) $activity->assigned_user_id === (int) $user->id;
    }
}
