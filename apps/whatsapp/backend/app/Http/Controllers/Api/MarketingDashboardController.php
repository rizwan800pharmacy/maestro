<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Contact;
use App\Models\User;
use App\Models\WaTemplate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MarketingDashboardController extends Controller
{
//     public function search(Request $request)
//     {
//         $query = $request->get('q');

//         $contacts = Contact::whereNotNull('phone_e164')
//         	->when(!empty($query), function ($q) use ($query) {
//             	$q->where('name', 'LIKE', '%' . $query . '%')
//             		->orWhere('phone_e164', 'LIKE', '%' . $query . '%');
//         	})
//             ->with('conversations.messages')
//             ->get();
    
//         $results = $contacts->map(function ($contact) {
//             $lastMessage = $contact->conversations->flatMap->messages->sortByDesc('created_at')->first();
//             $crm = null;
//             if ($contact->phone_e164) {
//                 $crmCustomers = DB::connection('mysql_crm')->select("
//                     SELECT customer_id, firstname, lastname, telephone, date_added as registered_date, email
//                     FROM ph_customer
//                     WHERE telephone = ?
//                 ", [$contact->phone_e164]);
//                 if (!empty($crmCustomers)) {
//                     $crm = $crmCustomers[0];
//                     $customerId = $crm->customer_id;
//                     $addresses = DB::connection('mysql_crm')->select("
//                         SELECT address_id, title, lat, lng, address
//                         FROM ph_address
//                         WHERE customer_id = ?
//                     ", [$customerId]);
//                     $orders = DB::connection('mysql_crm')->select("
//                         SELECT order_id, date_added, delivery_date, total, ph_order.order_status_id, ph_order_status.name as order_status_name
//                         FROM ph_order
//                         LEFT JOIN ph_order_status ON ph_order.order_status_id = ph_order_status.order_status_id AND ph_order_status.language_id = 1
//                         WHERE ph_order.order_status_id = 5 AND customer_id = ?
//                     ", [$customerId]);
//                     $crm->addresses = $addresses;
//                     $crm->orders = $orders;
//                     $crm->order_count = count($orders);
//                     $crm->order_total = array_sum(array_column($orders, 'total'));
//                     $completed = array_filter($orders, fn($o) => $o->order_status_id == 5);
//                     $crm->order_completed_count = count($completed);
//                     $crm->order_completed_total = array_sum(array_column($completed, 'total'));
//                 }
//             }
//             return [
//                 'id' => $contact->id,
//                 'name' => $contact->name,
//                 'mobile' => $contact->phone_e164,
//                 'profile_pic' => $contact->profile_pic,
//                 'last_seen' => $contact->last_seen,
//                 'conversations_count' => $contact->conversations->count(),
//                 'last_message' => $lastMessage ? [
//                     'id' => $lastMessage->id,
//                     'content' => $lastMessage->content,
//                     'direction' => $lastMessage->direction,
//                     'created_at' => $lastMessage->created_at,
//                 ] : null,
//                 'crm_data' => $crm,
//             ];
//         });

//         return response()->json($results);
//     }


public function search(Request $request)
{
    $query = $request->get('q');
    $perPage = $request->get('per_page', 15); // default 15 per page

    // Base query
    $contactsQuery = Contact::whereNotNull('phone_e164')
        ->when(!empty($query), function ($q) use ($query) {
            $q->where('name', 'LIKE', '%' . $query . '%')
              ->orWhere('phone_e164', 'LIKE', '%' . $query . '%');
        })
        ->with('conversations.messages');

    // Paginate query
    $paginatedContacts = $contactsQuery->paginate($perPage);

    // Map CRM and last message data
    $paginatedContacts->getCollection()->transform(function ($contact) {
        $lastMessage = $contact->conversations->flatMap->messages
            ->sortByDesc('created_at')
            ->first();

        $crm = null;
        if ($contact->phone_e164) {
            $crmCustomers = DB::connection('mysql_crm')->select("
                SELECT customer_id, firstname, lastname, telephone, date_added as registered_date, email
                FROM ph_customer
                WHERE telephone = ?
            ", [$contact->phone_e164]);

            if (!empty($crmCustomers)) {
                $crm = $crmCustomers[0];
                $customerId = $crm->customer_id;

                $addresses = DB::connection('mysql_crm')->select("
                    SELECT address_id, title, lat, lng, address
                    FROM ph_address
                    WHERE customer_id = ?
                ", [$customerId]);

                $orders = DB::connection('mysql_crm')->select("
                    SELECT order_id, date_added, delivery_date, total, ph_order.order_status_id, ph_order_status.name as order_status_name
                    FROM ph_order
                    LEFT JOIN ph_order_status 
                        ON ph_order.order_status_id = ph_order_status.order_status_id 
                        AND ph_order_status.language_id = 1
                    WHERE ph_order.order_status_id = 5 AND customer_id = ?
                ", [$customerId]);

                $crm->addresses = $addresses;
                $crm->orders = $orders;
                $crm->order_count = count($orders);
                $crm->order_total = array_sum(array_column($orders, 'total'));
                $completed = array_filter($orders, fn($o) => $o->order_status_id == 5);
                $crm->order_completed_count = count($completed);
                $crm->order_completed_total = array_sum(array_column($completed, 'total'));
            }
        }

        return [
            'id' => $contact->id,
            'name' => $contact->name,
            'mobile' => $contact->phone_e164,
            'profile_pic' => $contact->profile_pic,
            'last_seen' => $contact->last_seen,
            'conversations_count' => $contact->conversations->count(),
            'last_message' => $lastMessage ? [
                'id' => $lastMessage->id,
                'content' => $lastMessage->content,
                'direction' => $lastMessage->direction,
                'created_at' => $lastMessage->created_at,
            ] : null,
            'crm_data' => $crm,
        ];
    });

    return response()->json($paginatedContacts);
}


    public function templateUsage(Request $request)
    {
    
$usages = DB::table('messages')
    ->selectRaw("
        JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.template_id')) AS template_id,
        COUNT(id) AS usage_count,
        MAX(sent_at) AS latest_sent_at
    ")
    ->where('type', 'template')
    ->whereRaw("JSON_EXTRACT(metadata, '$.template_id') IS NOT NULL")
    ->groupByRaw("JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.template_id'))")
    ->get();

return response()->json($usages);

    }

    public function index(Request $request)
    {
        $status  = $request->query('status', 'all'); // open|resolved|all
        $perPage = (int) $request->query('per_page', 100);

        $q = Conversation::query()
            ->with([
                'contact:id,name,lastname,phone_e164,wa_id', 'department:id,name', 'assigned:id,name', 'lastMessage',
                'conversationPins' => function ($q) {
                    $q->where(function($qs) {
                        $qs->where('expires_at', '>', now())->orWhereNull('expires_at');
                    });
                },'conversationPins.user:id,name'
            ])
            ->withCount([
                'messages as unread' => fn($q) => $q->where('direction','in')->whereNull('read_at')
            ])
            ->orderByDesc('last_message_at');

        if ($status !== 'all') $q->where('status', $status);

        $conversations = $q->paginate($perPage)->through(function (Conversation $c) {
            $conversationPin = null;
            if($c->conversationPins) {
                $conversationPin = $c->conversationPins[0] ?? null;
            }

            $lastMessage = $c?->lastMessage;

            return [
                'id'               => $c->id,
                'department_id'	   => $c->department_id,
                'department_name'	   => $c->department?->name ?? "N/A",
                'assigned_to'	   => $c->assigned_to,
                'assigned_to_name' => $c->assigned?->name ?? "N/A",
                'status'           => $c->status,
                'last_message_at'  => optional($c->last_message_at)->toIso8601String(),
                'last_cust_message_at'  => optional($c->last_customer_message_at)->toIso8601String(),
                'session_expires_at' => optional($c->session_expires_at)->toIso8601String(),
                'tags'				=> $c->tags,
                'unread'           => (int) $c->unread,
                'contact'          => [
                    'id'         => $c->contact_id,
                    'name'       => $c->contact?->name,
                    'lastname'       => $c->contact?->lastname,
                    'phone_e164' => $c->contact?->phone_e164,
                    'wa_id'      => $c->contact?->wa_id,
                ],
                'resolution_code' 				=> $c->resolution_code,
                'resolution_summary' 				=> $c->resolution_summary,
                'resolved_at' 				=> $c->resolved_at,
                'last_message' => $lastMessage,
                'pin' => $conversationPin,
                'is_pinned' => ($conversationPin?->id > 0),
                'is_unread' => $c->is_unread,
                'onhold_reason' => $c->onhold_reason,
                'onhold_details' => $c->onhold_details,
                'onhold_at' => $c->onhold_at
            ];
        });

//         // Agents
//         $agents = User::with('department:id,name')->get(['id', 'name', 'department_id']);

//         // Templates
//         $templates = WaTemplate::all(['id', 'name', 'status', 'category', 'language']);

//         // Departments
//         $departments = \App\Models\Department::all(['id', 'name']);

        return $conversations;
    }


	public function messageTotals(Request $request)
    {
        $total_sent = Message::where('direction', 'out')->whereNotNull('sent_at')
        ->whereIn('type', [
        	'text', 'image',' video', 'audio', 'document', 'contacts', 'location', 'template'
        ])->count();
    
        $total_delivered = Message::where('direction', 'out')
        ->whereIn('type', [
        	'text', 'image',' video', 'audio', 'document', 'contacts', 'location', 'template'
        ])
        ->whereNotNull('delivered_at')->count();
    
        $total_read = Message::where('direction', 'out')->whereNotNull('read_at')
        ->whereIn('type', [
        	'text', 'image',' video', 'audio', 'document', 'contacts', 'location', 'template'
        ])
        ->count();
    
    
        $today_total_sent = Message::where('direction', 'out')->whereNotNull('sent_at')->whereDate('sent_at', today())
        ->whereIn('type', [
        	'text', 'image',' video', 'audio', 'document', 'contacts', 'location', 'template'
        ])->count();
    
        $today_total_delivered = Message::where('direction', 'out')->whereDate('delivered_at', today())
        ->whereIn('type', [
        	'text', 'image',' video', 'audio', 'document', 'contacts', 'location', 'template'
        ])
        ->whereNotNull('delivered_at')->count();
    
        $today_total_read = Message::where('direction', 'out')->whereNotNull('read_at')->whereDate('read_at', today())
        ->whereIn('type', [
        	'text', 'image',' video', 'audio', 'document', 'contacts', 'location', 'template'
        ])
        ->count();

        return response()->json([
            'total_sent' => $total_sent,
            'total_delivered' => $total_delivered,
            'total_read' => $total_read,
            'today_total_sent' => $today_total_sent,
            'today_total_delivered' => $today_total_delivered,
            'today_total_read' => $today_total_read,
        ]);
    }
}