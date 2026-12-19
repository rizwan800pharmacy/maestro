<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validtae([
            'mobile' => 'reqyured|string',
            'per_page' => 'nullable'
        ]);

        $perPage = $validated['per_page'] ?? 1000;
        $mobile = trim($validated['mobile'] ?? "");
        $q = DB::connection('mysql_crm')
            ->table('ph_order', 'o')
            ->leftJoin('ph_order_status as os', 'o.order_status_id', '=', 'os.order_status_id')
            ->where('telephone', 'LIKE', '%'.$mobile.'%')
            ->select([
                'o.order_id', 'o.telephone', 'o.firstname', 'o.lastname',
                 'o.delivery_date', 'o.delivery_time', 'o.date_added',
                 'os.name as order_status',
            ]);

        $orders = $q->paginate($perPage);

        return $orders->through(function (Order $o) {
            return [
                'id'                => $o->order_id,
                'mobile'            => $o->telephone,
                'firstname'         => $o->firstname,
                'lastname'          => $o->lastname,
                'order_status'      => $o->order_status,
                'date_added'        => $o->date_added,
                'delivery_date'     => $o->delivery_date,
                'deliver_time'      => $o->delivery_time
            ];
        });
    }
}
