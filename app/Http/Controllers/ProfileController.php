<?php
// app/Http/Controllers/ProfileController.php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class ProfileController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $user = Auth::user();

        if ($user->role == 'foreman') {
            $stats = DB::selectOne("
                SELECT 
                    COUNT(DISTINCT dt.id) as total_targets,
                    COUNT(DISTINCT da.id) as total_reports,
                    COUNT(DISTINCT c.id) as total_constraints
                FROM daily_targets dt
                LEFT JOIN daily_actuals da ON dt.id = da.daily_target_id
                LEFT JOIN constraints c ON dt.id = c.daily_target_id
                WHERE dt.foreman_id = ?
            ", [$user->id]);
        } else {
            $stats = null;
        }

        return view('profile.index', compact('user', 'stats'));
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:50',
            'current_password' => 'nullable|required_with:new_password',
            'new_password' => 'nullable|min:8|confirmed',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        // Update basic info
        DB::update("
            UPDATE users 
            SET name = ?, phone = ?, updated_at = NOW()
            WHERE id = ?
        ", [$request->name, $request->phone, $user->id]);

        // Update password if provided
        if ($request->filled('current_password')) {
            if (!Hash::check($request->current_password, $user->password)) {
                return redirect()->back()->withErrors(['current_password' => 'Password saat ini salah']);
            }

            DB::update("
                UPDATE users 
                SET password = ?, updated_at = NOW()
                WHERE id = ?
            ", [Hash::make($request->new_password), $user->id]);
        }

        return redirect()->route('profile')->with('success', 'Profile berhasil diupdate');
    }
}
