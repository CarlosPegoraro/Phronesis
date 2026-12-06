<?php

namespace App\Domains\Community;

use App\Models\Community;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MergeCommunities
{
    public function execute(int $sourceId, int $targetId, ?User $actor, string $reason): void
    {
        DB::transaction(function () use ($sourceId, $targetId, $actor, $reason) {
            $communities = Community::whereIn('id', [$sourceId, $targetId])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $source = $communities->get($sourceId);
            $target = $communities->get($targetId);
            if ($sourceId === $targetId || ! $source || ! $target || ! $source->active || ! $target->active || $source->canonical_community_id || $target->canonical_community_id) {
                throw ValidationException::withMessages(['target_id' => 'Escolha duas comunidades ativas e distintas que ainda não tenham sido reunidas.']);
            }
            $counts = ['members' => $source->members()->count(), 'moderators' => $source->moderators()->count(), 'posts' => $source->posts()->count()];
            foreach (['community_memberships', 'community_moderators'] as $table) {
                DB::table($table)->where('community_id', $sourceId)->orderBy('user_id')->chunk(200, function ($rows) use ($table, $targetId) {
                    DB::table($table)->insertOrIgnore($rows->map(fn ($row) => [
                        'community_id' => $targetId, 'user_id' => $row->user_id,
                        'created_at' => $row->created_at, 'updated_at' => now(),
                    ])->all());
                });
                DB::table($table)->where('community_id', $sourceId)->delete();
            }
            Post::where('community_id', $sourceId)->update(['community_id' => $targetId]);
            Community::where('canonical_community_id', $sourceId)->update(['canonical_community_id' => $targetId]);
            $source->forceFill(['active' => false, 'canonical_community_id' => $targetId])->save();
            CommunityAudit::record($actor, 'community.merge', $source, ['target_id' => $targetId, 'reason' => $reason, 'moved' => $counts]);
        });
    }
}
