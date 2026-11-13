<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

// SERVE uploaded documents (OR, CR, Driver's License, Authorization Letter,
// Guardian ID) to the admin on the verify/approval pages.
//
// PDF files are served publicly and displayed inline in the browser with
// application/pdf content type — even if the uploaded file has a non-.pdf
// extension (e.g. .bin) — so the browser opens it as a PDF. .bin files are
// served through the admin-only route (auth.admin middleware) so unauthenticated
// requests are redirected to the login page.
//
// Files are stored on either the 'public' disk (new uploads) or the 'local'
// disk (older uploads). This controller streams them from whichever disk
// holds them.
class DocumentController extends Controller
{
    // Public variant: .pdf files open directly inline. .bin files require admin
    // authentication — unauthenticated requests are redirected to the login page;
    // authenticated admins get the file served (as a PDF) inline.
    public function serve(Request $request, string $path): Response|RedirectResponse
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if ($ext === 'bin') {
            return redirect()->route('login');
        }

        return $this->serveFile($path);
    }

    // Admin-only variant kept for explicit admin-route links.
    public function serveAdmin(Request $request, string $path): Response
    {
        return $this->serveFile($path);
    }

    private function serveFile(string $path): Response
    {
        // Decode URL-encoded path (e.g. %20 -> space)
        $path = urldecode($path);

        // Normalize: remove leading slash if present
        $path = ltrim($path, '/');

        // Try to detect MIME type from file contents using finfo.
        // Falls back to extension-based detection if finfo is unavailable.
        $detectMime = function (string $contents) use ($path): string {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $mime = finfo_buffer($finfo, $contents);
                finfo_close($finfo);
                if ($mime) {
                    return $mime;
                }
            }

            // Fallback: detect from extension
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            return match ($ext) {
                'pdf'    => 'application/pdf',
                'jpg', 'jpeg' => 'image/jpeg',
                'png'    => 'image/png',
                'gif'    => 'image/gif',
                default  => 'application/octet-stream',
            };
        };

        // Try the exact path first.
        $candidates = [$path];

        // Also try with leading slash added/removed.
        if (!str_starts_with($path, '/')) {
            $candidates[] = '/' . $path;
        } else {
            $candidates[] = ltrim($path, '/');
        }

        // Try URL-decoded variants (some paths may be double-encoded).
        $decoded = urldecode($path);
        if ($decoded !== $path) {
            $candidates[] = $decoded;
            if (!str_starts_with($decoded, '/')) {
                $candidates[] = '/' . $decoded;
            } else {
                $candidates[] = ltrim($decoded, '/');
            }
        }

        foreach ($candidates as $candidate) {
            // Public disk (new uploads).
            if (Storage::disk('public')->exists($candidate)) {
                $contents = Storage::disk('public')->get($candidate);
                return response()
                    ->make($contents, 200, [
                        'Content-Type'        => $this->detectMime($contents),
                        'Content-Disposition' => 'inline',
                        'Cache-Control'       => 'no-cache',
                    ]);
            }

            // Local disk (older uploads).
            if (Storage::disk('local')->exists($candidate)) {
                $contents = Storage::disk('local')->get($candidate);
                return response()
                    ->make($contents, 200, [
                        'Content-Type'        => $this->detectMime($contents),
                        'Content-Disposition' => 'inline',
                        'Cache-Control'       => 'no-cache',
                    ]);
            }
        }

        abort(404, "Document not found: $path");
    }

    // Detect MIME type from file contents using finfo. PDF files start with
    // the magic bytes %PDF, so even a corrupted PDF with a .bin extension
    // will be detected as application/pdf and opened inline in the browser.
    private function detectMime(string $contents): string
    {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo === false) {
            return 'application/octet-stream';
        }

        $mime = finfo_buffer($finfo, $contents);
        finfo_close($finfo);

        return $mime ?: 'application/octet-stream';
    }
}
