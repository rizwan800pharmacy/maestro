<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;

class AdminOnly {
  public function handle(Request $r, Closure $next){
    $user = $r->user();
    if (!$user || (empty($user->is_admin) && empty($user->is_super_admin))) {
      abort(403);
    }
    return $next($r);
  }
}
