<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Book extends Model
{
    use HasFactory;

    protected $fillable = ['title', 'slug', 'description', 'academic_area_id', 'language'];

    /** @return BelongsToMany<Author, $this> */
    public function authors(): BelongsToMany
    {
        return $this->belongsToMany(Author::class, 'book_authors');
    }

    /** @return HasMany<BookEdition, $this> */
    public function editions(): HasMany
    {
        return $this->hasMany(BookEdition::class);
    }

    /** @return HasMany<BookListing, $this> */
    public function listings(): HasMany
    {
        return $this->hasMany(BookListing::class);
    }

    /** @return HasMany<Post, $this> */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }
}
