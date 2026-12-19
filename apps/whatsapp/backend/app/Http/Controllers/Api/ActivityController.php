<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CrmActivity;
use App\Services\CRM\ActivityService;
use Illuminate\Http\Request;

class ActivityController extends Controller
{
    public function __construct(
        private readonly ActivityService $activityService
    ) {
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', CrmActivity::class);

        $perPage = (int) $request->query('per_page', 50);
        $mine = (bool) $request->boolean('mine', false);

        return $this->activityService->paginate(
            userId: (int) $request->user()->id,
            mineOnly: $mine,
            perPage: $perPage
        );
    }

    public function store(Request $request)
    {
        $this->authorize('create', CrmActivity::class);

        $validated = $request->validate([
            'contact_id' => 'nullable|integer|exists:contacts,id|required_without:lead_id',
            'lead_id' => 'nullable|integer|exists:crm_leads,id|required_without:contact_id',
            'conversation_id' => 'nullable|integer|exists:conversations,id',
            'order_id' => 'nullable|integer|exists:crm_orders,id',
            'type' => 'required|string|max:64',
            'title' => 'required|string|max:191',
            'due_at' => 'required|date',
            'assigned_user_id' => 'nullable|integer|exists:users,id',
            'status' => 'nullable|string|in:open,completed,cancelled',
        ]);

        $activity = $this->activityService->create($validated, (int) $request->user()->id);

        return response()->json([
            'success' => true,
            'data' => $activity,
        ], 201);
    }

    public function complete(string $id)
    {
        $activity = CrmActivity::query()->findOrFail($id);
        $this->authorize('complete', $activity);

        $completed = $this->activityService->complete($activity, (int) auth()->id());

        return response()->json([
            'success' => true,
            'data' => $completed,
        ]);
    }
}
