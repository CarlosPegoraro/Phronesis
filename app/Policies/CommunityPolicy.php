<?php

namespace App\Policies;

use App\Models\Community;
use App\Models\User;

class CommunityPolicy
{
    public function join(User $user, Community $community): bool
    {
        return (bool) $community->active && $community->canonical_community_id === null;
    }

    public function manage(User $user, Community $community): bool
    {
        return $community->canonical_community_id === null && ($user->isAdmin()
            || ($user->role === 'moderator' && $community->moderators()->where('users.id', $user->id)->exists()));
    }

    public function curate(User $user): bool
    {
        return $user->isAdmin();
    }

    public function assignModerators(User $user, Community $community): bool
    {
        return $user->isAdmin() && $community->canonical_community_id === null;
    }
}
