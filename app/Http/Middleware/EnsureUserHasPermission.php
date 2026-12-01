<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasPermission
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(403, 'You do not have permission to perform this action.');
        }

        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        $requiredPermissions = array_filter(array_map('trim', explode('|', $permission)));
        $hasAny = false;
        foreach ($requiredPermissions as $perm) {
            if ($user->hasPermission($perm)) {
                $hasAny = true;
                break;
            }
        }

        if (! $hasAny) {
            abort(403, 'You do not have permission to perform this action.');
        }

        return $next($request);
    }
}
