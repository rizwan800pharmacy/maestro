<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
class RentalCoupon extends Model {
 protected $guarded=['id'];
 protected $casts=['signup_channels'=>'array','app_platforms'=>'array','sales_channels'=>'array','active'=>'boolean','percentage'=>'decimal:2','fixed_amount'=>'decimal:2'];
 protected $appends=['effective_status'];
 protected static function booted():void{static::creating(fn($item)=>$item->public_id??=(string)Str::ulid());}
 public function getRouteKeyName():string{return 'public_id';}
 public function getEffectiveStatusAttribute():string {
  if(!$this->active)return 'inactive';$today=now('Asia/Dubai')->toDateString();
  if($this->start_date>$today)return 'scheduled';if($this->end_date<$today)return 'expired';
  if($this->max_uses!==null&&$this->used_count>=$this->max_uses)return 'exhausted';return 'available';
 }
}
