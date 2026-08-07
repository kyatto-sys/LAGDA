<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// MIDDLEWARE: ENSURE YOLO API TOKEN
// Guards the LAGDA-YOLO API (the camera detection system).
// The YOLO sends a "Bearer Token" or "?token=" with every request;
// if it does not match the config ('app.yolo_api_token' — from .env),
// the request is REJECTED with 401. This is how we prevent just anyone
// from uploading frames to our server.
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
