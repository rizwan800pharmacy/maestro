<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class LogistiContactController extends Controller
{
    public function show(Request $request)
    {
        $data = $request->validate(['phone' => ['required', 'string', 'max:40']]);
        $url = rtrim((string) config('services.logisti.identity_url'), '/').'/api/v1/integrations/support/contact';
        $token = (string) config('services.logisti.integration_token');

        abort_unless($token !== '', 503, 'LOGISTI support integration is not configured.');

        try {
            $response = Http::timeout(8)
                ->acceptJson()
                ->withHeaders(['X-Support-Integration-Token' => $token])
                ->get($url, ['phone' => $data['phone']]);
        } catch (ConnectionException $exception) {
            return response()->json(['message' => 'LOGISTI is temporarily unavailable.'], 502);
        }

        return response()->json($response->json() ?: ['data' => null, 'meta' => ['matched' => false]], $response->status());
    }

    public function aiAgents(Request $request)
    {
        $url = rtrim((string) config('services.logisti.identity_url'), '/').'/api/v1/integrations/support/ai-agents';
        $token = (string) config('services.logisti.integration_token');
        abort_unless($token !== '', 503, 'LOGISTI support integration is not configured.');
        try {
            $response = Http::timeout(8)->acceptJson()->withHeaders(['X-Support-Integration-Token' => $token])->get($url);
        } catch (ConnectionException $exception) {
            return response()->json(['message' => 'LOGISTI is temporarily unavailable.'], 502);
        }
        return response()->json($response->json() ?: ['data' => []], $response->status());
    }

    public function workflows(Request $request)
    {
        $url = rtrim((string) config('services.logisti.identity_url'), '/').'/api/v1/integrations/support/workflows';
        $token = (string) config('services.logisti.integration_token');
        abort_unless($token !== '', 503, 'LOGISTI support integration is not configured.');
        try { $response = Http::timeout(8)->acceptJson()->withHeaders(['X-Support-Integration-Token' => $token])->get($url); }
        catch (ConnectionException $exception) { return response()->json(['message' => 'LOGISTI is temporarily unavailable.'], 502); }
        return response()->json($response->json() ?: ['data' => []], $response->status());
    }

    public function rentalDocument(Request $request, string $document) {
        abort_unless(preg_match('/^[0-9A-HJKMNP-TV-Z]{26}$/', $document), 404);
        $token = (string) config('services.logisti.integration_token');
        abort_unless($token !== '', 503);
        try { $response = Http::timeout(15)->withHeaders(['X-Support-Integration-Token'=>$token])->get(rtrim(config('services.logisti.identity_url'), '/').'/api/v1/rental/support/documents/'.$document); }
        catch (ConnectionException $exception) { return response()->json(['message'=>'Rental backend unavailable.'],502); }
        if (! $response->successful()) return response()->json(['message'=>'Document unavailable.'], $response->status());
        return response($response->body(), 200, ['Content-Type'=>'application/octet-stream','Content-Disposition'=>$response->header('Content-Disposition') ?: 'attachment','Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff']);
    }
    public function rentalBooking(Request $request) {
        $data=$request->validate(['conversation_id'=>'required|integer','vehicle_id'=>['required','regex:/^[0-9A-HJKMNP-TV-Z]{26}$/'],'pickup_date'=>'required|date_format:Y-m-d|after_or_equal:today','return_date'=>'required|date_format:Y-m-d|after:pickup_date','pickup_location'=>'required|string|max:200','confirmed'=>'accepted']);
        $tenant=(int)($request->user()?->tenant_id ?? 0);abort_unless($tenant,403);
        $conversation=\App\Models\Conversation::withoutGlobalScope('tenant')->with('contact')->where('tenant_id',$tenant)->findOrFail($data['conversation_id']);
        $phone=preg_replace('/[^0-9]/','',(string)($conversation->contact?->phone_e164 ?: $conversation->contact?->wa_id));
        abort_unless($phone && $conversation->contact,422,'Customer phone is missing.');
        $token=(string)config('services.logisti.integration_token');abort_unless($token!=='',503);
        try { $response=Http::timeout(15)->acceptJson()->withHeaders(['X-Support-Integration-Token'=>$token])->post(rtrim(config('services.logisti.identity_url'),'/').'/api/v1/rental/support/requests',[
          'vehicle_id'=>$data['vehicle_id'],'name'=>$conversation->contact->name ?: 'WhatsApp customer','phone'=>$phone,'pickup_date'=>$data['pickup_date'],'return_date'=>$data['return_date'],'pickup_location'=>$data['pickup_location'],'return_location'=>$data['pickup_location'],'consent'=>true,
        ]); } catch (ConnectionException $e) {return response()->json(['message'=>'The rental backend is temporarily unavailable.'],502);}
        return response()->json($response->json() ?: ['message'=>'Invalid rental backend response.'],$response->status());
    }
    public function rentalAvailability(Request $request, string $vehicle) {
        abort_unless(preg_match('/^[0-9A-HJKMNP-TV-Z]{26}$/', $vehicle),404);
        $data=$request->validate(['start'=>'required|date_format:Y-m-d','end'=>'required|date_format:Y-m-d|after:start']);
        $token=(string) config('services.logisti.integration_token');abort_unless($token!=='',503);
        try { $response=Http::timeout(10)->acceptJson()->withHeaders(['X-Support-Integration-Token'=>$token])->get(rtrim(config('services.logisti.identity_url'),'/').'/api/v1/rental/support/vehicles/'.$vehicle.'/availability',$data); }
        catch (ConnectionException $exception) { return response()->json(['message'=>'The rental backend is temporarily unavailable.'],502); }
        return response()->json($response->json() ?: ['message'=>'Invalid rental backend response.'],$response->status());
    }
    public function rentalVehicles(Request $request) { return $this->rentalProxy($request, 'vehicles'); }
    public function rentalCustomer(Request $request) { return $this->rentalProxy($request, 'customer'); }
    private function rentalProxy(Request $request, string $path) {
        $token = (string) config('services.logisti.integration_token');
        abort_unless($token !== '', 503, 'Rental backend integration is not configured.');
        try {
            $response = Http::timeout(10)->acceptJson()->withHeaders(['X-Support-Integration-Token'=>$token])
                ->get(rtrim(config('services.logisti.identity_url'), '/').'/api/v1/rental/support/'.$path, $request->only(['q','branch','category','pickup_date','return_date','rate_period','max_daily_rate','phone']));
        } catch (ConnectionException $exception) {
            return response()->json(['message'=>'The rental backend is temporarily unavailable.'],502);
        }
        return response()->json($response->json() ?: ['message'=>'Invalid rental backend response.'], $response->status());
    }
}
