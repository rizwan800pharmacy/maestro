<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerController extends Controller
{
    public function findByMobile(string $mobile)
    {
        try {
            $results = DB::connection('mysql_crm')->select("
                SELECT
                    c.customer_id,
                    c.firstname,
                    c.lastname,
                    c.telephone,
                    c.date_added as registered_date,
                    c.email
                FROM ph_customer c
                WHERE c.telephone LIKE CONCAT('%', ?, '%')
                LIMIT 0, 25
            ", [$mobile]);

            if($results) {
                $addresses = DB::connection('mysql_crm')->select("
                    SELECT
                        customer_id,
                        address_id,
                        title,
                        lat,
                        lng,
                        address
                    FROM ph_address
                    WHERE customer_id IN (" . implode(',', array_map(function($r) { return (int)$r->customer_id; }, $results)) . ")
                ");
                $orders = DB::connection('mysql_crm')->select("
                    SELECT
                        customer_id,
                        order_id,
                        date_added,
                        delivery_date,
                        total,
                        ph_order.order_status_id,
                        ph_order_status.name as order_status_name
                    FROM ph_order
                    LEFT JOIN ph_order_status ON ph_order.order_status_id = ph_order_status.order_status_id AND ph_order_status.language_id = 1
                    WHERE customer_id IN (" . implode(',', array_map(function($r) { return (int)$r->customer_id; }, $results)) . ")
                ");
                $addrMap = [];
                foreach($addresses as $addr) {
                    $addrMap[$addr->customer_id][] = $addr;
                }
                $orderMap = [];
                foreach($orders as $order) {
                    $orderMap[$order->customer_id][] = $order;
                }
                foreach($results as &$res) {
                    $res->addresses = $addrMap[$res->customer_id] ?? [];
                    $res->orders = $orderMap[$res->customer_id] ?? [];
                    $orderCount = 0;
                    $orderTotal = 0;
                    $orderCompletedTotal = 0;
                    $orderCompletedCount = 0;
                    foreach($res->orders as $order) {
                        $orderCount++;
                        $orderTotal += $order->total;
                        if($order->order_status_id == 5) { // Completed status
                            $orderCompletedTotal += $order->total;
                            $orderCompletedCount++;
                        }
                    }
                    $res->order_count = $orderCount;
                    $res->order_total = $orderTotal;
                    $res->order_completed_total = $orderCompletedTotal;
                    $res->order_completed_count = $orderCompletedCount;
                }
            }

            return response()->json($results);
        } catch(\Throwable $th) {
        	return response()->json([
                'error' => $th->getMessage()
            ], 500);
        }
    }
}
