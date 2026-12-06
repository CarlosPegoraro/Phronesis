<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PostReference extends Model
{
    protected $fillable = ['type', 'author', 'title', 'year', 'publisher', 'doi', 'isbn', 'url', 'accessed_at'];

    public $timestamps = false;
}
