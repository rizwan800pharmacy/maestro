<?php
namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class BookingHumanVerification
{
    public function enabled(): bool {return (bool)config('rental.turnstile.enabled');}
    public function publicSettings(): array {return ['enabled'=>$this->enabled(),'site_key'=>$this->enabled()?(string)config('rental.turnstile.site_key'):null];}
    public function verify(Request $request): void {
        if (!$this->enabled()) return;
        $site=(string)config('rental.turnstile.site_key');$secret=(string)config('rental.turnstile.secret_key');
        $token=$request->input('human_token');
        if (!$site || !$secret || !is_string($token) || strlen($token)<1 || strlen($token)>2048) $this->fail();
        if (app()->environment('production') && (str_starts_with($site,'1x00000000000000000000') || str_starts_with($secret,'1x000000000000000000000000'))) $this->fail();
        try {$response=Http::asForm()->timeout(6)->post('https://challenges.cloudflare.com/turnstile/v0/siteverify',['secret'=>$secret,'response'=>$token]);}
        catch (\Throwable $e) {$this->fail();}
        $result=$response->json();$hostname=parse_url((string)config('rental.public_url'),PHP_URL_HOST);
        if (!$response->successful() || !($result['success']??false) || ($result['action']??null)!=='rental_booking' || !is_string($hostname) || strcasecmp((string)($result['hostname']??''),$hostname)!==0) $this->fail();
    }
    private function fail(): never {throw ValidationException::withMessages(['human_token'=>'Human verification failed. Please try again.']);}
}
