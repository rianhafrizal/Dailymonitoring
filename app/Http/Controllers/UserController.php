<?php
// app/Http/Controllers/UserController.php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UserController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('role:admin');
    }

    public function index(Request $request)
    {
        $role = $request->get('role');

        $query = DB::table('users')
            ->where('deleted_at', null);

        if ($role) {
            $query->where('role', $role);
        }

        $users = $query->orderBy('name')->get();

        return view('users.index', compact('users', 'role'));
    }

    public function byRole($role)
    {
        $users = User::getByRole($role);

        return view('users.index', compact('users', 'role'));
    }
}
