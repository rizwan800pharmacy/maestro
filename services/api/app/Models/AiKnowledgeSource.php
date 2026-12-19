<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AiKnowledgeSource extends Model { protected $table='ai_knowledge_sources'; protected $fillable=['organization_id','title','source_type','content','status','metadata','agent_ids']; protected $casts=['metadata'=>'array','agent_ids'=>'array']; }
