<?php

namespace App\Policies;

use App\Models\Feedback;
use App\Models\User;

class FeedbackPolicy
{
    public function create(User $user): bool
    {
        return ! $user->isAdmin();
    }

    public function createBusinessReport(User $user): bool
    {
        return $user->isBusinessOwner();
    }

    public function view(User $user, Feedback $feedback): bool
    {
        return $user->isAdmin() || ($feedback->user_id !== null && (int) $feedback->user_id === (int) $user->id);
    }

    public function respond(User $user): bool
    {
        return $user->isAdmin();
    }

    public function updateStatus(User $user): bool
    {
        return $user->isAdmin();
    }
}
