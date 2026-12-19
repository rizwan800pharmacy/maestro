<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AutomationWorkflowRun extends Model { protected $table='automation_workflow_runs'; protected $fillable=['external_key','organization_id','workflow_id','status','input','output','error']; protected $casts=['input'=>'array','output'=>'array']; public function workflow(){ return $this->belongsTo(AutomationWorkflow::class); } }
