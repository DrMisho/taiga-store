<?php

namespace App\Http\Middleware;

use App\Support\MediaStorage;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Defence-in-depth response headers for every response.
 *
 * The Content-Security-Policy allows only same-origin assets plus a per
 * request nonce, so an injected <script> or inline handler cannot run even
 * if an escaping mistake ever reached a template.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $isApi = $request->is('api/*');

        // Generated before the view renders so @vite and @fonts tags carry it.
        $nonce = $isApi ? null : Vite::useCspNonce();

        $response = $next($request);

        $response->headers->add([
            'Content-Security-Policy' => $isApi ? "default-src 'none'; frame-ancestors 'none'" : $this->portalPolicy($nonce),
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=()',
            'Cross-Origin-Opener-Policy' => 'same-origin',
        ]);

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        // Authenticated pages hold personal data: never store them in shared caches.
        if (! $isApi && $request->user() !== null) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }

    private function portalPolicy(string $nonce): string
    {
        $scripts = "'self' 'nonce-{$nonce}'";
        $styles = "'self' 'nonce-{$nonce}'";
        $connect = "'self'";
        $assets = "'self'";
        $images = "'self' data: blob:".$this->mediaOrigin();

        // Local development only: the Vite dev server serves assets from its
        // own origin and injects styles at runtime.
        if (Vite::isRunningHot()) {
            $devServer = rtrim(trim((string) file_get_contents(Vite::hotFile())), '/');
            $webSocket = preg_replace('/^http/', 'ws', $devServer);

            $scripts .= " {$devServer}";
            $styles = "'self' 'unsafe-inline' {$devServer}";
            $connect .= " {$devServer} {$webSocket}";
            $assets .= " {$devServer}";
            $images .= " {$devServer}";
        }

        return implode('; ', [
            "default-src 'self'",
            "script-src {$scripts}",
            "style-src {$styles}",
            "img-src {$images}",
            "font-src {$assets}",
            "connect-src {$connect}",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]);
    }

    /**
     * Uploaded images are served from the public disk's URL. When that is a
     * different origin than the page (a CDN, a bucket, or simply APP_URL
     * differing from the address in the browser), allow exactly that origin.
     */
    private function mediaOrigin(): string
    {
        $parts = parse_url((string) config('filesystems.disks.'.MediaStorage::DISK.'.url'));

        if (! isset($parts['scheme'], $parts['host'])) {
            return '';
        }

        return " {$parts['scheme']}://{$parts['host']}".(isset($parts['port']) ? ":{$parts['port']}" : '');
    }
}
