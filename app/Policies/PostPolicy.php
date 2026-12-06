<?php

namespace App\Policies;

use App\Models\Post;
use App\Models\User;

class PostPolicy
{
    public function view(?User $user, Post $post): bool
    {
        if ($user && $user->id === $post->user_id) {
            return true;
        }

        return $post->status === 'published' && $post->visibility === 'public' && ! $post->author->disabled && (! $post->author->suspended_until || $post->author->suspended_until->isPast()) && (! $user || ! $user->blocks($post->author));
    }

    public function update(User $user, Post $post): bool
    {
        return $user->id === $post->user_id && in_array($post->status, ['draft', 'published', 'archived']);
    }

    public function moderate(User $user, Post $post): bool
    {
        return $user->isAdmin() || ($user->role === 'moderator' && $post->community_id && $post->community->moderators()->where('users.id', $user->id)->exists());
    }
}
