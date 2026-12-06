<?php

use App\Domains\Community\CommunitySuggestions;
use App\Domains\Community\MergeCommunities;
use App\Domains\Publishing\SavePost;
use App\Models\AcademicArea;
use App\Models\Community;
use App\Models\Post;
use App\Models\User;
use Database\Seeders\CourseCommunitySeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
    $this->seed(DatabaseSeeder::class);
    $this->member = User::factory()->create(['username' => 'alice']);
    $this->admin = User::factory()->create(['role' => 'admin']);
    $this->moderator = User::factory()->create(['role' => 'moderator']);
    $this->area = AcademicArea::where('slug', 'ciencias-biologicas')->firstOrFail();
    $this->community = Community::factory()->create(['name' => 'Biologia', 'academic_area_id' => $this->area->id]);
});

test('onboarding loads only selected communities and discovery stays bounded and private', function () {
    Community::factory()->count(35)->create();
    $this->member->communities()->attach($this->community);
    $this->getJson('/descobrir-comunidades')->assertUnauthorized();
    $this->actingAs($this->member)->get('/onboarding')->assertInertia(fn (Assert $page) => $page
        ->component('Settings')->has('communities', 1)->where('joined', [$this->community->id]));
    $response = $this->getJson('/descobrir-comunidades')->assertOk()->assertJsonCount(12, 'communities.data');
    expect($response->getContent())->not->toContain($this->member->email);
    $inactive = Community::factory()->create(['active' => false, 'name' => 'Comunidade oculta']);
    $this->getJson('/descobrir-comunidades?q=oculta')->assertJsonPath('communities.total', 0);
    foreach (['q[]=texto', 'area[]=1', 'interests[]=999999', 'selected[]=texto'] as $query) {
        $this->getJson('/descobrir-comunidades?'.$query)->assertUnprocessable();
    }
    $this->post('/comunidades/'.$inactive->id.'/ingressar')->assertForbidden();
});

test('suggestions prioritize the live course then interests and exclude chosen or joined communities', function () {
    $course = Community::factory()->create(['name' => 'Engenharia Civil']);
    $this->member->update(['course' => 'Engenharia Civil']);
    $this->member->interests()->attach($this->area);
    $this->community->members()->attach($this->admin);
    $suggestions = app(CommunitySuggestions::class)->forUser($this->member);
    expect($suggestions[0]->id)->toBe($course->id);
    expect($suggestions[0]->suggestion_reason)->toBe('Relacionado ao seu curso');
    expect($suggestions[1]->id)->toBe($this->community->id);
    expect($suggestions[1]->suggestion_reason)->toBe('Uma das suas áreas de interesse');
    $this->actingAs($this->member)->getJson('/descobrir-comunidades?course=Biologia&empty_interests=1')
        ->assertJsonPath('suggestions.0.id', $this->community->id)->assertJsonPath('suggestions.0.suggestion_reason', 'Relacionado ao seu curso');
    $this->member->communities()->attach($course);
    $ids = app(CommunitySuggestions::class)->forUser($this->member, selected: [$this->community->id])->modelKeys();
    expect($ids)->not->toContain($course->id, $this->community->id);
});

test('profile can clear active selections without dropping inactive memberships or accepting unavailable choices', function () {
    $inactive = Community::factory()->create(['active' => false]);
    $inactiveArea = AcademicArea::where('id', '!=', $this->area->id)->firstOrFail();
    $inactiveArea->update(['active' => false]);
    $this->member->interests()->attach($inactiveArea);
    $this->member->communities()->attach([$this->community->id, $inactive->id]);
    $payload = ['name' => $this->member->name, 'username' => 'alice', 'sync_communities' => true, 'interests' => [$this->area->id]];
    $this->actingAs($this->member)->post('/configuracoes', $payload)->assertRedirect('/agora');
    $this->get('/configuracoes')->assertInertia(fn (Assert $page) => $page->where('interests', [$this->area->id]));
    expect($this->member->interests()->where('academic_areas.id', $inactiveArea->id)->exists())->toBeTrue();
    expect($this->member->communities()->pluck('communities.id')->all())->toBe([$inactive->id]);
    $this->postJson('/configuracoes', $payload + ['communities' => [$inactive->id]])->assertUnprocessable();
    $this->postJson('/configuracoes', $payload + ['communities' => [$this->community->id, $this->community->id]])->assertUnprocessable();
});

