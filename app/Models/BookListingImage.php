<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BookListingImage extends Model
{
    protected $fillable = ['book_listing_id', 'path'];
}
