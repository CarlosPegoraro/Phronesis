<?php

namespace App\Domains\Publishing;

enum PostStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Archived = 'archived';
    case Hidden = 'hidden';
    case Removed = 'removed';
}
