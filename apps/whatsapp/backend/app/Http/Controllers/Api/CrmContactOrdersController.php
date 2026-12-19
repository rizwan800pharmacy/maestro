<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\CrmOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CrmContactOrdersController extends Controller
{
    public function index(Request $request, string $contactId)
    {
        $this->authorize('viewAny', Contact::class);

        $contact = Contact::query()->findOrFail($contactId);
        $perPage = max(1, min((int) $request->query('per_page', 20), 200));

        // Prefer first-party CRM orders table (tenant-scoped by model global scope)
        $crmOrders = CrmOrder::query()
            ->where('contact_id', $contact->id)
            ->orderByDesc('placed_at')
            ->paginate($perPage);

        if ($crmOrders->total() > 0) {
            return response()->json([
                'data' => collect($crmOrders->items())->map(function (CrmOrder $order) {
                    return [
                        'id' => $order->id,
                        'mobile' => $order->contact?->phone_e164,
                        'firstname' => $order->contact?->name,
                        'lastname' => $order->contact?->lastname,
                        'order_status' => $order->status,
                        'date_added' => $order->placed_at,
                        'delivery_date' => null,
                        'delivery_time' => null,
                        'source_system' => $order->source_system,
                        'external_order_id' => $order->external_order_id,
                        'total_amount' => $order->total_amount,
                        'currency' => $order->currency,
                    ];
                })->values(),
                'meta' => [
                    'page' => $crmOrders->currentPage(),
                    'per_page' => $crmOrders->perPage(),
                    'total' => $crmOrders->total(),
                    'source' => 'crm_orders',
                    'source_available' => true,
                ],
            ]);
        }

        $page = max(1, (int) $request->query('page', 1));
        $offset = ($page - 1) * $perPage;

        $mobile = $this->resolveMobileForLookup($contact);
        if ($mobile === '') {
            return response()->json([
                'data' => [],
                'meta' => [
                    'page' => $page,
                    'per_page' => $perPage,
                    'total' => 0,
                    'source' => 'external_mysql_crm',
                    'source_available' => false,
                ],
            ]);
        }

        if (!config('database.connections.mysql_crm')) {
            return response()->json([
                'data' => [],
                'meta' => [
                    'page' => $page,
                    'per_page' => $perPage,
                    'total' => 0,
                    'source' => 'external_mysql_crm',
                    'source_available' => false,
                ],
            ]);
        }

        try {
            $query = DB::connection('mysql_crm')
                ->table('ph_order as o')
                ->leftJoin('ph_order_status as os', 'o.order_status_id', '=', 'os.order_status_id')
                ->where('telephone', 'LIKE', '%' . $mobile . '%');

            $total = (clone $query)->count();

            $rows = $query
                ->select([
                    'o.order_id',
                    'o.telephone',
                    'o.firstname',
                    'o.lastname',
                    'o.delivery_date',
                    'o.delivery_time',
                    'o.date_added',
                    'os.name as order_status',
                ])
                ->orderByDesc('o.order_id')
                ->offset($offset)
                ->limit($perPage)
                ->get();

            $data = $rows->map(function ($row) {
                return [
                    'id' => $row->order_id,
                    'mobile' => $row->telephone,
                    'firstname' => $row->firstname,
                    'lastname' => $row->lastname,
                    'order_status' => $row->order_status,
                    'date_added' => $row->date_added,
                    'delivery_date' => $row->delivery_date,
                    'delivery_time' => $row->delivery_time,
                ];
            })->values();

            return response()->json([
                'data' => $data,
                'meta' => [
                    'page' => $page,
                    'per_page' => $perPage,
                    'total' => $total,
                    'source' => 'external_mysql_crm',
                    'source_available' => true,
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'data' => [],
                'meta' => [
                    'page' => $page,
                    'per_page' => $perPage,
                    'total' => 0,
                    'source' => 'external_mysql_crm',
                    'source_available' => false,
                ],
            ]);
        }
    }

    private function resolveMobileForLookup(Contact $contact): string
    {
        $candidates = [
            (string) $contact->phone_e164,
            (string) $contact->wa_id,
        ];

        foreach ($candidates as $candidate) {
            $normalized = preg_replace('/[^\d]/', '', $candidate) ?: '';
            if ($normalized !== '') {
                return $normalized;
            }
        }

        return '';
    }
}
