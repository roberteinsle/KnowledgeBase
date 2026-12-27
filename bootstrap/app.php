<?php

use App\Core\Http\Middleware\BlockDefaultLivewireEndpoints;
use App\Core\Http\Middleware\SecurityHeaders;
use App\Core\Http\Middleware\SetLocale;
use App\Modules\Auth\Http\Middleware\EnsureAccountReady;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // The web server in the image already resolves the visitor IP into REMOTE_ADDR
        // (TRUSTED_PROXY, default: CF-Connecting-IP from Cloudflare). X-Forwarded-For is
        // deliberately not trusted: it would yield the proxy's address or a forged one,
        // and rate limits would count the wrong visitor. See handbuch/Operations.md.
        $middleware->trustProxies(
            at: '*',
            headers: Request::HEADER_X_FORWARDED_HOST | Request::HEADER_X_FORWARDED_PORT | Request::HEADER_X_FORWARDED_PROTO,
        );
        $middleware->prepend(BlockDefaultLivewireEndpoints::class);
        $middleware->append(SecurityHeaders::class);
        $middleware->web(append: [SetLocale::class, 'throttle:web']);
        $middleware->alias(['account' => EnsureAccountReady::class]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo('/');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
