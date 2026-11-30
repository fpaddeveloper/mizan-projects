<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** The admin is for super admins and admins, and for anyone a group gives a permission to. */
class EnsureAdmin
{
    public function handle(Request $request, Closure $next, ?string $role = null): Response
    {
        $user = $request->user();

        $allowed = $role === 'super_admin'
            ? $user?->role === Role::SuperAdmin
            : ($user?->role?->canAccessAdmin() || $user?->access()->canUsePanel());

        abort_unless($user && $user->is_active && ! $user->isLocked() && $allowed, 403);

        return $next($request);
    }
}
