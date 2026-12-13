<?php
namespace App\Http\Middleware;
use Illuminate\Support\Facades\Auth;
class ActiveUser {public function handle($r,\Closure $next){if(!$r->user()->active){Auth::logout();$r->session()->invalidate();$r->session()->regenerateToken();return redirect('/login');}return $next($r);}}
