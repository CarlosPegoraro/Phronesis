<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Comment extends Model
{
    protected $fillable = ['post_id', 'user_id', 'parent_id', 'body'];

    /** @return array<string,string> */
    protected function casts(): array
    {
        return ['accepted' => 'boolean'];
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<Post, $this> */
    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    /** @return BelongsToMany<User, $this> */
    public function reactions(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'comment_reactions');
    }
}
