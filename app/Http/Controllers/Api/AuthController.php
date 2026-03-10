<?php
// app/Http/Controllers/Api/AuthController.php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Helpers\ApiResponse;
use App\Traits\ValidatesApiRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\ActivityLog;

class AuthController extends Controller
{
    use ValidatesApiRequests;

    /**
     * Login API with comprehensive validation
     */
    public function login(Request $request)
    {
        // Validasi parameter yang dibutuhkan
        $requiredValidation = $this->validateRequired($request, ['email', 'password']);
        if ($requiredValidation) {
            return $requiredValidation;
        }

        // Validasi format
        $rules = [
            'email' => 'required|email',
            'password' => 'required|string|min:6',
            'device_name' => 'nullable|string|max:100',
            'device_token' => 'nullable|string'
        ];

        $validationError = $this->validateRequest($request, $rules);
        if ($validationError) {
            return $validationError;
        }

        // Coba login
        if (!Auth::attempt($request->only('email', 'password'))) {
            // Log failed attempt
            ActivityLog::warning(
                'auth',
                'login_failed',
                "Failed login attempt for email: {$request->email}",
                [
                    'ip' => $request->ip(),
                    'user_agent' => $request->userAgent()
                ]
            );

            return ApiResponse::unauthorized('Email atau password salah', 'INVALID_CREDENTIALS');
        }

        $user = Auth::user();

        // Cek apakah user aktif
        if ($user->deleted_at) {
            Auth::logout();
            return ApiResponse::forbidden('Akun telah dinonaktifkan', 'ACCOUNT_DISABLED');
        }

        // Generate token
        $token = $user->createToken(
            $request->device_name ?? 'mobile_app',
            ['*']
        )->plainTextToken;

        // Simpan device token jika ada
        if ($request->device_token) {
            DB::table('user_devices')->updateOrInsert(
                ['user_id' => $user->id, 'device_token' => $request->device_token],
                ['device_name' => $request->device_name, 'updated_at' => now()]
            );
        }

        // Log success
        ActivityLog::info('auth', 'login', "User {$user->name} login via API", [
            'user_id' => $user->id,
            'ip' => $request->ip(),
            'device' => $request->device_name ?? 'unknown'
        ]);

        // Data user
        $userData = [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'phone' => $user->phone,
            'position' => $user->position,
            'project_id' => $user->project_id,
            'today_targets' => $this->getTodayTargets($user->id)
        ];

        return ApiResponse::success([
            'user' => $userData,
            'token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => 60 * 24 * 7 // 7 hari
        ], 'Login successful');
    }

    /**
     * Logout API
     */
    public function logout(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return ApiResponse::unauthorized('User not authenticated');
        }

        // Hapus token
        $user->currentAccessToken()->delete();

        ActivityLog::info('auth', 'logout', "User {$user->name} logout", [
            'user_id' => $user->id
        ]);

        return ApiResponse::success(null, 'Logout successful');
    }

    /**
     * Get current user
     */
    public function me(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return ApiResponse::unauthorized('User not authenticated');
        }

        return ApiResponse::success([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'phone' => $user->phone,
            'position' => $user->position,
            'project_id' => $user->project_id,
            'today_targets' => $this->getTodayTargets($user->id)
        ]);
    }

    /**
     * Get today's targets count
     */
    private function getTodayTargets($userId)
    {
        $result = DB::selectOne("
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN da.id IS NOT NULL THEN 1 ELSE 0 END) as reported,
                SUM(CASE WHEN c.id IS NOT NULL THEN 1 ELSE 0 END) as with_constraints
            FROM daily_targets dt
            LEFT JOIN daily_actuals da ON dt.id = da.daily_target_id
            LEFT JOIN constraints c ON dt.id = c.daily_target_id AND c.status IN ('open', 'in_progress')
            WHERE dt.foreman_id = ? AND dt.target_date = CURDATE()
        ", [$userId]);

        return [
            'total' => (int) ($result->total ?? 0),
            'reported' => (int) ($result->reported ?? 0),
            'with_constraints' => (int) ($result->with_constraints ?? 0)
        ];
    }
}
