<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $roleSlug = $this->roleRecord?->slug ?? ((int) $this->role_id === 1 ? 'admin' : 'user');
        $roleName = $this->roleRecord?->name ?? ($roleSlug === 'admin' ? 'Administrator' : 'Community User');

        return [
            'id' => $this->id,
            'userId' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $roleSlug,
            'roleId' => (int) $this->role_id,
            'roleName' => $roleName,
            'adminRole' => $this->admin_role,
            'communityType' => $this->community_type,
            'community_type' => $this->community_type,
            'phone' => $this->phone,
            'address' => $this->address,
            'is_active' => (bool) $this->is_active,
            'feedback_count' => $this->whenCounted('feedback', fn () => (int) $this->feedback_count),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
