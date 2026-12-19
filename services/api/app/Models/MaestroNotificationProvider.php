<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class MaestroNotificationProvider extends Model {
 protected $guarded=['id'];protected $hidden=['secret'];protected $casts=['settings'=>'array','secret'=>'encrypted'];
}
