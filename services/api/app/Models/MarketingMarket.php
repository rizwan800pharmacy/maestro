<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MarketingMarket extends Model
{
    protected $fillable = ['code', 'name', 'currency', 'timezone', 'active'];
    protected $casts = ['active' => 'boolean'];
}
