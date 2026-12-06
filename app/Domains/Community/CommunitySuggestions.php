<?php

namespace App\Domains\Community;

use App\Models\Community;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

class CommunitySuggestions
{
    /** @return Collection<int, Community> */
    public function forUser(User $user, ?array $interests = null, ?string $course = null, array $selected = [], int $limit = 6): Collection
    {
        $interests ??= $user->interests()->pluck('academic_areas.id')->all();
        $course = Str::lower(Str::ascii(trim($course ?? $user->course ?? '')));
        $courseCommunity = $course === '' ? null : Community::where('sort_name', $course)
            ->where(fn ($q) => $q->where('active', true)->orWhereNotNull('canonical_community_id'))->first();
        $courseId = $courseCommunity ? ($courseCommunity->canonical_community_id ?? $courseCommunity->id) : null;
        $query = Community::where('active', true)->whereNull('canonical_community_id')
            ->whereDoesntHave('members', fn ($q) => $q->where('users.id', $user->id))
            ->whereNotIn('id', $selected)->with('area')->withCount('members');
        if ($courseId !== null) {
            $query->orderByRaw('CASE WHEN id = ? THEN 0 ELSE 1 END', [$courseId]);
        }
        if ($interests !== []) {
            $placeholders = implode(',', array_fill(0, count($interests), '?'));
            $query->orderByRaw('CASE WHEN academic_area_id IN ('.$placeholders.') THEN 0 ELSE 1 END', $interests);
        }

        return $query->orderByDesc('members_count')->orderBy('sort_name')->orderBy('id')->limit($limit)->get()
            ->each(function (Community $community) use ($courseId, $interests) {
                $community->setAttribute('suggestion_reason', match (true) {
                    $community->id === $courseId => 'Relacionado ao seu curso',
                    in_array($community->academic_area_id, $interests) => 'Uma das suas áreas de interesse',
                    default => 'Explore um novo tema',
                });
            });
    }
}
