<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Every route here is limited to admins in routes/api.php. */
class UserController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return UserResource::collection(User::orderBy('id')->get());
    }

    /** A suspended user cannot log in and their existing tokens stop working. */
    public function updateStatus(Request $request, User $user): UserResource
    {
        Gate::authorize('update', $user);

        $data = $request->validate(['is_active' => ['required', 'boolean']]);

        $user->is_active = $data['is_active'];
        $user->save();

        return new UserResource($user);
    }

    public function updateRole(Request $request, User $user): UserResource
    {
        Gate::authorize('update', $user);

        $data = $request->validate(['role' => ['required', Rule::in(User::ROLES)]]);

        $user->role = $data['role'];
        $user->save();

        return new UserResource($user);
    }

    /** The user's feedback and responses are kept without a name. */
    public function destroy(User $user): Response
    {
        Gate::authorize('delete', $user);

        DB::transaction(function () use ($user) {
            $user->tokens()->delete();
            $user->delete();
        });

        return response()->noContent();
    }
}
