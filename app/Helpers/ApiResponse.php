<?php
// app/Helpers/ApiResponse.php

namespace App\Helpers;

use Illuminate\Http\JsonResponse;

class ApiResponse
{
    /**
     * Success response
     */
    public static function success($data = null, $message = 'Success', $code = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'timestamp' => now()->toIso8601String()
        ], $code);
    }

    /**
     * Error response
     */
    public static function error($message = 'Error occurred', $errorCode = 'GENERAL_ERROR', $code = 400, $details = null): JsonResponse
    {
        $response = [
            'success' => false,
            'message' => $message,
            'error_code' => $errorCode,
            'timestamp' => now()->toIso8601String()
        ];

        if ($details) {
            $response['details'] = $details;
        }

        return response()->json($response, $code);
    }

    /**
     * Validation error response
     */
    public static function validationError($errors, $message = 'Validation failed'): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'error_code' => 'VALIDATION_ERROR',
            'errors' => $errors,
            'timestamp' => now()->toIso8601String()
        ], 422);
    }

    /**
     * Unauthorized response (no token / invalid token)
     */
    public static function unauthorized($message = 'Unauthorized', $errorCode = 'UNAUTHORIZED'): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'error_code' => $errorCode,
            'solution' => 'Please provide valid Bearer token in Authorization header',
            'timestamp' => now()->toIso8601String()
        ], 401);
    }

    /**
     * Forbidden response (wrong role)
     */
    public static function forbidden($message = 'Forbidden', $errorCode = 'FORBIDDEN'): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'error_code' => $errorCode,
            'timestamp' => now()->toIso8601String()
        ], 403);
    }

    /**
     * Not found response
     */
    public static function notFound($resource = 'Resource', $errorCode = 'NOT_FOUND'): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => "{$resource} not found",
            'error_code' => $errorCode,
            'timestamp' => now()->toIso8601String()
        ], 404);
    }
}
