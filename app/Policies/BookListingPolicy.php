<?php

namespace App\Policies;

use App\Models\BookListing;
use App\Models\User;

class BookListingPolicy
{
    public function view(?User $user, BookListing $listing): bool
    {
        return ($user && ($user->id === $listing->user_id || $user->isAdmin())) || (in_array($listing->status, ['active', 'reserved', 'sold']) && ! $listing->seller->disabled && (! $listing->seller->suspended_until || $listing->seller->suspended_until->isPast()) && (! $user || ! $user->blocks($listing->seller)));
    }

    public function update(User $user, BookListing $listing): bool
    {
        return $user->id === $listing->user_id || $user->isAdmin();
    }
}
