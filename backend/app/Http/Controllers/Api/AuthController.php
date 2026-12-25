<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(LoginRequest $request): JsonResponse
    {
        $email = strtolower(trim($request->validated('email')));
        $password = $request->validated('password');

        $user = User::with('roleRecord')->whereRaw('LOWER(email) = ?', [$email])->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            return response()->json([
                'message' => 'Invalid email or password.',
            ], 401);
        }

        if (! $user->is_active) {
            return response()->json([
                'message' => 'Your account has been suspended. Please contact an administrator.',
            ], 403);
        }

        Auth::guard('web')->login($user);

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        return response()->json(new UserResource($user));
    }

    public function register(RegisterRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $userRoleId = Role::where('slug', 'user')->value('id') ?? 2;
        $communityType = $validated['communityType'] ?? $validated['community_type'] ?? 'Resident';

        $user = User::create([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'password' => Hash::make($validated['password']),
            'role_id' => $userRoleId,
            'admin_role' => null,
            'community_type' => $communityType,
            'phone' => trim($validated['phone']),
            'address' => null,
            'is_active' => true,
        ]);

        return response()->json(new UserResource($user->load('roleRecord')), 201);
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->json([
            'message' => 'Logged out successfully.',
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(new UserResource($request->user()->load('roleRecord')));
    }

    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $communityType = $validated['communityType']
            ?? $validated['community_type']
            ?? $user->community_type;

        $user->update([
            'name' => trim($validated['name']),
            'phone' => isset($validated['phone']) && trim((string) $validated['phone']) !== ''
                ? trim((string) $validated['phone'])
                : null,
            'address' => array_key_exists('address', $validated) ? $validated['address'] : $user->address,
            'community_type' => $communityType,
        ]);

        return response()->json(new UserResource($user->fresh('roleRecord')));
    }
}
