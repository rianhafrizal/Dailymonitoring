<?php
// app/Http/Middleware/EnsureTokenIsValid.php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Helpers\ApiResponse;

class EnsureTokenIsValid
{
    public function handle(Request $request, Closure $next)
    {
        // Jika user sudah terautentikasi oleh auth:sanctum, lanjutkan
        if ($request->user()) {
            return $next($request);
        }

        // Cek header Authorization
        if (!$request->hasHeader('Authorization')) {
            return response()->json([
                'success' => false,
                'message' => 'Authorization header is required',
                'error_code' => 'AUTH_HEADER_MISSING',
                'solution' => 'Please add Authorization header with format: Bearer {token}'
            ], 401);
        }

        $authorization = $request->header('Authorization');

        if (!str_starts_with($authorization, 'Bearer ')) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid Authorization header format',
                'error_code' => 'AUTH_HEADER_INVALID_FORMAT',
                'solution' => 'Use format: Bearer {token}',
                'example' => 'Authorization: Bearer 1|abcdefghijklmnopqrstuvwxyz123456'
            ], 401);
        }

        $token = substr($authorization, 7);

        if (empty($token)) {
            return response()->json([
                'success' => false,
                'message' => 'Token cannot be empty',
                'error_code' => 'AUTH_TOKEN_EMPTY'
            ], 401);
        }

        // Biarkan auth:sanctum yang memproses token
        return $next($request);
    }
}
