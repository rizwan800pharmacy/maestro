<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class OwnerUser extends Authenticatable implements FilamentUser
{
    use HasFactory, Notifiable;

    protected $table = 'owner_users';

    protected $fillable = [
        'name',
        'email',
        'password',
        'is_active',
        'is_super_admin',
        'permissions_json',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'is_super_admin' => 'boolean',
            'permissions_json' => 'array',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return (bool) ($this->is_active && $this->is_super_admin);
    }
}
