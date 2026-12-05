<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, ?string $permission = null): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isAdmin() || $user->is_suspended) {
            abort(403, 'Unauthorized access. Admin credentials required.');
        }

        if ($user->admin_role_id !== null) {
            $role = $user->adminRole;
            if (! $role || ! $role->is_active) {
                abort(403, 'Your assigned admin role is inactive or missing.');
            }
        }

        if ($permission !== null && ! $user->hasPermission($permission)) {
            abort(403, 'You do not have permission to access this admin section.');
        }

        return $next($request);
    }
}
