<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
class RentalPromotion extends Model {
 protected $guarded=['id'];protected $casts=['active'=>'boolean','percentage'=>'decimal:2'];
 protected static function booted():void{static::creating(fn($item)=>$item->public_id??=(string)Str::ulid());}
 public function getRouteKeyName():string{return 'public_id';}
}
