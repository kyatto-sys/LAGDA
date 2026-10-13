<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Injects a small "full page auto-refresh" script into HTML responses, so that
 * pages the partial auto_refresh.js does not cover still stay current without a
 * manual refresh. Only non-excluded, GET, HTML responses are touched.
 */
class InjectFullRefresh
{
    /** Path substrings that must never auto-reload (forms, scan, login, etc.). */
    protected array $deny = [
        'login',
        'register',
        'password',
        'setup',
        'scan-qr',
        'vehicleregistration',
        'vehiclerenewal',
        'renewal',
        'additional-vehicle',
        'frames',
        'print',
        'export',
        'download',
        'profile',
        'temp_qrcode',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (!$request->isMethod('GET')) {
            return $response;
        }

        $path = strtolower($request->path());
        foreach ($this->deny as $needle) {
            if (str_contains($path, $needle)) {
                return $response;
            }
        }

        $contentType = (string) $response->headers->get('Content-Type');
        if (!str_contains(strtolower($contentType), 'text/html')) {
            return $response;
        }

        $content = (string) $response->getContent();
        if ($content === '' || str_contains($content, 'window.__LAGDA_FULL_REFRESH_LOADED')) {
            return $response;
        }

        // Pages that already carry `data-refresh` regions get the partial
        // (state-preserving) auto-refresh instead, so do not also inject the
        // full-page reload there.
        if (str_contains($content, 'data-refresh')) {
            return $response;
        }

        $pos = strrpos($content, '</body>');
        if ($pos === false) {
            return $response;
        }

        $script = <<<'HTML'
<script>
window.__LAGDA_FULL_REFRESH_LOADED = true;
window.LAGDA_FULL_REFRESH = true;
(function () {
    var INTERVAL = (window.LAGDA_REFRESH_MS || 30000);
    function hold() {
        if (document.hidden) return true;
        if (document.querySelector('.modal-overlay.active, .modal.active')) return true;
        var ae = document.activeElement;
        if (ae && (ae.tagName === 'INPUT' || ae.tagName === 'TEXTAREA' || ae.tagName === 'SELECT')) return true;
        if (document.querySelectorAll('input[type="checkbox"]:checked').length > 0) return true;
        return false;
    }
    setInterval(function () {
        if (!hold()) {
            window.location.reload();
        }
    }, INTERVAL);
})();
</script>
HTML;

        $content = substr($content, 0, $pos) . $script . substr($content, $pos);
        $response->setContent($content);

        return $response;
    }
}