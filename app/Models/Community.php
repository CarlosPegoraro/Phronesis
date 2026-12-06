<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Community extends Model
{
    use HasFactory;

    protected $fillable = ['academic_area_id', 'name', 'slug', 'description', 'rules', 'active'];

    protected $hidden = ['sort_name'];

    protected static function booted(): void
    {
        static::saving(function (Community $community) {
            $community->sort_name = Str::lower(Str::ascii($community->name));
            if ($community->canonical_community_id !== null) {
                $community->active = false;
            }
        });
    }

    /** @return BelongsTo<AcademicArea, $this> */
    public function area(): BelongsTo
    {
        return $this->belongsTo(AcademicArea::class, 'academic_area_id');
    }

    /** @return BelongsToMany<User, $this> */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'community_memberships')->withTimestamps();
    }

    /** @return BelongsToMany<User, $this> */
    public function moderators(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'community_moderators')->withTimestamps();
    }

    /** @return HasMany<Post, $this> */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    /** @return HasMany<Community, $this> */
    public function aliases(): HasMany
    {
        return $this->hasMany(self::class, 'canonical_community_id');
    }
}
