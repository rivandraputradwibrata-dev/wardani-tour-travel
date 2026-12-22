<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class Role
{
    /**
     * Cek role user.
     *
     * Contoh:
     *   ->middleware('role:admin')
     *   ->middleware('role:admin,user')
     *
     * @param string|array $roles
     */
    public function handle(Request $request, Closure $next, string|array $roles = []): Response
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->route('auth.login');
        }

        if (is_string($roles)) {
            $roles = array_filter(explode(',', $roles), fn ($r) => $r !== '');
        }

        if (!in_array($user->role, $roles, true)) {
            return abort(403, 'Akses ditolak.');
        }

        return $next($request);
    }
}
