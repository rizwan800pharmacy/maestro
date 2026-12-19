<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AiAgent extends Model { protected $table='ai_agents'; protected $fillable=['organization_id','ai_provider_id','model','name','slug','status','system_prompt','tool_config','department_keys']; protected $casts=['tool_config'=>'array','department_keys'=>'array']; public function provider(){ return $this->belongsTo(AiProvider::class,'ai_provider_id'); } }
