<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasApiTokens;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'avatar_path',
        'password',
        'tenant_id',
    	'is_admin',
	    'department_id',
        'presence',
        'mode',
	    'capacity_limit',
        'speaks_arabic',
        'personal_number',
        'mobile_number',
        'personal_bridge_enabled',
        'personal_bridge_start_time',
        'personal_bridge_end_time',
        'is_super_admin',
        'permissions_json',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $appends = [
        'avatar_url',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'is_super_admin' => 'boolean',
            'speaks_arabic' => 'boolean',
            'personal_number' => 'boolean',
            'personal_bridge_enabled' => 'boolean',
            'permissions_json' => 'array',
        ];
    }

    public function conversations()
    {
        return $this->hasMany(Conversation::class, 'assigned_to', 'id');
    }

    public function getAvatarUrlAttribute(): ?string
    {
        if (empty($this->avatar_path)) {
            return null;
        }
        return Storage::disk('public')->url($this->avatar_path);
    }
}
