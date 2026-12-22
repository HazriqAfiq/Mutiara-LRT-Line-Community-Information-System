<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /** Suspend, activate or change the role of an account. */
    public function update(User $user, User $account): Response
    {
        return $this->manageAnotherAccount($user, $account);
    }

    public function delete(User $user, User $account): Response
    {
        return $this->manageAnotherAccount($user, $account);
    }

    /** Admins cannot lock themselves out, so at least one active admin always remains. */
    private function manageAnotherAccount(User $user, User $account): Response
    {
        if (! $user->isAdmin()) {
            return Response::deny();
        }

        return $user->is($account)
            ? Response::deny('You cannot suspend, delete or change the role of your own account.')
            : Response::allow();
    }
}
