<?php
// app/Traits/ValidatesApiRequests.php

namespace App\Traits;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Helpers\ApiResponse;

trait ValidatesApiRequests
{
    /**
     * Validate request with custom rules
     */
    protected function validateRequest(Request $request, array $rules, array $messages = [])
    {
        $validator = Validator::make($request->all(), $rules, $messages);

        if ($validator->fails()) {
            return ApiResponse::validationError(
                $validator->errors(),
                'Invalid parameters provided'
            );
        }

        return null;
    }

    /**
     * Validate that required parameters exist
     */
    protected function validateRequired(Request $request, array $required)
    {
        $missing = [];

        foreach ($required as $field) {
            if (!$request->has($field)) {
                $missing[] = $field;
            }
        }

        if (!empty($missing)) {
            return ApiResponse::validationError(
                ['required' => $missing],
                'Missing required parameters: ' . implode(', ', $missing)
            );
        }

        return null;
    }

    /**
     * Check if user has correct role
     */
    protected function validateRole($user, array $allowedRoles)
    {
        if (!in_array($user->role, $allowedRoles)) {
            return ApiResponse::forbidden(
                "This endpoint requires role: " . implode(', ', $allowedRoles),
                'INVALID_ROLE'
            );
        }

        return null;
    }
}
