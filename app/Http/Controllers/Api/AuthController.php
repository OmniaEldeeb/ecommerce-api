<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    // ── Register ──────────────────────────────────────────────
    public function register(Request $request)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users',
            'password' => 'required|min:8|confirmed',
            'phone'    => 'nullable|string|max:20',
        ]);

        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => bcrypt($request->password),
            'phone'    => $request->phone,
            'role'     => 'customer',
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'result' => true,
            'message'=> 'Registered successfully',
            'token'  => $token,
            'user'   => $this->formatUser($user),
        ], 201);
    }

    // ── Login ─────────────────────────────────────────────────
    public function login(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'result'  => false,
                'message' => 'Invalid credentials',
            ], 401);
        }

        if (!$user->is_active) {
            return response()->json([
                'result'  => false,
                'message' => 'Your account has been deactivated',
            ], 403);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'result'  => true,
            'message' => 'Logged in successfully',
            'token'   => $token,
            'user'    => $this->formatUser($user),
        ]);
    }

    // ── Me ────────────────────────────────────────────────────
    public function me(Request $request)
    {
        return response()->json([
            'result' => true,
            'user'   => $this->formatUser($request->user()),
        ]);
    }

    // ── Update Profile ────────────────────────────────────────
    public function updateProfile(Request $request)
    {
        $request->validate([
            'name'  => 'sometimes|string|max:255',
            'phone' => 'sometimes|string|max:20',
            'avatar'=> 'sometimes|image|max:2048',
        ]);

        $user = $request->user();

        if ($request->hasFile('avatar')) {
            $path = $request->file('avatar')->store('avatars', 'public');
            $user->avatar = $path;
        }

        $user->update($request->only(['name', 'phone']));

        return response()->json([
            'result'  => true,
            'message' => 'Profile updated successfully',
            'user'    => $this->formatUser($user),
        ]);
    }

    // ── Logout ────────────────────────────────────────────────
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'result'  => true,
            'message' => 'Logged out successfully',
        ]);
    }

    // ── Format User ───────────────────────────────────────────
    private function formatUser($user)
    {
        return [
            'id'       => $user->id,
            'name'     => $user->name,
            'email'    => $user->email,
            'phone'    => $user->phone,
            'role'     => $user->role,
            'is_admin' => $user->is_admin,
            'avatar'   => $user->avatar ? asset('storage/' . $user->avatar) : null,
        ];
    }
}