<?php

namespace App\Domains\Community;

use App\Models\Community;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CommunityAudit
{
    public static function record(?User $actor, string $action, Community $community, array $metadata): void
    {
        DB::table('audit_logs')->insert([
            'user_id' => $actor?->id, 'action' => $action, 'target_type' => 'community', 'target_id' => $community->id,
            'metadata' => json_encode($metadata, JSON_THROW_ON_ERROR), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
