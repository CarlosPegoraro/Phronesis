<?php

namespace App\Domains\Community;

use App\Models\AcademicArea;
use App\Models\Community;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReviewCommunityCatalog
{
    public function pending(): array
    {
        $decisions = json_decode(file_get_contents(database_path('data/community-equivalences.json')), true, flags: JSON_THROW_ON_ERROR);
        $result = [];
        foreach ($decisions as $decision) {
            $source = Community::where('active', true)->whereNull('canonical_community_id')->where('sort_name', Str::lower(Str::ascii($decision['source'])))->first();
            $target = Community::where('active', true)->whereNull('canonical_community_id')->where('sort_name', Str::lower(Str::ascii($decision['target'])))->first();
            $area = AcademicArea::where('slug', $decision['area'])->where('active', true)->first();
            if ($source && $target && $area) {
                $result[] = ['source' => $source->only(['id', 'name', 'slug']), 'target' => $target->only(['id', 'name', 'slug']), 'area' => $area->only(['id', 'name']), 'reason' => $decision['reason']];
            }
        }

        return $result;
    }

    public function apply(array $decision, ?User $actor): void
    {
        DB::transaction(function () use ($decision, $actor) {
            app(MergeCommunities::class)->execute($decision['source']['id'], $decision['target']['id'], $actor, $decision['reason']);
            $target = Community::findOrFail($decision['target']['id']);
            $before = $target->academic_area_id;
            $target->update(['academic_area_id' => $decision['area']['id']]);
            CommunityAudit::record($actor, 'community.area', $target, ['before' => $before, 'after' => $target->academic_area_id, 'reason' => $decision['reason']]);
        });
    }
}
