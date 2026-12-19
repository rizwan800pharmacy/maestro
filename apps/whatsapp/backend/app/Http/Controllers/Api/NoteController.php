<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Message;
use Error;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class NoteController extends Controller
{


    public function store(Request $request)
    {
        $data = $request->validate([
            'conversation_id' => 'nullable|integer|exists:conversations,id',
            'note'            => 'required|string|max:1000',
        	'reply_to_wamid'  => 'nullable|string',
        ]);

        try {
            $conv = Conversation::lockForUpdate()->findOrFail($data['conversation_id']);
            if(!$conv) {
                throw new Error("Conversation not found.");
            }

        	$user = auth()->user() ?? null;

            // Create OUTBOUND message row (no wamid yet)
            $m = new Message([
                'id'              => (string) Str::ulid(),
                'conversation_id' => $conv->id,
                'direction'       => 'out',
                'type'            => 'note',
                'body'            => $data['note'],
                'send_status'     => 'sent',          // queued -> sent -> delivered -> read
            	'metadata'        => array_filter([
                    'sender_id' => $user ? $user->id : null,
                    'sender_name' => $user ? $user->name : NULL
                // 	'reply_to_wamid' => $data['reply_to_wamid'] ?? null,   // <— NEW (used by job)
            	]),
            ]);
            $m->save();

            return response()->json([
                'success' => true,
                'data' => $m->toArray()
            ]);
        } catch(\Throwable $th) {
            return response()->json([
                'success' => false,
                'error' => $th->getMessage()
            ], 500);
        }
    }
}
