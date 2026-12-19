<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
class RentalReplacementProposal extends Model {
 protected $guarded=['id'];protected $casts=['start_date'=>'date:Y-m-d','end_date'=>'date:Y-m-d'];
 protected static function booted():void{static::creating(fn($item)=>$item->public_id??=(string)Str::ulid());}
 public function vehicle(){return $this->belongsTo(RentalVehicle::class,'rental_vehicle_id');}
 public function scopeBlockingBetween($query,string $start,string $end){return $query->where('start_date','<',$end)->where(fn($q)=>$q->where('status','active')->orWhere(fn($q)=>$q->where('status','reserved')->where('end_date','>',$start)));}
}
