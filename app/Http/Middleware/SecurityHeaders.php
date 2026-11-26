<?php

namespace App\Http\Middleware;

use App\Services\NexoSso\NexoSsoService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        // Skipped while the Vite dev server is running (assets come from
        // another origin in local development).
        // KEEP IN SYNC with public/.htaccess, which re-asserts this same
        // policy at the web-server level because some shared hosts replace
        // PHP-sent CSP headers with their own (SecurityTest compares the two
        // with the production config: SSO on, the default hub, HTTPS).
        if (! file_exists(public_path('hot'))) {
            $response->headers->set('Content-Security-Policy', $this->contentSecurityPolicy($request));
        }

        return $response;
    }

    private function contentSecurityPolicy(Request $request): string
    {
        // The opt-in cookieless pageview beacon posts to the Nexo Tools hub;
        // connect-src takes the origin of the configured endpoint
        // (NEXO_BEACON_ENDPOINT), never a fixed host, so a local or self-hosted
        // hub is not blocked (nexo-ui v2.1). It only fires when the beacon metas
        // render. Without an absolute endpoint it stays 'self'.
        $connect = "'self'";
        if (($hub = $this->beaconOrigin()) !== null) {
            $connect .= ' '.$hub;
        }

        // Forms hand the browser to Nexo ID when SSO is on: «Cerrar sesión» is a
        // POST that redirects to its end_session (and «Unir mi cuenta» to its
        // authorize), and browsers apply form-action to every redirect after a
        // submit — with 'self' alone the sign-out stopped here and Nexo ID stayed
        // open (H-nexolinks-01). Only the issuer's origin, never a wildcard.
        $formAction = "'self'";
        if (config('nexo-sso.enabled') && ($issuer = NexoSsoService::issuerOrigin()) !== null) {
            $formAction .= ' '.$issuer;
        }

        $directives = [
            "default-src 'self'",
            // Alpine evaluates directive expressions at runtime, which needs
            // 'unsafe-eval' — but no 'unsafe-inline': the two inline <script>s are
            // allow-listed by their exact sha256 hash. First = the FOUC-free
            // theme-init (partials/theme-init); second = the countdown on public
            // pages (pages/show). Recompute a hash if you edit either snippet and
            // mirror the whole policy in public/.htaccess (a test keeps them in sync).
            "script-src 'self' 'unsafe-eval' 'sha256-QY4re+NFw+ChK0c8H/EaTpktoUisSWU0fL7V6J43umM=' 'sha256-2qwONLNmvHJqxi/leywqDx1vrIZL78PIpOKJlXHdkRM='",
            "style-src 'self' 'unsafe-inline'",
            "img-src 'self' data: blob:",
            "font-src 'self'",
            "connect-src {$connect}",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action {$formAction}",
            "frame-ancestors 'none'",
        ];

        // Only over HTTPS (nexo-ui v2.1, CONTRATO-F3 §0.1 item 8): on a plain
        // http origin (a local instance) WebKit upgrades every same-origin
        // subresource and form to https://, which nothing answers there, so
        // the page loads without CSS or JS and its forms go nowhere. Production
        // is HTTPS-only and its .htaccess keeps sending the directive.
        if ($request->isSecure()) {
            $directives[] = 'upgrade-insecure-requests';
        }

        return implode('; ', $directives);
    }

    /** scheme://host[:port] of the configured beacon endpoint, or null if it is not an http(s) URL. */
    private function beaconOrigin(): ?string
    {
        $parts = parse_url((string) config('nexo.beacon.endpoint', ''));
        if (! is_array($parts) || ! isset($parts['scheme'], $parts['host'])
            || ! in_array(strtolower($parts['scheme']), ['http', 'https'], true)) {
            return null;
        }

        return strtolower($parts['scheme'].'://'.$parts['host']).(isset($parts['port']) ? ':'.$parts['port'] : '');
    }
}
