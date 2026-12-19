<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssignmentHistory extends Model
{
    protected $fillable = [
        'conversation_id', 'department_id', 'assigned_from_id', 'assigned_to_id', 'notes'
    ];

    public function conversation()
    {
        return $this->belongsTo(Conversation::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function assignedFrom()
    {
        return $this->belongsTo(User::class, 'assigned_from_id', 'id');
    }

    public function assignedTo()
    {
        return $this->belongsTo(User::class, 'assigned_to_id', 'id');
    }
}
