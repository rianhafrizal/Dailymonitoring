<?php
// app/Models/ApiToken.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ApiToken extends Model
{
    protected $table = 'api_tokens';

    protected $fillable = [
        'user_id',
        'token',
        'device_name',
        'last_used_at',
        'expires_at'
    ];

    protected $casts = [
        'last_used_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    /**
     * Generate token baru
     */
    public static function generateToken($userId, $deviceName = null)
    {
        // Hapus token lama untuk device yang sama
        self::where('user_id', $userId)
            ->where('device_name', $deviceName)
            ->delete();

        // Buat token baru
        $token = new self();
        $token->user_id = $userId;
        $token->token = hash('sha256', Str::random(60));
        $token->device_name = $deviceName;
        $token->expires_at = now()->addDays(7); // Token berlaku 7 hari
        $token->save();

        return $token->token;
    }

    /**
     * Validasi token
     */
    public static function validateToken($token)
    {
        if (!$token) {
            return null;
        }

        $apiToken = self::where('token', $token)
            ->where(function ($q) {
                $q->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->first();

        if ($apiToken) {
            // Update last used
            $apiToken->last_used_at = now();
            $apiToken->save();

            return $apiToken->user_id;
        }

        return null;
    }
}
