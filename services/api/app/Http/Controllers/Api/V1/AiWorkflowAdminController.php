<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AiAgent;
use App\Models\AiKnowledgeSource;
use App\Models\AiProvider;
use App\Models\AutomationWorkflow;
use App\Models\AutomationWorkflowRun;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class AiWorkflowAdminController extends Controller
{
    private function organization(Request $request): object { return $request->attributes->get('organization'); }

    public function ai(Request $request): JsonResponse
    {
        $id = $this->organization($request)->id;
        return response()->json(['data' => [
            'providers' => AiProvider::where('organization_id', $id)->latest()->get(),
            'agents' => AiAgent::where('organization_id', $id)->latest()->get(),
            'knowledge_sources' => AiKnowledgeSource::where('organization_id', $id)->latest()->get(),
        ]]);
    }

    public function insights(Request $request): JsonResponse
    {
        $org = $this->organization($request)->id;
        $warehouse = DB::table('warehouses')->where('supplier_organization_id', $org);
        $bookings = DB::table('bookings')->where(fn ($q) => $q->where('supplier_organization_id', $org)->orWhere('customer_organization_id', $org));
        $requirements = DB::table('customer_requirements')->where('customer_organization_id', $org);
        $payments = DB::table('payment_intents')->join('bookings', 'bookings.id', '=', 'payment_intents.booking_id')->where(fn ($q) => $q->where('bookings.supplier_organization_id', $org)->orWhere('bookings.customer_organization_id', $org));
        $metrics = [
            'published_warehouses' => (clone $warehouse)->where('status', 'published')->count(),
            'available_capacity_sqm' => (float) ((clone $warehouse)->where('status', 'published')->sum('available_capacity_sqm') ?? 0),
            'open_bookings' => (clone $bookings)->whereIn('status', ['requested', 'pending_approval', 'approved', 'confirmed', 'active'])->count(),
            'open_requirements' => (clone $requirements)->whereIn('status', ['new', 'open', 'matching', 'quoted'])->count(),
            'pending_payments' => (clone $payments)->whereIn('payment_intents.status', ['pending', 'requires_action', 'proof_submitted'])->count(),
        ];
        $suggestions = [];
        if ($metrics['open_requirements'] > 0) $suggestions[] = ['priority' => 'high', 'title' => 'Review open storage requirements', 'reason' => "{$metrics['open_requirements']} requirement(s) are waiting for matching or follow-up.", 'action' => 'Open requirements'];
        if ($metrics['pending_payments'] > 0) $suggestions[] = ['priority' => 'high', 'title' => 'Follow up payment evidence', 'reason' => "{$metrics['pending_payments']} payment item(s) need confirmation or review.", 'action' => 'Review payments'];
        if ($metrics['available_capacity_sqm'] > 0) $suggestions[] = ['priority' => 'medium', 'title' => 'Promote available capacity', 'reason' => number_format($metrics['available_capacity_sqm'], 0).' sqm is currently available in published listings.', 'action' => 'Create campaign post'];
        if (! $suggestions) $suggestions[] = ['priority' => 'low', 'title' => 'No urgent action detected', 'reason' => 'The current LOGISTI records do not show an overdue operational action.', 'action' => 'Review workflow runs'];
        return response()->json(['data' => ['metrics' => $metrics, 'suggestions' => $suggestions, 'guardrail' => 'Suggestions are advisory. Pricing, availability, approvals and payments remain human-controlled.']]);
    }

    public function storeProvider(Request $request): JsonResponse
    {
        $data = $request->validate(['name'=>'required|string|max:120','provider'=>'required|string|max:60','model'=>'nullable|string|max:120','status'=>'nullable|in:draft,active,disabled','is_default'=>'nullable|boolean','settings'=>'nullable|array']);
        $org = $this->organization($request)->id;
        if (($data['is_default'] ?? false) === true) AiProvider::where('organization_id',$org)->update(['is_default'=>false]);
        return response()->json(['data'=>AiProvider::create($data + ['organization_id'=>$org,'status'=>$data['status']??'draft'])],201);
    }

    public function storeAgent(Request $request): JsonResponse
    {
        $data = $request->validate(['name'=>'required|string|max:120','system_prompt'=>'nullable|string','ai_provider_id'=>'nullable|integer','model'=>'nullable|string|max:120','tool_config'=>'nullable|array','department_keys'=>'nullable|array','department_keys.*'=>'string|max:60','status'=>'nullable|in:draft,active,disabled']);
        $data['slug'] = Str::slug($data['name']);
        $org = $this->organization($request)->id;
        $agent = AiAgent::updateOrCreate(['organization_id'=>$org,'slug'=>$data['slug']], $data + ['organization_id'=>$org,'status'=>$data['status']??'draft']);
        return response()->json(['data'=>$agent], $agent->wasRecentlyCreated ? 201 : 200);
    }

    public function updateAgent(Request $request, AiAgent $agent): JsonResponse
    {
        abort_unless($agent->organization_id === $this->organization($request)->id, 404);
        $data = $request->validate(['name'=>'sometimes|string|max:120','system_prompt'=>'nullable|string','ai_provider_id'=>'nullable|integer','model'=>'nullable|string|max:120','tool_config'=>'nullable|array','status'=>'nullable|in:draft,active,disabled']);
        if (isset($data['name'])) $data['slug'] = Str::slug($data['name']);
        $agent->update($data);
        return response()->json(['data'=>$agent->fresh()]);
    }

    public function storeKnowledge(Request $request): JsonResponse
    {
        $data = $request->validate(['title'=>'required|string|max:160','source_type'=>'nullable|string|max:30','content'=>'nullable|string','status'=>'nullable|in:draft,active,archived','agent_ids'=>'nullable|array','agent_ids.*'=>'integer']);
        return response()->json(['data'=>AiKnowledgeSource::create($data + ['organization_id'=>$this->organization($request)->id,'status'=>$data['status']??'draft'])],201);
    }

    public function runs(Request $request): JsonResponse
    {
        $id = $this->organization($request)->id;
        return response()->json(['data' => AutomationWorkflowRun::where('organization_id', $id)->with('workflow:id,name')->latest()->limit(100)->get()]);
    }

    public function workflows(Request $request): JsonResponse
    {
        $id=$this->organization($request)->id;
        return response()->json(['data'=>AutomationWorkflow::where('organization_id',$id)->withCount('runs')->latest()->get()]);
    }

    public function storeWorkflow(Request $request): JsonResponse
    {
        $data=$request->validate(['name'=>'required|string|max:160','description'=>'nullable|string','trigger_type'=>'required|string|max:100','definition'=>'nullable|array','department_keys'=>'nullable|array','department_keys.*'=>'string|max:60','status'=>'nullable|in:draft,active,disabled']);
        $workflow=AutomationWorkflow::create($data+['organization_id'=>$this->organization($request)->id,'slug'=>Str::slug($data['name']),'status'=>$data['status']??'draft','definition'=>$data['definition']??['nodes'=>[],'edges'=>[]]]);
        return response()->json(['data'=>$workflow],201);
    }

    public function updateWorkflow(Request $request, AutomationWorkflow $workflow): JsonResponse
    {
        abort_unless($workflow->organization_id === $this->organization($request)->id,404);
        $data=$request->validate(['name'=>'sometimes|string|max:160','description'=>'nullable|string','trigger_type'=>'sometimes|string|max:100','definition'=>'sometimes|array','department_keys'=>'nullable|array','department_keys.*'=>'string|max:60','status'=>'sometimes|in:draft,active,disabled']);
        $workflow->update($data); return response()->json(['data'=>$workflow->fresh()]);
    }
}
