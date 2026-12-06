<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * @property Carbon|null $suspended_until
 * @property Carbon|null $last_active_at
 */
class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable;

    protected $attributes = ['searchable' => true, 'show_location' => false, 'notifications_enabled' => true, 'disabled' => false];

    protected $fillable = ['name', 'email', 'password', 'username', 'bio', 'academic_type', 'institution', 'course', 'education', 'location', 'lattes_url', 'orcid', 'website', 'searchable', 'show_location', 'notifications_enabled', 'onboarded_at', 'avatar_path'];

    protected $hidden = ['password', 'remember_token', 'email', 'location', 'show_location', 'searchable', 'notifications_enabled', 'last_active_at', 'suspended_until', 'disabled'];

    /** @return array<string,string> */
    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed', 'onboarded_at' => 'datetime', 'last_active_at' => 'datetime', 'suspended_until' => 'datetime', 'searchable' => 'boolean', 'show_location' => 'boolean', 'notifications_enabled' => 'boolean', 'disabled' => 'boolean'];
    }

    /** @return BelongsToMany<Community, $this> */
    public function communities(): BelongsToMany
    {
        return $this->belongsToMany(Community::class, 'community_memberships')->withTimestamps();
    }

    /** @return BelongsToMany<AcademicArea, $this> */
    public function interests(): BelongsToMany
    {
        return $this->belongsToMany(AcademicArea::class, 'user_interests');
    }

    /** @return BelongsToMany<User, $this> */
    public function following(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'user_follows', 'user_id', 'target_id')->withTimestamps();
    }

    /** @return BelongsToMany<User, $this> */
    public function blockedUsers(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'user_blocks', 'user_id', 'target_id')->withTimestamps();
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function blocks(User $other): bool
    {
        return DB::table('user_blocks')->where(fn ($q) => $q->where('user_id', $this->id)->where('target_id', $other->id))->orWhere(fn ($q) => $q->where('user_id', $other->id)->where('target_id', $this->id))->exists();
    }

    public function blockedIds(): array
    {
        return DB::table('user_blocks')->where('user_id', $this->id)->pluck('target_id')->merge(DB::table('user_blocks')->where('target_id', $this->id)->pluck('user_id'))->unique()->all();
    }
}
