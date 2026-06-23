<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class AuthController
{
    /**
     * STATEFUL: Login stores auth state in file-based session.
     * User will be logged out if next request hits a different container.
     */
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        // Simulated auth check
        $user = ['id' => 1, 'email' => $request->input('email'), 'name' => 'Demo User'];

        // STATEFUL: Auth state in file session
        session()->put('user_id', $user['id']);
        session()->put('user', $user);
        session()->put('logged_in_at', now()->toISOString());

        return response()->json(['message' => 'Logged in', 'user' => $user]);
    }

    public function profile()
    {
        // STATEFUL: Reading user from file session
        $user = session('user');
        if (!$user) {
            abort(401, 'Not authenticated - session may have been lost');
        }
        return response()->json([
            'user' => $user,
            'request_count' => session('request_count', 0),
            'session_server' => gethostname(),
        ]);
    }

    public function logout()
    {
        session()->flush();
        return response()->json(['message' => 'Logged out']);
    }
}
