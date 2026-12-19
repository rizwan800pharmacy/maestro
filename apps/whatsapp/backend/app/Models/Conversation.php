<?php

namespace App\Models;

use Illuminate\Support\Carbon;

class Conversation extends TenantModel
{
    protected $fillable = [
        'tenant_id',
        'contact_id','department_id','assigned_to','status','priority',
        'unread_count','last_message_at','last_customer_message_at','session_expires_at',
    	'resolution_code', 'resolution_summary', 'resolved_at','last_agent_reply_at','assigned_at',
        'tags','is_unread', 'awaiting_dept','last_menu_sent_at', 'onhold_reason', 'onhold_at', 'onhold_details',
    	'last_timeout_reply_at', 'resolved_from_dept_id', 'logisti_ai_handoff_at', 'conversation_language', 'awaiting_language'
    ];

    protected $casts = [
        'last_message_at'          => 'datetime',
        'last_customer_message_at' => 'datetime',
        'session_expires_at'       => 'datetime',
        'tags'                     => 'array',
    	'last_agent_reply_at' => 'datetime',
    	'assigned_at' => 'datetime',
    	'awaiting_dept'     => 'integer',
    	'last_menu_sent_at' => 'datetime',
    	'onhold_at' => 'datetime',
    	'resolved_at' => 'datetime',
        'logisti_ai_handoff_at' => 'datetime',
        'awaiting_language' => 'boolean',
    ];

    public function messages()
    {
        return $this->hasMany(Message::class);
    }

    public function refreshWindowFromInbound(Carbon $ts): void
    {
    	$dubaiTs = $ts->copy()->setTimezone('Asia/Dubai');
        $this->last_customer_message_at = $dubaiTs;
        $this->session_expires_at = $ts->copy()->addHours(24);
        $this->last_message_at = $dubaiTs;// ?? $ts;
        $this->increment('unread_count');
        $this->save();
    }

	public function contact()
	{
    	// FK: conversations.contact_id → contacts.id
    	return $this->belongsTo(Contact::class);
	}

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

	public function assigned()
    {
    	return $this->belongsTo(User::class, 'assigned_to','id');
    }

    public function lastMessage()
    {
        return $this->hasOne(Message::class, 'conversation_id', 'id')
        	->whereIn('type', [
            	'text','image','video','audio','document','interactive','location','contact', 'contacts','template','assignment','transfer','initiate',
            	//'system','note','resolve'
            ])
        	->latestOfMany();
    }

    public function conversationPins()
    {
        return $this->hasMany(ConversationPin::class);
    }


}
