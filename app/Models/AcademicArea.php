<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicArea extends Model
{
    protected $fillable = ['name', 'slug', 'description', 'parent_id', 'icon', 'sort_order', 'active'];

    /** @return HasMany<Community, $this> */
    public function communities(): HasMany
    {
        return $this->hasMany(Community::class);
    }
}
