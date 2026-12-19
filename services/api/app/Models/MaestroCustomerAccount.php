<?php
namespace App\Models;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;
class MaestroCustomerAccount extends Authenticatable {
 use HasApiTokens;
 protected $guarded=['id'];protected $hidden=['identifier'];protected $casts=['testing'=>'boolean','notification_preferences'=>'array'];
 protected static function booted():void{static::creating(fn($account)=>$account->public_id??=(string)Str::ulid());}
}
