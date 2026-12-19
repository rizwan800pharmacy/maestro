<?php

namespace App\Models;

class CrmActivity extends TenantModel
{
    protected $table = 'crm_activities';

    protected $fillable = [
        'tenant_id',
        'contact_id',
        'lead_id',
        'conversation_id',
        'order_id',
        'type',
        'title',
        'due_at',
        'assigned_user_id',
        'status',
        'completed_at',
        'created_by',
        'reminder_dispatched_at',
    ];

    protected $casts = [
        'due_at' => 'datetime',
        'completed_at' => 'datetime',
        'reminder_dispatched_at' => 'datetime',
    ];

    public function contact()
    {
        return $this->belongsTo(Contact::class, 'contact_id');
    }

    public function lead()
    {
        return $this->belongsTo(CrmLead::class, 'lead_id');
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function conversation()
    {
        return $this->belongsTo(Conversation::class, 'conversation_id');
    }

    public function order()
    {
        return $this->belongsTo(CrmOrder::class, 'order_id');
    }
}
