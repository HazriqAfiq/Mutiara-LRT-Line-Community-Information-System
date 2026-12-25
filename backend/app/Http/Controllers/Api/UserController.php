<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\Feedback;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = User::with('roleRecord')->withCount('feedback');

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($role = $request->query('role')) {
            $query->whereHas('roleRecord', fn ($q) => $q->where('slug', $role));
        }

        if (($status = $request->query('status')) !== null && $status !== '') {
            if ($status === 'active') {
                $query->where('is_active', true);
            } elseif ($status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        $users = $query->orderBy('id')->get();

        return response()->json(UserResource::collection($users)->resolve($request));
    }

    public function show(Request $request, int|string $id): JsonResponse
    {
        $user = User::with('roleRecord')->withCount('feedback')->find($id);

        if (! $user) {
            return response()->json(['message' => 'User account not found.'], 404);
        }

        return response()->json(new UserResource($user));
    }

    public function update(Request $request, int|string $id): JsonResponse
    {
        $user = User::with('roleRecord')->find($id);

        if (! $user) {
            return response()->json(['message' => 'User not found.'], 404);
        }

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'min:2', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:500'],
            'community_type' => ['nullable', 'in:Resident,Pedestrian,Commuter,Business Owner'],
            'communityType' => ['nullable', 'in:Resident,Pedestrian,Commuter,Business Owner'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if (array_key_exists('is_active', $validated) && ! $validated['is_active']) {
            if ((int) $request->user()?->id === (int) $user->id) {
                return response()->json([
                    'message' => 'Action Prohibited: You cannot deactivate your own active administrator account.',
                ], 422);
            }

            if ($user->isAdmin() && $this->otherActiveAdminsCount($user->id) === 0) {
                return response()->json([
                    'message' => 'Action Prohibited: Cannot suspend the last active administrator account.',
                ], 422);
            }
        }

        $updates = [];
        foreach (['name', 'phone', 'address', 'is_active'] as $field) {
            if (array_key_exists($field, $validated)) {
                $updates[$field] = $validated[$field];
            }
        }
        if (array_key_exists('communityType', $validated) || array_key_exists('community_type', $validated)) {
            $updates['community_type'] = $validated['communityType'] ?? $validated['community_type'];
        }

        DB::transaction(function () use ($user, $updates) {
            $user->update($updates);
            if (array_key_exists('is_active', $updates) && ! $updates['is_active']) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }
        });

        return response()->json(new UserResource($user->fresh('roleRecord')));
    }

    public function assignRole(Request $request, int|string $id): JsonResponse
    {
        $user = User::with('roleRecord')->find($id);

        if (! $user) {
            return response()->json(['message' => 'User not found.'], 404);
        }

        $validated = $request->validate([
            'role' => ['required', 'in:admin,user'],
        ]);

        $newRole = $validated['role'];

        if ((int) $request->user()?->id === (int) $user->id && $newRole !== 'admin') {
            return response()->json([
                'message' => 'Action Prohibited: You cannot remove administrator privileges from your own active session.',
            ], 422);
        }

        if ($user->isAdmin() && $newRole !== 'admin' && $this->otherActiveAdminsCount($user->id) === 0) {
            return response()->json([
                'message' => 'Action Prohibited: Cannot demote the last active administrator account.',
            ], 422);
        }

        $targetRole = Role::where('slug', $newRole)->firstOrFail();

        $user->update([
            'role_id' => $targetRole->id,
            'admin_role' => $newRole === 'admin' ? ($user->admin_role ?: 'Project Liaison Officer') : null,
        ]);

        return response()->json(new UserResource($user->fresh('roleRecord')));
    }

    public function destroy(Request $request, int|string $id): JsonResponse
    {
        $user = User::with('roleRecord')->find($id);

        if (! $user) {
            return response()->json(['message' => 'User account not found.'], 404);
        }

        if ((int) $request->user()?->id === (int) $user->id) {
            return response()->json([
                'message' => 'Action Prohibited: You cannot delete your own active administrator account.',
            ], 422);
        }

        if ($user->isAdmin() && $user->is_active && $this->otherActiveAdminsCount($user->id) === 0) {
            return response()->json([
                'message' => 'Action Prohibited: Cannot delete the last active administrator account.',
            ], 422);
        }

        $snapshot = (new UserResource($user))->resolve($request);

        DB::transaction(function () use ($user) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
            $user->tokens()->delete();
            $user->delete();
        });

        return response()->json($snapshot);
    }

    public function feedbackCount(int|string $id): JsonResponse
    {
        $count = Feedback::where('user_id', (int) $id)->count();

        return response()->json(['count' => $count]);
    }

    private function otherActiveAdminsCount(int $excludeUserId): int
    {
        return User::whereHas('roleRecord', fn ($q) => $q->where('slug', 'admin'))
            ->where('is_active', true)
            ->where('id', '!=', $excludeUserId)
            ->count();
    }
}
