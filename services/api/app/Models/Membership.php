<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class Membership extends Model
{
    protected $fillable = ['organization_id', 'user_id', 'status', 'role_key'];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function hasPermission(string $permission): bool
    {
        return DB::table('role_permissions')->where('role_key', $this->role_key)
            ->where('permission_key', $permission)->exists();
    }

    public function permissionKeys(): array
    {
        return DB::table('role_permissions')->where('role_key', $this->role_key)
            ->orderBy('permission_key')->pluck('permission_key')->all();
    }
}
