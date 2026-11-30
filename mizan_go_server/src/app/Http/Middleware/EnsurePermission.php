<?php

namespace App\Http\Middleware;

use App\Access\Permission;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** perm:dashboard.manage,dashboard.reports lets in anyone with at least one of them. */
class EnsurePermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $access = $request->user()?->access();
        $needed = array_map(fn (string $p) => Permission::from($p), $permissions);

        abort_unless($access && $access->hasAny(...$needed), 403);

        return $next($request);
    }
}
