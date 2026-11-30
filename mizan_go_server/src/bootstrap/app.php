<?php

use App\Chat\ChatException;
use App\Dashboard\DashboardException;
use App\Http\Middleware\EnforceAppGate;
use App\Http\Middleware\EnforceSignup;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsurePermission;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    // Izin channel chat memakai token Keycloak yang sama dengan API: POST /api/broadcasting/auth
    ->withBroadcasting(
        __DIR__.'/../routes/channels.php',
        ['prefix' => 'api', 'middleware' => ['api', 'auth:api']],
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['admin' => EnsureAdmin::class, 'perm' => EnsurePermission::class, 'app.gate' => EnforceAppGate::class, 'signup' => EnforceSignup::class]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
        // Di belakang nginx (dev) atau nginx tim IT (prod)
        $middleware->trustProxies(at: env('TRUSTED_PROXIES', '*'));
        // Whether the admin sidebar is folded to icons; written by the page itself, holds nothing secret
        $middleware->encryptCookies(except: ['sidebar']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Same shape as Spring's ProblemDetail in mizan-server: status, detail, code
        $exceptions->render(fn (DashboardException $e, Request $request) => response()->json([
            'type' => 'about:blank',
            'title' => Response::$statusTexts[$e->status] ?? 'Error',
            'status' => $e->status,
            'detail' => $e->getMessage(),
            'code' => $e->errorCode,
        ], $e->status, ['Content-Type' => 'application/problem+json']));

        $exceptions->render(fn (ChatException $e, Request $request) => response()->json([
            'type' => 'about:blank',
            'title' => Response::$statusTexts[$e->status] ?? 'Error',
            'status' => $e->status,
            'detail' => $e->getMessage(),
            'code' => $e->errorCode,
        ], $e->status, ['Content-Type' => 'application/problem+json']));

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
