<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Post extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'community_id', 'academic_area_id', 'book_id', 'type', 'title', 'slug', 'summary', 'content', 'search_text', 'status', 'visibility', 'published_at'];

    /** @return array<string,string> */
    protected function casts(): array
    {
        return ['content' => 'array', 'published_at' => 'datetime', 'pinned' => 'boolean'];
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<Community, $this> */
    public function community(): BelongsTo
    {
        return $this->belongsTo(Community::class);
    }

    /** @return BelongsTo<AcademicArea, $this> */
    public function area(): BelongsTo
    {
        return $this->belongsTo(AcademicArea::class, 'academic_area_id');
    }

    /** @return HasMany<Comment, $this> */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /** @return BelongsToMany<User, $this> */
    public function reactions(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'post_reactions')->withTimestamps();
    }

    /** @return BelongsToMany<User, $this> */
    public function bookmarks(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'post_bookmarks')->withTimestamps();
    }

    /** @return HasMany<PostReference, $this> */
    public function references(): HasMany
    {
        return $this->hasMany(PostReference::class);
    }

    /** @return HasMany<PostAttachment, $this> */
    public function attachments(): HasMany
    {
        return $this->hasMany(PostAttachment::class);
    }

    /** @return BelongsToMany<Tag, $this> */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'post_tags');
    }

    public function scopePubliclyVisible(Builder $query): void
    {
        $query->where('status', 'published')->where('visibility', 'public')->whereHas('author', fn ($q) => $q->where('disabled', false)->where(fn ($q) => $q->whereNull('suspended_until')->orWhere('suspended_until', '<=', now())));
    }

    public function scopeUnblocked(Builder $query, ?User $user): void
    {
        if ($user) {
            $query->whereNotIn('user_id', $user->blockedIds());
        }
    }
}
