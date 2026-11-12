<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Response;

// SERVE uploaded documents (OR, CR, Driver's License, Authorization Letter,
// Guardian ID) to the admin on the verify/approval pages.
//
// Files are stored on either the 'public' disk (new uploads after this fix)
// or the 'local' disk (older uploads before this fix). This controller
// streams them from whichever disk holds them, so both old and new
// documents open when the admin clicks "View Files" or the document links
// on the request detail page.
class DocumentController extends Controller
{
    public function serve(Request $request, string $path): Response
    {
        // New uploads live on the public disk.
        if (Storage::disk('public')->exists($path)) {
            return Storage::disk('public')->response($path);
        }

        // Older uploads (before this fix) live on the local disk.
        if (Storage::disk('local')->exists($path)) {
            return Storage::disk('local')->response($path);
        }

        abort(404, "Document not found: $path");
    }
}
