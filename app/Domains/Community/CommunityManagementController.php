<?php

namespace App\Domains\Community;

use App\Http\Controllers\Controller;
use App\Http\Requests\CommunityCurationRequest;
use App\Http\Requests\CommunityManagementRequest;
use App\Http\Requests\CommunityModeratorRequest;
use App\Models\AcademicArea;
use App\Models\Community;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class CommunityManagementController extends Controller
{
    public function edit(Request $request, Community $community)
    {
        $this->authorize('manage', $community);

        return Inertia::render('CommunityManagement', [
            'community' => $community->load('area'),
            'moderators' => $community->moderators()->select('users.id', 'name', 'username', 'role')->get(),
            'canAssign' => $request->user()->can('assignModerators', $community),
        ]);
    }

    public function update(CommunityManagementRequest $request, Community $community)
    {
        DB::transaction(function () use ($request, $community) {
            $community = Community::whereKey($community->id)->lockForUpdate()->firstOrFail();
            $this->authorize('manage', $community);
            $before = $community->only(['description', 'rules']);
            $community->update($request->safe()->only(['description', 'rules']));
            CommunityAudit::record($request->user(), 'community.rules', $community, ['before' => $before, 'after' => $community->only(['description', 'rules']), 'reason' => $request->validated('reason')]);
        });

        return back()->with('success', 'Descrição e regras atualizadas.');
    }

    public function candidates(Request $request, Community $community)
    {
        $this->authorize('assignModerators', $community);
        $data = $request->validate(['q' => 'required|string|min:2|max:100']);
        $term = '%'.mb_strtolower($data['q']).'%';
        $users = User::whereIn('role', ['admin', 'moderator'])->where('disabled', false)
            ->where(fn ($q) => $q->whereNull('suspended_until')->orWhere('suspended_until', '<=', now()))
            ->where(fn ($q) => $q->whereRaw('lower(name) like ?', [$term])->orWhere('username', 'like', $term))
            ->orderBy('name')->limit(12)->get(['id', 'name', 'username', 'role']);

        return response()->json(['users' => $users])->header('Cache-Control', 'private, no-store');
    }

    public function moderator(CommunityModeratorRequest $request, Community $community)
    {
        DB::transaction(function () use ($request, $community) {
            $community = Community::whereKey($community->id)->lockForUpdate()->firstOrFail();
            $this->authorize('assignModerators', $community);
            $user = User::whereKey($request->integer('user_id'))->lockForUpdate()->firstOrFail();
            if ($request->validated('action') === 'assign') {
                if (! in_array($user->role, ['admin', 'moderator']) || $user->disabled || $user->suspended_until?->isFuture()) {
                    throw ValidationException::withMessages(['user_id' => 'Escolha um administrador ou moderador com conta ativa.']);
                }
                $community->moderators()->syncWithoutDetaching([$user->id]);
            } else {
                $community->moderators()->detach($user->id);
            }
            CommunityAudit::record($request->user(), 'community.moderator.'.$request->validated('action'), $community, ['moderator_id' => $user->id, 'reason' => $request->validated('reason')]);
        });

        return back()->with('success', 'Equipe de moderação atualizada.');
    }

    public function catalog(Request $request, ReviewCommunityCatalog $review)
    {
        $this->authorize('curate', Community::class);
        $data = $request->validate(['q' => 'nullable|string|max:100']);
        $communities = Community::where('active', true)->whereNull('canonical_community_id')->with('area')->withCount(['members', 'posts'])
            ->when($data['q'] ?? null, fn ($q, $term) => $q->where('sort_name', 'like', '%'.Str::lower(Str::ascii($term)).'%'))
            ->orderBy('sort_name')->orderBy('id')->paginate(12)->withQueryString();

        return Inertia::render('CommunityCatalogReview', ['communities' => $communities, 'areas' => AcademicArea::where('active', true)->orderBy('name')->get(), 'pairs' => $review->pending(), 'filters' => $request->only('q')]);
    }

    public function area(CommunityCurationRequest $request, Community $community)
    {
        DB::transaction(function () use ($request, $community) {
            $community = Community::whereKey($community->id)->whereNull('canonical_community_id')->lockForUpdate()->firstOrFail();
            $before = $community->academic_area_id;
            $community->update(['academic_area_id' => $request->integer('academic_area_id')]);
            CommunityAudit::record($request->user(), 'community.area', $community, ['before' => $before, 'after' => $community->academic_area_id, 'reason' => $request->validated('reason')]);
        });

        return back()->with('success', 'Área acadêmica revisada.');
    }

    public function merge(CommunityCurationRequest $request, ReviewCommunityCatalog $review)
    {
        // Only explicitly reviewed pairs can be consolidated through this screen.
        $decision = collect($review->pending())->first(fn ($pair) => $pair['source']['id'] === $request->integer('source_id') && $pair['target']['id'] === $request->integer('target_id'));
        if (! $decision) {
            throw ValidationException::withMessages(['source_id' => 'Esta equivalência não está disponível para revisão.']);
        }
        $decision['reason'] = $request->validated('reason');
        $review->apply($decision, $request->user());

        return back()->with('success', 'Comunidades reunidas. Publicações, membros, moderadores e endereços foram preservados.');
    }
}
