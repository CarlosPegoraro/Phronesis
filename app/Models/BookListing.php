<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BookListing extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'book_id', 'book_edition_id', 'slug', 'description', 'price_cents', 'condition', 'city', 'state', 'pickup', 'shipping', 'status'];

    /** @return array<string,string> */
    protected function casts(): array
    {
        return ['pickup' => 'boolean', 'shipping' => 'boolean', 'price_cents' => 'integer'];
    }

    public function scopeAvailable(Builder $query): void
    {
        $query->where('status', 'active')->whereHas('seller', fn ($q) => $q->where('disabled', false)->where(fn ($q) => $q->whereNull('suspended_until')->orWhere('suspended_until', '<=', now())));
    }

    /** @return BelongsTo<User, $this> */
    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<Book, $this> */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    /** @return BelongsTo<BookEdition, $this> */
    public function edition(): BelongsTo
    {
        return $this->belongsTo(BookEdition::class, 'book_edition_id');
    }

    /** @return HasMany<BookListingImage, $this> */
    public function images(): HasMany
    {
        return $this->hasMany(BookListingImage::class);
    }
}
