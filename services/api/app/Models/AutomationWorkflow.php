<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AutomationWorkflow extends Model { protected $table='automation_workflows'; protected $fillable=['organization_id','name','slug','description','status','trigger_type','definition','department_keys','published_version_id']; protected $casts=['definition'=>'array','department_keys'=>'array']; public function runs(){return $this->hasMany(AutomationWorkflowRun::class,'workflow_id');} }
