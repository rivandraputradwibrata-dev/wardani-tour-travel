<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class AdminAuth
{
    public function handle(Request $request, Closure $next)
    {
        if (auth()->check() && auth()->user()->isStaff()) {
            return $next($request);
        }

        return redirect()->guest(route('admin.login'));
    }
}
