<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
class RentalSeasonRate extends Model {
 protected $guarded=['id'];protected $casts=['start_date'=>'date:Y-m-d','end_date'=>'date:Y-m-d','daily_rate'=>'decimal:2','active'=>'boolean'];
 protected static function booted():void{static::creating(fn($item)=>$item->public_id??=(string)Str::ulid());}
 public function getRouteKeyName():string{return 'public_id';}
}
