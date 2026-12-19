<?php
namespace App\Models;

class QuickReply extends TenantModel{
  protected $fillable=['tenant_id','title','content','department_id','created_by'];
}
