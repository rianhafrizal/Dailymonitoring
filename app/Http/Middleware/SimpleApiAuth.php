<?php
// app/Http/Middleware/SimpleApiAuth.php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\ApiToken;
use App\Models\User;

class SimpleApiAuth
{
    public function handle(Request $request, Closure $next)
    {
        // Ambil token dari header
        $token = $request->header('X-API-TOKEN');

        if (!$token) {
            return response()->json([
                'success' => false,
                'message' => 'API Token is required',
                'solution' => 'Add X-API-TOKEN header with your token'
            ], 401);
        }

        // Validasi token
        $userId = ApiToken::validateToken($token);

        if (!$userId) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired API Token',
                'solution' => 'Please login again to get new token'
            ], 401);
        }

        // Set user ke request
        $user = User::find($userId);

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found'
            ], 404);
        }

        $request->merge(['api_user' => $user]);
        $request->setUserResolver(function () use ($user) {
            return $user;
        });

        return $next($request);
    }
}
