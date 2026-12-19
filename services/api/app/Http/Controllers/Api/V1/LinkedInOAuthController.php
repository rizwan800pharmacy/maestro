<?php
namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\LinkedInOAuthSetting;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\SocialAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Cookie;

class LinkedInOAuthController extends Controller
{
    private function organization(Request $request): Organization
    {
        $org = $request->attributes->get('organization');
        abort_unless($org && $org->type === 'platform' && $org->status === 'active', 403);
        return $org;
    }
    private function callbackUrl(): string
    {
        return rtrim((string) config('app.url'), '/').'/backend/api/v1/integrations/linkedin/callback';
    }
    public function settings(Request $request)
    {
        $setting = LinkedInOAuthSetting::where('organization_id', $this->organization($request)->id)->first();
        return response()->json(['data' => ['client_id' => $setting?->client_id, 'secret_configured' => (bool) $setting, 'redirect_uri' => $this->callbackUrl()]]);
    }
    public function saveSettings(Request $request)
    {
        $org = $this->organization($request);
        $data = $request->validate(['client_id'=>['required','string','max:120','regex:/^[A-Za-z0-9_-]+$/'], 'client_secret'=>['nullable','string','min:8','max:512']]);
        $setting = LinkedInOAuthSetting::where('organization_id', $org->id)->first();
        if ((! $setting || $setting->client_id !== $data['client_id']) && empty($data['client_secret'])) return response()->json(['message'=>'Enter the client secret for this application.'],422);
        $values = ['client_id'=>$data['client_id']];
        if (! empty($data['client_secret'])) $values['client_secret'] = $data['client_secret'];
        DB::transaction(function () use ($org, $values, $request) {
            LinkedInOAuthSetting::updateOrCreate(['organization_id'=>$org->id], $values);
            DB::table('audit_logs')->insert(['actor_id'=>$request->user()->id, 'organization_id'=>$org->id, 'action'=>'social.linkedin.settings.updated', 'resource_type'=>'social_connection', 'resource_id'=>$org->public_id, 'after'=>json_encode(['client_id'=>$values['client_id'],'secret_updated'=>array_key_exists('client_secret',$values)]), 'ip_address'=>$request->ip(), 'created_at'=>now()]);
        });
        return $this->settings($request);
    }
    public function start(Request $request)
    {
        $org = $this->organization($request);
        $data = $request->validate(['name'=>['required','string','max:180'], 'organization_id'=>['required','string','regex:/^[0-9]{1,25}$/']]);
        $setting = LinkedInOAuthSetting::where('organization_id',$org->id)->first();
        abort_unless($setting, 422, 'Configure the LinkedIn application credentials first.');
        $state = Str::random(64);
        Cache::put('linkedin-oauth:'.hash('sha256',$state), ['actor_id'=>$request->user()->id,'organization_id'=>$org->id,'name'=>$data['name'],'linkedin_id'=>$data['organization_id'],'client_id'=>$setting->client_id], now()->addMinutes(10));
        $query = http_build_query(['response_type'=>'code','client_id'=>$setting->client_id,'redirect_uri'=>$this->callbackUrl(),'state'=>$state,'scope'=>'r_organization_admin w_organization_social'], '', '&', PHP_QUERY_RFC3986);
        $cookie = cookie('logisti_linkedin_state', $state, 10, '/', null, true, true, false, 'Lax');
        return response()->json(['data'=>['authorization_url'=>'https://www.linkedin.com/oauth/v2/authorization?'.$query]])->withCookie($cookie)->header('Cache-Control','no-store');
    }
    public function callback(Request $request)
    {
        $state = (string) $request->query('state');
        $cookie = (string) $request->cookie('logisti_linkedin_state');
        $base = rtrim((string) config('app.url'), '/').'/admin/social/accounts';
        $finish = fn (string $status) => redirect()->away($base.'?linkedin='.$status)->withCookie(Cookie::create('logisti_linkedin_state')->withValue('')->withPath('/')->withExpires(1)->withSecure(true)->withHttpOnly(true)->withSameSite('Lax'))->header('Cache-Control','no-store')->header('Referrer-Policy','no-referrer');
        if (! preg_match('/^[A-Za-z0-9]{64}$/', $state) || ! hash_equals($state, $cookie)) return $finish('invalid_state');
        $key = 'linkedin-oauth:'.hash('sha256',$state);
        try { $context = Cache::lock('linkedin-oauth-lock:'.hash('sha256',$state), 15)->block(2, fn () => Cache::pull($key)); }
        catch (\Throwable $e) { return $finish('expired'); }
        if (! is_array($context) || $request->query('error') || ! is_string($request->query('code')) || strlen($request->query('code')) > 2048) return $finish('cancelled');
        $membership = Membership::where('user_id',$context['actor_id'])->where('organization_id',$context['organization_id'])->where('status','active')->whereHas('organization',fn ($q) => $q->where('type','platform')->where('status','active'))->first();
        if (! $membership || ! $membership->hasPermission('social.accounts.manage')) return $finish('permission_denied');
        $setting = LinkedInOAuthSetting::where('organization_id',$context['organization_id'])->where('client_id',$context['client_id'])->first();
        if (! $setting) return $finish('configuration_changed');
        try {
            $token = Http::asForm()->timeout(20)->withoutRedirecting()->post('https://www.linkedin.com/oauth/v2/accessToken', ['grant_type'=>'authorization_code','code'=>$request->query('code'),'redirect_uri'=>$this->callbackUrl(),'client_id'=>$setting->client_id,'client_secret'=>$setting->client_secret]);
            $access = $token->json('access_token'); $expires = $token->json('expires_in');
            if (! $token->successful() || ! is_string($access) || $access === '' || ! is_numeric($expires) || (int) $expires <= 0) return $finish('authorization_failed');
            $api = Http::timeout(20)->withoutRedirecting()->withToken($access)->withHeaders(['LinkedIn-Version'=>config('services.linkedin.api_version','202611'),'X-Restli-Protocol-Version'=>'2.0.0'])->acceptJson();
            $authorized = false;
            for ($offset = 0; $offset < 1000; $offset += 100) {
                $roles = $api->get('https://api.linkedin.com/rest/organizationAcls', ['q'=>'roleAssignee','state'=>'APPROVED','count'=>100,'start'=>$offset]);
                if (! $roles->successful()) return $finish('page_check_failed');
                $elements = $roles->json('elements', []);
                if (! is_array($elements)) return $finish('page_check_failed');
                foreach ($elements as $role) if (($role['organization'] ?? null) === 'urn:li:organization:'.$context['linkedin_id'] && ($role['state'] ?? '') === 'APPROVED' && in_array($role['role'] ?? '', ['ADMINISTRATOR','CONTENT_ADMINISTRATOR'], true)) $authorized = true;
                if ($authorized || count($elements) < 100) break;
            }
            if (! $authorized) return $finish('page_not_authorized');
            DB::transaction(function () use ($context, $access, $expires) {
                $account = SocialAccount::updateOrCreate(['provider'=>'linkedin','provider_account_id'=>$context['linkedin_id']], ['name'=>$context['name'],'credential_reference'=>'oauth:linkedin','oauth_access_token'=>$access,'oauth_token_expires_at'=>now()->addSeconds((int) $expires),'status'=>'active','created_by'=>$context['actor_id']]);
                DB::table('audit_logs')->insert(['actor_id'=>$context['actor_id'], 'organization_id'=>$context['organization_id'], 'action'=>'social.linkedin.connected', 'resource_type'=>'social_account', 'resource_id'=>$account->public_id, 'after'=>json_encode(['provider'=>'linkedin','organization_id'=>$context['linkedin_id']]), 'created_at'=>now()]);
            });
            return $finish('connected');
        } catch (\Throwable $e) {
            // Never log the response, token, authorization code or client secret.
            return $finish('connection_failed');
        }
    }
}
