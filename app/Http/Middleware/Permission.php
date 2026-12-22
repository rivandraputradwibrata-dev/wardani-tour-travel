<?php

namespace App\Http\Middleware;

use App\Support\Permissions;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class Permission
{
    /**
     * Cek permission user.
     *
     * Contoh:
     *   ->middleware('permission:manage_users')
     *   ->middleware('permission:manage_users,view_activity_logs')
     *
     * @param string|array $permissions
     */
    public function handle(Request $request, Closure $next, string|array $permissions = []): Response
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->route('auth.login');
        }

        if (is_string($permissions)) {
            $permissions = array_filter(explode(',', $permissions), fn ($p) => $p !== '');
        }

        foreach ($permissions as $permission) {
            if (!Permissions::has($user, $permission)) {
                return abort(403, 'Akses ditolak.');
            }
        }

        return $next($request);
    }
}
