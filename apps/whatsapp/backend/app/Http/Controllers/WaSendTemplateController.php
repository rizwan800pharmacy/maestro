<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Message;
use App\Services\WhatsAppService;

class WaSendTemplateController extends Controller
{
    public function __construct(private WhatsAppService $wa) {}

    public function send(Request $r)
    {
        $data = $r->validate([
            'to'         => 'required|string',
            'name'       => 'required|string',
            'language'   => 'sometimes|string|size:2',
            'components' => 'sometimes|array',
        ]);

        $contact = Contact::firstOrCreate(['wa_id'=>$data['to']], ['phone_e164'=>$data['to']]);
        $conv = Conversation::firstOrCreate(['contact_id'=>$contact->id, 'status'=>'open'], []);

        $msg = Message::create([
            'id' => (string) Str::ulid(),
            'conversation_id' => $conv->id,
            'direction' => 'out',
            'type' => 'template',
            'template_name' => $data['name'],
            'template_language' => $data['language'] ?? 'en',
            'template_components' => $data['components'] ?? [],
            'send_status' => 'queued',
        ]);

        // $this->wa->sendTemplate($data['to'], $data['name'], $data['language'] ?? 'en', $data['components'] ?? []);
        // $msg->update(['send_status'=>'sent','sent_at'=>now()]);
    	$res = $this->wa->sendTemplate($data['to'], $data['name'], $data['language'] ?? 'en', $data['components'] ?? []);
        
        $wamid = $res['messages'][0]['id'] ?? null;
        $whatsappTimestamp = $res['messages'][0]['timestamp'] ?? null;
        $timestampValue = null;
        if ($whatsappTimestamp) {
            $timestampValue = \Illuminate\Support\Carbon::createFromTimestamp((int) $whatsappTimestamp, 'Asia/Dubai');
        }

        $msg->update([
            'send_status' => 'sent',
            'sent_at'     => now(),
            'wamid'       => $wamid,
            'whatsapp_timestamp' => $timestampValue,
        ]);

        return response()->json(['ok'=>true,'message_id'=>$msg->id]);
    }
}
