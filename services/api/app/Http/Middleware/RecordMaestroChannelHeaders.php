<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
class RecordMaestroChannelHeaders {
 public function handle(Request $request,Closure $next) {
  $channel=$request->header('X-Maestro-Channel');$platform=$request->header('X-Maestro-Platform');
  if($channel!==null&&!in_array($channel,['website','mobile_app'],true))throw ValidationException::withMessages(['sales_channel'=>'Invalid client channel.']);
  if($platform!==null&&!in_array($platform,['web','android','ios'],true))throw ValidationException::withMessages(['app_platform'=>'Invalid client platform.']);
  if($channel!==null&&$request->has('sales_channel')&&$request->input('sales_channel')!==$channel)throw ValidationException::withMessages(['sales_channel'=>'Channel header does not match the submitted channel.']);
  if($channel==='website'&&$platform!==null&&$platform!=='web'||$channel==='mobile_app'&&$platform==='web')throw ValidationException::withMessages(['app_platform'=>'Platform does not match the channel.']);
  if($channel!==null)$request->merge(['sales_channel'=>$channel]);if($platform!==null)$request->merge(['app_platform'=>$platform]);
  return $next($request);
 }
}
