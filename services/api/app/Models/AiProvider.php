<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AiProvider extends Model { protected $table='ai_providers'; protected $fillable=['organization_id','name','provider','model','status','is_default','settings']; protected $casts=['settings'=>'array','is_default'=>'boolean']; }
