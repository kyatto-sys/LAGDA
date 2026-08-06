<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// MIDDLEWARE: ENSURE YOLO API TOKEN
// Nagbabantay sa API ng LAGDA-YOLO (ang camera detection system).
// Ang YOLO ay nagpapadala ng "Bearer Token" o "?token=" sa bawat request;
// kung hindi ito tugma sa config ('app.yolo_api_token' — galing sa .env),
// ang request ay TATANGGIHAN ng 401. Ito ang paraan para hindi kahit sino
// ang makapag-upload ng frames sa ating server.
class EnsureYoloApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken() ?? $request->query('token');

        if (!$token || $token !== config('app.yolo_api_token')) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        return $next($request);
    }
}