test('only the assigned moderator or admin can edit rules and every successful change is audited', function () {
    $this->actingAs($this->member)->get('/comunidades/'.$this->community->id.'/gestao')->assertForbidden();
    $this->actingAs($this->moderator)->get('/comunidades/'.$this->community->id.'/gestao')->assertForbidden();
    $this->community->moderators()->attach($this->moderator);
    $payload = ['description' => 'Uma comunidade aberta para estudar ciências biológicas.', 'rules' => 'Cite fontes, preserve a privacidade e respeite as pessoas.', 'reason' => 'Revisão das diretrizes da comunidade.'];
    $this->put('/comunidades/'.$this->community->id.'/gestao', $payload + ['academic_area_id' => 99999])->assertRedirect();
    expect($this->community->fresh()->rules)->toBe($payload['rules']);
    expect($this->community->fresh()->academic_area_id)->toBe($this->area->id);
    $this->assertDatabaseHas('audit_logs', ['action' => 'community.rules', 'user_id' => $this->moderator->id]);
    $other = Community::factory()->create();
    $this->put('/comunidades/'.$other->id.'/gestao', $payload)->assertForbidden();
    $this->post('/comunidades/'.$this->community->id.'/moderadores', ['user_id' => $this->member->id, 'action' => 'assign', 'reason' => 'Tentativa sem permissão.'])->assertForbidden();
});

test('admin assigns eligible moderators without exposing email and revocation removes their authority', function () {
    $url = '/comunidades/'.$this->community->id.'/moderadores';
    $this->actingAs($this->member)->getJson($url.'/candidatos?q='.$this->moderator->name)->assertForbidden();
    $this->actingAs($this->admin)->getJson($url.'/candidatos?q='.$this->moderator->username)->assertOk()->assertDontSee($this->moderator->email);
    $data = ['user_id' => $this->member->id, 'action' => 'assign', 'reason' => 'Atribuição de responsável pela comunidade.'];
    $this->postJson($url, $data)->assertUnprocessable();
    $data['user_id'] = $this->moderator->id;
    $this->post($url, $data)->assertRedirect();
    $this->actingAs($this->moderator)->get('/comunidades/'.$this->community->id.'/gestao')->assertOk();
    $this->actingAs($this->admin)->post($url, [...$data, 'action' => 'remove'])->assertRedirect();
    $this->actingAs($this->moderator)->get('/comunidades/'.$this->community->id.'/gestao')->assertForbidden();
    $this->assertDatabaseHas('audit_logs', ['action' => 'community.moderator.remove']);
});

test('public moderator information respects privacy blocks and suspended accounts', function () {
    $private = User::factory()->create(['role' => 'moderator', 'searchable' => false]);
    $suspended = User::factory()->create(['role' => 'moderator', 'suspended_until' => now()->addDay()]);
    $blocked = User::factory()->create(['role' => 'moderator']);
    $this->member->blockedUsers()->attach($blocked);
    $this->community->moderators()->attach([$this->moderator->id, $private->id, $suspended->id, $blocked->id]);
    $this->actingAs($this->member)->get('/comunidades/'.$this->community->slug)->assertInertia(fn (Assert $page) => $page
        ->has('moderators', 1)->where('moderators.0.id', $this->moderator->id)->missing('moderators.0.email')->where('canManage', false));
});

test('merging preserves posts and privacy states, unites memberships and moderators and redirects former names', function () {
    $target = Community::factory()->create(['name' => 'Ciências Biológicas']);
    $this->community->members()->attach([$this->member->id, $this->admin->id]);
    $target->members()->attach($this->member);
    $this->community->moderators()->attach($this->moderator);
    $post = Post::factory()->create(['community_id' => $this->community->id, 'status' => 'draft', 'visibility' => 'private']);
    app(MergeCommunities::class)->execute($this->community->id, $target->id, $this->admin, 'Nomes equivalentes do campo de estudo.');
    expect($post->fresh())->community_id->toBe($target->id)->status->toBe('draft')->visibility->toBe('private');
    expect($target->members()->count())->toBe(2);
    expect($target->moderators()->where('users.id', $this->moderator->id)->exists())->toBeTrue();
    expect($this->community->members()->count())->toBe(0);
    $this->get('/comunidades/'.$this->community->slug)->assertStatus(301)->assertRedirect('/comunidades/'.$target->slug);
    $this->actingAs($this->member)->getJson('/descobrir-comunidades?q=biologia')->assertJsonPath('communities.total', 1)->assertJsonPath('communities.data.0.id', $target->id);
    $this->community->refresh()->update(['active' => true]);
    expect((bool) $this->community->fresh()->active)->toBeFalse();
    $this->post('/comunidades/'.$this->community->id.'/ingressar')->assertForbidden();
    $this->delete('/comunidades/'.$this->community->id.'/ingressar')->assertRedirect();
    expect($target->members()->where('users.id', $this->member->id)->exists())->toBeFalse();
});

