<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class LinkedInOAuthSetting extends Model
{
    protected $table = 'linkedin_oauth_settings';
    protected $fillable = ['organization_id', 'client_id', 'client_secret'];
    protected $hidden = ['client_secret'];
    protected $casts = ['client_secret' => 'encrypted'];
}
