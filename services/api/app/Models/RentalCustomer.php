<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
class RentalCustomer extends Model {
 protected $table = 'rental_customers'; protected $guarded = ['id']; protected $casts = ['license_expires_at'=>'date','testing'=>'boolean'];
 protected static function booted(): void { static::creating(fn($model) => $model->public_id ??= (string) Str::ulid()); }
 public function getRouteKeyName(): string { return 'public_id'; }
 public function rentals() { return $this->hasMany(CarRental::class); }
}