test('failed merges roll back membership and post moves and refuse cycles', function () {
    $target = Community::factory()->create();
    $this->community->members()->attach($this->member);
    $post = Post::factory()->create(['community_id' => $this->community->id]);
    $sourceId = $this->community->id;
    Community::saving(function (Community $community) use ($sourceId) {
        if ($community->id === $sourceId && $community->canonical_community_id !== null) {
            throw new RuntimeException('Falha simulada para testar atomicidade.');
        }
    });
    expect(fn () => app(MergeCommunities::class)->execute($sourceId, $target->id, $this->admin, 'Revisão de equivalência do catálogo.'))->toThrow(RuntimeException::class);
    expect($post->fresh()->community_id)->toBe($sourceId);
    expect($this->community->members()->count())->toBe(1);
    expect($target->members()->count())->toBe(0);
    expect(DB::table('audit_logs')->where('action', 'community.merge')->count())->toBe(0);
    expect(fn () => app(MergeCommunities::class)->execute($sourceId, $sourceId, $this->admin, 'Tentativa de equivalência inválida.'))->toThrow(ValidationException::class);
});

test('catalog review is admin-only, the command is explicit and seeding never recreates consolidated names', function () {
    $this->seed(CourseCommunitySeeder::class);
    $before = Community::where('active', true)->count();
    $this->actingAs($this->member)->get('/admin/revisao-comunidades')->assertForbidden();
    $this->actingAs($this->moderator)->get('/admin/revisao-comunidades')->assertForbidden();
    $this->actingAs($this->admin)->get('/admin/revisao-comunidades')->assertOk();
    $this->artisan('communities:review-catalog')->assertSuccessful();
    expect(Community::where('active', true)->count())->toBe($before);
    $this->artisan('communities:review-catalog --apply')->assertSuccessful();
    expect(Community::whereNotNull('canonical_community_id')->count())->toBe(3);
    $after = Community::count();
    $this->seed(CourseCommunitySeeder::class);
    expect(Community::count())->toBe($after);
    expect(Community::whereNotNull('canonical_community_id')->where('active', true)->count())->toBe(0);
    $this->artisan('communities:review-catalog --apply')->assertSuccessful();
    expect(DB::table('audit_logs')->where('action', 'community.merge')->count())->toBe(3);
    expect(Community::where('name', 'Ciências Biológicas')->where('active', true)->firstOrFail()->area->slug)->toBe('ciencias-biologicas');
    $this->seed(DemoSeeder::class);
    $aliases = Community::whereNotNull('canonical_community_id')->pluck('id');
    expect(DB::table('community_memberships')->whereIn('community_id', $aliases)->count())->toBe(0);
    expect(Post::whereIn('community_id', $aliases)->count())->toBe(0);
    expect(Community::where('name', 'Ciências da Computação')->where('active', true)->count())->toBe(0);
});

test('area review validates the correct operation and unavailable communities reject publication', function () {
    $url = '/admin/revisao-comunidades/'.$this->community->id.'/area';
    $payload = ['academic_area_id' => $this->area->id, 'reason' => 'Área revisada com base no tema da comunidade.'];
    $this->actingAs($this->member)->post($url, $payload)->assertForbidden();
    $this->actingAs($this->admin)->postJson($url, ['source_id' => $this->community->id, 'target_id' => $this->community->id, 'reason' => $payload['reason']])->assertUnprocessable();
    $this->post($url, $payload)->assertRedirect();
    $this->assertDatabaseHas('audit_logs', ['action' => 'community.area']);
    $this->community->update(['active' => false]);
    expect(fn () => app(SavePost::class)->execute(['community_id' => $this->community->id], $this->member->id))->toThrow(ValidationException::class);
});
