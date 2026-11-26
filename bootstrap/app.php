<?php

use App\Http\Middleware\NexoNoStore;
use App\Http\Middleware\NexoSsoSessionGuard;
use App\Http\Middleware\NexoSsoSilentLogin;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use App\Services\NexoSso\NexoAuthMode;
use App\Services\NexoSso\NexoSsoStaleLogout;
use App\Support\OperatorAlerts;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            SetLocale::class,
            SecurityHeaders::class,
            // Cache-Control: no-store, private on everything with a session and on
            // the auth screens (nexo-ui chrome v2): the back button after «Cerrar
            // sesión» must not bring the panel back from the browser cache.
            NexoNoStore::class,
            // Nexo ID controls the session (nexo-sso-client v2): back-channel
            // revocations, the periodic prompt=none re-validation and the auth
            // mode's rules for password sessions. Then the silent SSO trigger
            // for guests. Both pass-through unless NEXO_SSO_ENABLED.
            NexoSsoSessionGuard::class,
            NexoSsoSilentLogin::class,
        ]);

        // Where `auth` sends a guest: /login in local and transition; in sso a
        // deep link goes through Nexo ID and back to itself; a guest's «Cerrar
        // sesión» goes to Nexo ID's hint-less end_session (it confirms first).
        $middleware->redirectGuestsTo(fn (Request $request): string => NexoAuthMode::guestRedirectUrl($request));

        // Shared preference cookies (theme + language) are scoped to the parent
        // domain so they cross every ecosystem tool. Each tool has its own APP_KEY,
        // so they must stay UNencrypted to be readable across tools.
        $middleware->encryptCookies(except: ['nexo-lang', 'nexo-theme']);

        // The language is set before route-model binding, so a 404 from a
        // missing {link} or {page} (a mistyped or deleted shared link) speaks
        // the visitor's language, not the default. SetLocale is appended to
        // the web group, after SubstituteBindings, and binding failed first
        // (nexo-ui STANDARD «SetLocale antes de SubstituteBindings», F3 2026-11-26).
        $middleware->prependToPriorityList(
            before: SubstituteBindings::class,
            prepend: SetLocale::class,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Something broke and nobody is watching: this ecosystem has no error
        // tracker by design (a third party observing users contradicts the
        // product), so the operator hears about it by mail — deduped by
        // exception identity for 15 minutes, and a queued job only once it gives
        // up (never on an attempt that is retried). The queue half is wired in
        // ->booted() below. See templates/nexo-ops/README.md.
        $exceptions->report(fn (Throwable $e) => OperatorAlerts::report($e));

        // «Cerrar sesión» from a page whose session expired (419): no "Page
        // expired" — Nexo ID's end_session without a hint, which asks before
        // ending anything (nexo-sso-client v2.1). Any other 419 is untouched.
        $exceptions->render(fn (HttpException $e, Request $request) => NexoSsoStaleLogout::render($e, $request));

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })
    ->booted(fn (Application $app) => OperatorAlerts::listen($app['events']))
    ->create();
