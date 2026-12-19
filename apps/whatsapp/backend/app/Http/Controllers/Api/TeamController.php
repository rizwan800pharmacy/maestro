<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class TeamController extends Controller
{
    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 1000);
        $user = auth()->user();

        if(!$user) {
            return response()->json([
                'success' => false
            ]);
        }

        $team = User::query()
            ->withCount(['conversations' => function ($q) {
                $q->where('status', '<>', 'resolve');
            }])
            ->where('department_id', $user->department_id)
            ->paginate($perPage);


        return $team->through(function (User $u) {
            return $u->toArray();
        });
    }
}
