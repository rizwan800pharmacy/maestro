<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
class RentalLocationFee extends Model {
 protected $guarded=['id'];protected $casts=['amount'=>'decimal:2','active'=>'boolean'];
 protected static function booted():void{static::creating(fn($item)=>$item->public_id??=(string)Str::ulid());}
 public function getRouteKeyName():string{return 'public_id';}
 public function origin(){return $this->belongsTo(RentalLocation::class,'origin_id');}
 public function destination(){return $this->belongsTo(RentalLocation::class,'destination_id');}
}
