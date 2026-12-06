<?php

namespace App\Domains\Community;

use App\Http\Controllers\Controller;
use App\Http\Requests\CommunityDiscoveryRequest;
use App\Http\Requests\CommunityIndexRequest;
use App\Http\Requests\CommunityMembershipRequest;
use App\Models\AcademicArea;
use App\Models\Community;
use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;

class CommunityController extends Controller
{
    public function index(CommunityIndexRequest $r)
    {
        $q = Community::where('active', true)->with('area')->withCount('members');
        if ($r->filled('q')) {
            $term = '%'.Str::lower(Str::ascii($r->string('q')->toString())).'%';
            $q->where(fn ($q) => $q->where('sort_name', 'like', $term)->orWhereHas('aliases', fn ($a) => $a->where('sort_name', 'like', $term)));
        }
        if ($r->filled('area')) {
            $q->where('academic_area_id', $r->integer('area'));
        }

        return Inertia::render('Communities', [
            'communities' => $q->orderBy('sort_name')->orderBy('id')->paginate($r->integer('per_page') ?: 12)->onEachSide(1)->withQueryString(),
            'areas' => AcademicArea::where('active', true)->orderBy('name')->get(),
            'filters' => [...$r->only('q', 'area'), 'per_page' => $r->integer('per_page') ?: 12],
        ]);
    }

    public function show(Request $r, Community $community)
    {
        if ($community->canonical_community_id !== null) {
            $target = Community::whereKey($community->canonical_community_id)->where('active', true)->firstOrFail();

            return redirect('/comunidades/'.$target->slug, 301);
        }
        abort_unless($community->active, 404);
        $moderators = $community->moderators()->where('searchable', true)->where('disabled', false)
            ->where(fn ($q) => $q->whereNull('suspended_until')->orWhere('suspended_until', '<=', now()))
            ->when($r->user(), fn ($q) => $q->whereNotIn('users.id', $r->user()->blockedIds()))
            ->select('users.id', 'name', 'username')->orderBy('name')->limit(20)->get();
        $q = Post::publiclyVisible()->unblocked($r->user())->where('community_id', $community->id)->with(['author', 'community', 'tags'])->withCount(['comments', 'reactions']);
        if (in_array($r->query('type'), ['discussion', 'study_note', 'review', 'reference_share'])) {
            $q->where('type', $r->query('type'));
        }

        return Inertia::render('Community', ['community' => $community->load('area')->loadCount('members'), 'posts' => $q->orderByDesc('pinned')->latest()->paginate(12)->withQueryString(), 'joined' => $r->user()?->communities()->where('community_id', $community->id)->exists() ?? false, 'members' => $community->members()->where('disabled', false)->where('searchable', true)->select('users.id', 'name', 'username')->paginate(20, ['*'], 'members_page'), 'type' => $r->query('type', ''), 'moderators' => $moderators, 'canManage' => $r->user()?->can('manage', $community) ?? false]);
    }

    public function join(CommunityMembershipRequest $r, Community $community)
    {
        DB::transaction(function () use ($r, $community) {
            $community = Community::whereKey($community->id)->lockForUpdate()->firstOrFail();
            $this->authorize('join', $community);
            $r->user()->communities()->syncWithoutDetaching([$community->id]);
        });

        return back()->with('success', 'Você ingressou na comunidade.');
    }

    public function leave(CommunityMembershipRequest $r, Community $community)
    {
        DB::transaction(function () use ($r, $community) {
            $community = Community::whereKey($community->id)->lockForUpdate()->firstOrFail();
            $r->user()->communities()->detach($community->canonical_community_id ?? $community->id);
        });

        return back()->with('success', 'Você saiu da comunidade.');
    }

    public function request(Request $r)
    {
        $data = $r->validate(['name' => 'required|string|max:100', 'description' => 'required|string|min:20|max:2000']);
        DB::table('community_requests')->insert([...$data, 'user_id' => $r->user()->id, 'created_at' => now(), 'updated_at' => now()]);

        return back()->with('success', 'Solicitação enviada para análise.');
    }

    public function discover(CommunityDiscoveryRequest $request, CommunitySuggestions $suggestions)
    {
        $term = '%'.Str::lower(Str::ascii($request->string('q')->toString())).'%';
        $query = Community::where('active', true)->whereNull('canonical_community_id')->with('area')->withCount('members')
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($q) => $q->where('sort_name', 'like', $term)->orWhereHas('aliases', fn ($a) => $a->where('sort_name', 'like', $term))))
            ->when($request->filled('area'), fn ($q) => $q->where('academic_area_id', $request->integer('area')));
        $interests = $request->boolean('empty_interests') ? [] : ($request->has('interests') ? array_map('intval', $request->validated('interests')) : null);

        return response()->json([
            'communities' => $query->orderBy('sort_name')->orderBy('id')->paginate(12)->withQueryString(),
            'suggestions' => $suggestions->forUser($request->user(), $interests, ($request->has('course') ? (string) $request->input('course') : null), array_map('intval', $request->validated('selected', []))),
        ])->header('Cache-Control', 'private, no-store');
    }
}
