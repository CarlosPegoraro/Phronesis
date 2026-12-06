<?php

namespace App\Domains\Identity;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProfileRequest;
use App\Models\AcademicArea;
use App\Models\BookListing;
use App\Models\Community;
use App\Models\Post;
use App\Models\User;
use App\Notifications\ActivityNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class ProfileController extends Controller
{
    public function edit(Request $r)
    {
        return Inertia::render('Settings', ['profile' => $r->user()->makeVisible(['email', 'location', 'searchable', 'show_location', 'notifications_enabled'])->toArray(), 'areas' => AcademicArea::where('active', true)->orderBy('sort_order')->get(), 'interests' => $r->user()->interests()->where('active', true)->pluck('academic_areas.id'), 'communities' => $r->user()->communities()->where('active', true)->with('area')->orderBy('sort_name')->get(), 'joined' => $r->user()->communities()->where('active', true)->pluck('communities.id'), 'blocked' => $r->user()->blockedUsers()->select('users.id', 'name', 'username')->get(), 'onboarding' => $r->is('onboarding')]);
    }

    public function update(ProfileRequest $r)
    {
        $data = $r->safe()->except(['interests', 'communities', 'avatar', 'sync_communities']);
        if ($r->hasFile('avatar')) {
            $data['avatar_path'] = $r->file('avatar')->store('avatars', 'public');
        }
        DB::transaction(function () use ($r, $data) {
            $syncCommunities = $r->boolean('sync_communities') || $r->has('communities');
            $ids = $r->input('communities', []);
            if ($syncCommunities) {
                $selected = Community::whereIn('id', $ids)->where('active', true)->whereNull('canonical_community_id')->orderBy('id')->lockForUpdate()->get();
                if ($selected->count() !== count($ids)) {
                    throw ValidationException::withMessages(['communities' => 'Uma das comunidades ficou indisponível. Atualize suas escolhas.']);
                }
            }
            $r->user()->fill($data)->forceFill(['onboarded_at' => now()])->save();
            $inactiveInterests = $r->user()->interests()->where('active', false)->pluck('academic_areas.id')->all();
            $r->user()->interests()->sync(array_merge($r->input('interests', []), $inactiveInterests));
            if ($syncCommunities) {
                $inactive = $r->user()->communities()->where('active', false)->pluck('communities.id')->all();
                $r->user()->communities()->sync(array_merge($ids, $inactive));
            }
        });

        return redirect('/agora')->with('success', 'Perfil atualizado.');
    }

    public function show(Request $r, User $user)
    {
        abort_if($user->disabled || ($user->suspended_until && $user->suspended_until->isFuture()) || ($r->user() && $r->user()->blocks($user)), 404);
        $tab = $r->query('tab', 'overview');
        $query = Post::publiclyVisible()->where('user_id', $user->id)->with(['author', 'community', 'tags'])->withCount(['reactions', 'comments']);
        if ($tab === 'study_note' || $tab === 'review') {
            $query->where('type', $tab);
        }
        $profile = $user->only(['id', 'name', 'username', 'bio', 'academic_type', 'institution', 'course', 'education', 'lattes_url', 'orcid', 'website', 'avatar_path', 'created_at']);
        if ($user->show_location) {
            $profile['location'] = $user->location;
        }

        return Inertia::render('Profile', ['profile' => $profile, 'tab' => $tab, 'posts' => $query->latest()->paginate(10)->withQueryString(), 'listings' => BookListing::where('user_id', $user->id)->whereIn('status', ['active', 'reserved'])->with('book.authors')->paginate(8), 'communities' => $user->communities()->where('active', true)->get(), 'interests' => $user->interests, 'following' => $r->user()?->following()->where('target_id', $user->id)->exists() ?? false, 'stats' => ['posts' => Post::publiclyVisible()->where('user_id', $user->id)->count(), 'useful' => DB::table('post_reactions')->join('posts', 'posts.id', '=', 'post_reactions.post_id')->where('posts.user_id', $user->id)->where('posts.status', 'published')->count(), 'accepted' => DB::table('comments')->where('user_id', $user->id)->where('accepted', true)->count()]]);
    }

    public function follow(Request $r, User $user)
    {
        abort_if($user->id === $r->user()->id || $r->user()->blocks($user), 422);
        $result = $r->user()->following()->toggle($user->id);
        if (count($result['attached'])) {
            $user->notify(new ActivityNotification('Você tem um novo seguidor.', '/perfil/'.$r->user()->username));
        }

        return back();
    }

    public function block(Request $r, User $user)
    {
        abort_if($user->id === $r->user()->id, 422);
        DB::transaction(function () use ($r, $user) {
            $r->user()->blockedUsers()->syncWithoutDetaching([$user->id]);
            $r->user()->following()->detach($user->id);
            $user->following()->detach($r->user()->id);
        });

        return redirect('/configuracoes')->with('success', 'Usuário bloqueado.');
    }

    public function unblock(Request $r, User $user)
    {
        $r->user()->blockedUsers()->detach($user->id);

        return back()->with('success', 'Usuário desbloqueado.');
    }

    public function email(Request $r)
    {
        $data = $r->validate(['email' => 'required|email|max:254|unique:users,email', 'password' => 'required|current_password']);
        $r->user()->forceFill(['email' => $data['email'], 'email_verified_at' => null])->save();
        $r->user()->sendEmailVerificationNotification();

        return back()->with('success', 'E-mail alterado. Verifique o novo endereço para continuar publicando.');
    }

    public function password(Request $r)
    {
        $data = $r->validate(['current_password' => 'required|current_password', 'password' => ['required', 'confirmed', Password::min(10)->letters()->numbers()]]);
        $r->user()->update(['password' => $data['password']]);
        DB::table('sessions')->where('user_id', $r->user()->id)->where('id', '!=', $r->session()->getId())->delete();

        return back()->with('success', 'Senha alterada; outras sessões revogadas.');
    }

    public function revoke(Request $r)
    {
        $r->validate(['password' => 'required|current_password']);
        DB::table('sessions')->where('user_id', $r->user()->id)->where('id', '!=', $r->session()->getId())->delete();

        return back()->with('success', 'Outras sessões revogadas.');
    }

    public function export(Request $r)
    {
        $user = $r->user();

        return response()->streamDownload(function () use ($user) {
            echo json_encode(['account' => $user->makeVisible(['email', 'location', 'searchable', 'show_location', 'notifications_enabled'])->toArray(), 'posts' => Post::where('user_id', $user->id)->get(), 'comments' => DB::table('comments')->where('user_id', $user->id)->get(), 'listings' => BookListing::where('user_id', $user->id)->get(), 'messages' => DB::table('messages')->where('user_id', $user->id)->get(), 'interests' => $user->interests, 'communities' => $user->communities, 'legal_acceptances' => DB::table('legal_acceptances')->where('user_id', $user->id)->get()], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }, 'phronesis-dados.json', ['Content-Type' => 'application/json', 'Cache-Control' => 'no-store']);
    }

    public function destroy(Request $r)
    {
        $r->validate(['password' => 'required|current_password']);
        $user = $r->user();
        DB::transaction(function () use ($user) {
            $user->forceFill(['name' => 'Conta excluída', 'email' => 'deleted-'.$user->id.'@invalid.local', 'username' => 'deleted_'.$user->id, 'bio' => null, 'institution' => null, 'course' => null, 'education' => null, 'location' => null, 'website' => null, 'lattes_url' => null, 'orcid' => null, 'avatar_path' => null, 'password' => Hash::make(bin2hex(random_bytes(40))), 'remember_token' => null, 'disabled' => true, 'searchable' => false])->save();
            $user->following()->detach();
            $user->interests()->detach();
            $user->communities()->detach();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            BookListing::where('user_id', $user->id)->update(['status' => 'inactive']);
            Post::where('user_id', $user->id)->whereIn('status', ['draft', 'archived'])->delete();
        });
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect('/')->with('success', 'Conta desativada e dados de perfil anonimizados.');
    }
}
