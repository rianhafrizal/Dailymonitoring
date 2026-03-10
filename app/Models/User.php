<?php
// app/Models/User.php

namespace App\Models;

// Gunakan Authenticatable trait dari Laravel
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $table = 'users';

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'phone',
        'position',
        'project_id',
        'remember_token'
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    /**
     * Get the name of the unique identifier for the user.
     *
     * @return string
     */
    public function getAuthIdentifierName()
    {
        return 'id';
    }

    /**
     * Get the unique identifier for the user.
     *
     * @return mixed
     */
    public function getAuthIdentifier()
    {
        return $this->getKey();
    }

    /**
     * Get the password for the user.
     *
     * @return string
     */
    public function getAuthPassword()
    {
        return $this->password;
    }

    /**
     * Get the remember token for the user.
     *
     * @return string|null
     */
    public function getRememberToken()
    {
        return $this->remember_token;
    }

    /**
     * Set the remember token for the user.
     *
     * @param  string|null  $value
     * @return void
     */
    public function setRememberToken($value)
    {
        $this->remember_token = $value;
    }

    /**
     * Get the column name for the remember token.
     *
     * @return string
     */
    public function getRememberTokenName()
    {
        return 'remember_token';
    }

    // ================ YOUR CUSTOM METHODS ================

    /**
     * Get foreman performance statistics
     */
    public static function getForemanPerformance($limit = 10)
    {
        return DB::select("
            SELECT 
                u.name as foreman_name,
                p.name as project_name,
                COUNT(DISTINCT dt.id) as total_targets,
                COUNT(DISTINCT da.id) as total_reports,
                COUNT(DISTINCT c.id) as total_constraints,
                COALESCE(AVG(CASE 
                    WHEN dt.planned_qty > 0 
                    THEN (da.actual_qty / dt.planned_qty) * 100 
                    ELSE NULL 
                END), 0) as avg_achievement
            FROM users u
            LEFT JOIN daily_targets dt ON u.id = dt.foreman_id
            LEFT JOIN daily_actuals da ON dt.id = da.daily_target_id
            LEFT JOIN constraints c ON dt.id = c.daily_target_id
            LEFT JOIN projects p ON u.project_id = p.id
            WHERE u.role = 'foreman' AND u.deleted_at IS NULL
            GROUP BY u.id, u.name, p.name
            ORDER BY avg_achievement DESC
            LIMIT ?
        ", [$limit]);
    }

    /**
     * Get active foremen count
     */
    public static function getActiveForemenCount()
    {
        $result = DB::selectOne("
            SELECT COUNT(*) as total
            FROM users
            WHERE role = 'foreman' 
                AND deleted_at IS NULL
                AND EXISTS (
                    SELECT 1 FROM daily_targets 
                    WHERE foreman_id = users.id 
                    AND target_date = CURDATE()
                )
        ");

        return $result ? $result->total : 0;
    }

    /**
     * Get users by role
     */
    public static function getByRole($role, $active = true)
    {
        $query = DB::table('users')
            ->where('role', $role)
            ->where('deleted_at', null);

        if ($active) {
            $query->where('is_active', true);
        }

        return $query->orderBy('name')->get();
    }

    /**
     * Check if user has role
     */
    public function hasRole($role)
    {
        return $this->role === $role;
    }

    /**
     * Check if user has any of the given roles
     */
    public function hasAnyRole($roles)
    {
        return in_array($this->role, (array) $roles);
    }
}
