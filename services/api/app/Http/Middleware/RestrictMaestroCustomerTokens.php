<?php
namespace App\Http\Middleware;
use App\Models\MaestroCustomerAccount;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
class RestrictMaestroCustomerTokens {
 public function handle(Request $request,Closure $next){
  if(!$request->is('api/v1/maestro-customer-auth/*')&&($bearer=$request->bearerToken())){
   $token=PersonalAccessToken::findToken($bearer);
   if($token&&$token->tokenable_type===MaestroCustomerAccount::class)abort(403,'Customer tokens cannot access this endpoint.');
  }
  return $next($request);
 }
}
