<?php

namespace App\Policies;

use App\Models\SupportingPhoto;
use App\Models\User;

class SupportingPhotoPolicy
{
    public function view(User $user, SupportingPhoto $photo): bool
    {
        return $user->isAdmin() || ($photo->feedback?->user_id !== null && (int) $photo->feedback->user_id === (int) $user->id);
    }
}
