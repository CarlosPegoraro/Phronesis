<?php

namespace App\Domains\Publishing;

enum PostType: string
{
    case Discussion = 'discussion';
    case StudyNote = 'study_note';
    case Review = 'review';
    case ReferenceShare = 'reference_share';
}
