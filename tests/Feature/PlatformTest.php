<?php

use App\Domains\Publishing\SavePost;
use App\Models\AcademicArea;
use App\Models\Book;
use App\Models\BookEdition;
use App\Models\BookListing;
use App\Models\Comment;
use App\Models\Community;
use App\Models\Conversation;
use App\Models\Post;
use App\Models\Report;
use App\Models\User;
use App\Notifications\ActivityNotification;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\ChannelManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
    $this->seed();
    $this->area = AcademicArea::firstOrFail();
    $this->user = User::factory()->create(['username' => 'alice']);
    $this->other = User::factory()->create(['username' => 'bob']);
    $this->community = Community::create(['academic_area_id' => $this->area->id, 'name' => 'Economia', 'slug' => 'economia', 'description' => 'Uma comunidade de estudos.']);
    $this->data = ['title' => 'Uma pergunta acadêmica', 'type' => 'discussion', 'content' => ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Uma contribuição original.']]]]], 'status' => 'published', 'visibility' => 'public', 'academic_area_id' => $this->area->id, 'community_id' => $this->community->id, 'tags' => ['economia'], 'references' => []];
    $this->post = app(SavePost::class)->execute($this->data, $this->user->id);
    Notification::fake();
});
test('landing and institutional pages load real data', function () {
    $this->get('/')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Landing')->has('communities', 1)->has('posts', 1));

});
test('all public routes are reachable', function () {
    foreach (['/sobre', '/diretrizes', '/termos', '/privacidade', '/contato', '/sitemap.xml', '/comunidades', '/comunidades/economia', '/estudos', '/sebo', '/perfil/alice', '/pesquisa?q=pergunta'] as $url) {
        $this->get($url)->assertOk();
    }
});
test('registration records legal consent and sends verification', function () {
    $this->post('/cadastro', ['name' => 'Carla', 'username' => 'carla', 'email' => 'carla@example.test', 'password' => 'StrongPass123', 'password_confirmation' => 'StrongPass123', 'terms' => true])->assertRedirect('/onboarding');
    $user = User::where('username', 'carla')->firstOrFail();
    expect($user->email_verified_at)->toBeNull();
    $this->assertDatabaseHas('legal_acceptances', ['user_id' => $user->id]);
    Notification::assertSentTo($user, VerifyEmail::class);
});
test('registration requires consent and unique username', function () {
    $this->post('/cadastro', ['name' => 'Carla', 'username' => 'alice', 'email' => 'carla@example.test', 'password' => 'StrongPass123', 'password_confirmation' => 'StrongPass123'])->assertSessionHasErrors(['username', 'terms']);
});
test('login rotates session and logout works', function () {
    $this->post('/entrar', ['email' => $this->user->email, 'password' => 'password'])->assertRedirect('/agora');
    $this->assertAuthenticatedAs($this->user);
    $this->post('/sair')->assertRedirect('/');
    $this->assertGuest();
});
test('invalid credentials are rejected', function () {
    $this->post('/entrar', ['email' => $this->user->email, 'password' => 'invalid'])->assertSessionHasErrors('email');
    $this->assertGuest();
});
test('verification requires valid signed URL', function () {
    $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(10), ['id' => $this->user->id, 'hash' => sha1($this->user->email)]);
    $this->user->forceFill(['email_verified_at' => null])->save();
    $this->actingAs($this->user)->get($url)->assertRedirect('/agora');
    expect($this->user->fresh()->hasVerifiedEmail())->toBeTrue();
});
test('password reset token changes password', function () {
    $token = Password::createToken($this->user);
    $this->post('/redefinir-senha', ['token' => $token, 'email' => $this->user->email, 'password' => 'ChangedPass123', 'password_confirmation' => 'ChangedPass123'])->assertRedirect('/entrar');
    expect(Hash::check('ChangedPass123', $this->user->fresh()->password))->toBeTrue();
});
test('unverified accounts cannot write', function () {
    $this->user->forceFill(['email_verified_at' => null])->save();
    $this->actingAs($this->user)->post('/publicacoes', $this->data)->assertRedirect('/email/verificar');
    $this->post('/conversas', ['user_id' => $this->other->id])->assertRedirect('/email/verificar');
});
test('onboarding saves identity interests and communities', function () {
    $this->actingAs($this->user)->post('/configuracoes', ['name' => 'Alice Demo', 'username' => 'alice', 'academic_type' => 'researcher', 'interests' => [$this->area->id], 'communities' => [$this->community->id], 'searchable' => true, 'show_location' => false, 'notifications_enabled' => true])->assertRedirect('/agora');
    expect($this->user->fresh()->onboarded_at)->not->toBeNull();
    $this->assertDatabaseHas('user_interests', ['user_id' => $this->user->id, 'academic_area_id' => $this->area->id]);
});
test('profile rejects unsafe URLs', function () {
    $this->actingAs($this->user)->post('/configuracoes', ['name' => 'Alice', 'username' => 'alice', 'website' => 'javascript:alert(1)'])->assertSessionHasErrors('website');
});
test('profiles never expose email or private location', function () {
    $this->user->update(['location' => 'Private city', 'show_location' => false]);
    $this->get('/perfil/alice')->assertInertia(fn (Assert $p) => $p->missing('profile.email')->missing('profile.location'));
});
test('membership is idempotent and leaving persists', function () {
    $this->actingAs($this->user)->post('/comunidades/'.$this->community->id.'/ingressar')->assertRedirect();
    $this->post('/comunidades/'.$this->community->id.'/ingressar');
    expect(DB::table('community_memberships')->count())->toBe(1);
    $this->delete('/comunidades/'.$this->community->id.'/ingressar');
    expect(DB::table('community_memberships')->count())->toBe(0);
});
test('community proposals persist', function () {
    $this->actingAs($this->user)->post('/solicitar-comunidade', ['name' => 'Filosofia', 'description' => 'Proposta para discutir textos e argumentos filosóficos.'])->assertRedirect();
    $this->assertDatabaseHas('community_requests', ['name' => 'Filosofia', 'status' => 'pending']);
});
test('post can be published with references and tags', function () {
    $this->actingAs($this->other)->post('/publicacoes', $this->data + ['summary' => 'Uma pergunta importante.'])->assertRedirect();
    $this->assertDatabaseHas('posts', ['user_id' => $this->other->id, 'status' => 'published']);
});
test('third party cannot edit a publication', function () {
    $this->actingAs($this->other)->put('/publicacoes/'.$this->post->id, $this->data)->assertForbidden();
});
test('drafts are visible only to their author', function () {
    $this->post->update(['status' => 'draft']);
    $this->get('/publicacoes/'.$this->post->slug)->assertForbidden();
    $this->actingAs($this->other)->get('/publicacoes/'.$this->post->slug)->assertForbidden();
    $this->actingAs($this->user)->get('/publicacoes/'.$this->post->slug)->assertOk();
});
test('archived post cannot receive comments', function () {
    $this->post->update(['status' => 'archived']);
    $this->actingAs($this->user)->post('/publicacoes/'.$this->post->id.'/comentarios', ['body' => 'Uma nova contribuição.'])->assertUnprocessable();
});
test('comments and replies persist and reject cross-post parents', function () {
    $this->actingAs($this->other)->post('/publicacoes/'.$this->post->id.'/comentarios', ['body' => 'Uma resposta fundamentada.'])->assertRedirect();
    $comment = Comment::firstOrFail();
    $this->post('/publicacoes/'.$this->post->id.'/comentarios', ['body' => 'Complemento da resposta.', 'parent_id' => $comment->id])->assertRedirect();
    $second = app(SavePost::class)->execute($this->data, $this->user->id);
    $this->post('/publicacoes/'.$second->id.'/comentarios', ['body' => 'Tentativa de outra publicação.', 'parent_id' => $comment->id])->assertUnprocessable();
});
test('only author accepts answer and there is a single accepted response', function () {
    $c = $this->post->comments()->create(['user_id' => $this->other->id, 'body' => 'Resposta um.']);
    $d = $this->post->comments()->create(['user_id' => $this->other->id, 'body' => 'Resposta dois.']);
    $this->actingAs($this->other)->post('/comentarios/'.$c->id.'/aceitar')->assertForbidden();
    $this->actingAs($this->user)->post('/comentarios/'.$c->id.'/aceitar')->assertRedirect();
    $this->post('/comentarios/'.$d->id.'/aceitar')->assertRedirect();
    expect(Comment::where('accepted', true)->count())->toBe(1);
});
test('useful contribution and bookmark toggle without duplicates', function () {
    $this->actingAs($this->other)->post('/publicacoes/'.$this->post->id.'/util')->assertRedirect();
    expect(DB::table('post_reactions')->count())->toBe(1);
    $this->post('/publicacoes/'.$this->post->id.'/util');
    expect(DB::table('post_reactions')->count())->toBe(0);
    $this->post('/publicacoes/'.$this->post->id.'/salvar');
    $this->get('/salvos')->assertInertia(fn (Assert $p) => $p->has('posts.data', 1));
});
test('attachments enforce visibility and MIME rules', function () {
    Storage::fake('local');
    $this->post->update(['status' => 'draft']);
    $this->actingAs($this->user)->post('/publicacoes/'.$this->post->id.'/anexos', ['file' => UploadedFile::fake()->create('notes.pdf', 5, 'application/pdf')])->assertRedirect();
    $attachment = $this->post->attachments()->firstOrFail();
    $this->actingAs($this->other)->get('/anexos/'.$attachment->id)->assertForbidden();
    $this->actingAs($this->user)->get('/anexos/'.$attachment->id)->assertOk();
    $this->post('/publicacoes/'.$this->post->id.'/anexos', ['file' => UploadedFile::fake()->create('script.html', 5, 'text/html')])->assertSessionHasErrors('file');
});
test('academic study preserves structured formulas and references', function () {
    $data = $this->data;
    $data['type'] = 'study_note';
    $data['content']['content'][] = ['type' => 'paragraph', 'content' => [['type' => 'inlineMath', 'attrs' => ['latex' => 'E=mc^2']]]];
    $data['references'] = [['type' => 'book', 'author' => 'Autor', 'title' => 'Título', 'year' => 2024]];
    $this->actingAs($this->user)->post('/publicacoes', $data)->assertRedirect();
    $note = Post::where('type', 'study_note')->firstOrFail();
    expect($note->references()->count())->toBe(1);
    expect($note->content['content'][1]['content'][0]['attrs']['latex'])->toBe('E=mc^2');
});
test('marketplace creates book without ISBN and price in cents', function () {
    $data = ['title' => 'Livro sem ISBN', 'authors' => 'Autora A; Autor B', 'description' => 'Livro físico em excelente estado.', 'price_cents' => 4590, 'condition' => 'good', 'city' => 'São Paulo', 'state' => 'SP', 'pickup' => true, 'shipping' => false, 'status' => 'active'];
    $this->actingAs($this->user)->post('/anuncios', $data)->assertRedirect();
    $listing = BookListing::firstOrFail();
    expect($listing->price_cents)->toBe(4590);
    expect($listing->book->authors)->toHaveCount(2);
    $this->actingAs($this->other)->post('/anuncios/'.$listing->id.'/status', ['status' => 'sold'])->assertForbidden();
    $this->actingAs($this->user)->post('/anuncios/'.$listing->id.'/status', ['status' => 'sold'])->assertRedirect();
    expect($listing->fresh()->status)->toBe('sold');
});
test('marketplace refuses invalid ISBN', function () {
    $this->actingAs($this->user)->post('/anuncios', ['title' => 'Livro', 'authors' => 'Autor', 'isbn' => '123', 'description' => 'Exemplar em bom estado.', 'price_cents' => 1000, 'condition' => 'good', 'city' => 'São Paulo', 'state' => 'SP', 'pickup' => true, 'shipping' => false, 'status' => 'active'])->assertSessionHasErrors('isbn');
});
test('conversation authorizes participants and denies administrator access', function () {
    $this->actingAs($this->user)->post('/conversas', ['user_id' => $this->other->id])->assertRedirect();
    $c = Conversation::firstOrFail();
    $this->post('/mensagens/'.$c->id, ['body' => 'Olá, gostaria de conversar.'])->assertRedirect();
    expect($c->messages()->count())->toBe(1);
    $admin = User::factory()->create();
    $admin->forceFill(['role' => 'admin'])->save();
    $this->actingAs($admin)->get('/mensagens/'.$c->id)->assertForbidden();
    $this->actingAs($this->other)->get('/mensagens/'.$c->id)->assertOk();
    expect($c->participants()->where('users.id', $this->other->id)->first()->pivot->read_at)->not->toBeNull();
});
test('blocking prevents conversations and messages in both directions', function () {
    $this->actingAs($this->user)->post('/conversas', ['user_id' => $this->other->id]);
    $c = Conversation::firstOrFail();
    $this->post('/usuarios/'.$this->other->id.'/bloquear')->assertRedirect();
    $this->post('/mensagens/'.$c->id, ['body' => 'Tentativa bloqueada.'])->assertForbidden();
    $this->actingAs($this->other)->post('/conversas', ['user_id' => $this->user->id])->assertForbidden();
});
test('unrelated user cannot report private message', function () {
    $this->actingAs($this->user)->post('/conversas', ['user_id' => $this->other->id]);
    $c = Conversation::firstOrFail();
    $this->post('/mensagens/'.$c->id, ['body' => 'Mensagem privada.']);
    $m = $c->messages()->firstOrFail();
    $third = User::factory()->create();
    $this->actingAs($third)->post('/denuncias', ['target_type' => 'message', 'target_id' => $m->id, 'reason' => 'spam'])->assertForbidden();
});
test('report and moderation decision create audit trail', function () {
    $this->actingAs($this->other)->post('/denuncias', ['target_type' => 'post', 'target_id' => $this->post->id, 'reason' => 'spam'])->assertRedirect();
    $report = Report::firstOrFail();
    $this->post('/admin/denuncias/'.$report->id, ['action' => 'hide', 'reason' => 'Conteúdo analisado e identificado como spam.'])->assertForbidden();
    $this->user->forceFill(['role' => 'admin'])->save();
    $this->actingAs($this->user)->post('/admin/denuncias/'.$report->id, ['action' => 'hide', 'reason' => 'Conteúdo analisado e identificado como spam.'])->assertRedirect();
    expect($this->post->fresh()->status)->toBe('hidden');
    $this->assertDatabaseHas('audit_logs', ['action' => 'report.hide']);
});
test('moderator has only assigned community scope', function () {
    $this->other->forceFill(['role' => 'moderator'])->save();
    $report = Report::create(['user_id' => $this->user->id, 'target_type' => 'post', 'target_id' => $this->post->id, 'reason' => 'spam']);
    $this->actingAs($this->other)->get('/admin/denuncias')->assertInertia(fn (Assert $p) => $p->has('reports.data', 0));
    $this->post('/admin/denuncias/'.$report->id, ['action' => 'hide', 'reason' => 'Revisão do conteúdo pela moderação.'])->assertForbidden();
    $this->community->moderators()->attach($this->other);
    $this->get('/admin/denuncias')->assertInertia(fn (Assert $p) => $p->has('reports.data', 1));
    $this->post('/admin/denuncias/'.$report->id, ['action' => 'hide', 'reason' => 'Revisão do conteúdo pela moderação.'])->assertRedirect();
});
test('search omits private hidden draft and blocked content', function () {
    foreach (['draft', 'hidden', 'removed'] as $status) {
        app(SavePost::class)->execute([...$this->data, 'status' => $status === 'draft' ? 'draft' : 'published', 'title' => 'Segredo '.$status], $this->user->id)->forceFill(['status' => $status])->save();
    }
    $this->get('/pesquisa?q=Segredo')->assertInertia(fn (Assert $p) => $p->has('results.data', 0));
    $this->get('/pesquisa?q=pergunta')->assertInertia(fn (Assert $p) => $p->has('results.data', 1));
    $this->other->blockedUsers()->attach($this->user);
    $this->actingAs($this->other)->get('/pesquisa?q=pergunta')->assertInertia(fn (Assert $p) => $p->has('results.data', 0));
});
test('nonsearchable profiles are excluded from search', function () {
    $this->user->update(['name' => 'Invisible Academic', 'searchable' => false]);
    $this->get('/pesquisa?q=Invisible&entity=users')->assertInertia(fn (Assert $p) => $p->has('results.data', 0));
});
test('suspended accounts cannot access write endpoints', function () {
    $this->user->forceFill(['suspended_until' => now()->addDay()])->save();
    $this->actingAs($this->user)->post('/publicacoes', $this->data)->assertForbidden();
});
test('admin can create community and normal user cannot', function () {
    $data = ['name' => 'Direito', 'description' => 'Discussões acadêmicas de direito.', 'academic_area_id' => $this->area->id, 'active' => true];
    $this->actingAs($this->other)->post('/admin/comunidades', $data)->assertForbidden();
    $this->user->forceFill(['role' => 'admin'])->save();
    $this->actingAs($this->user)->post('/admin/comunidades', $data)->assertRedirect();
    $this->assertDatabaseHas('communities', ['name' => 'Direito']);
});
test('notifications cannot be marked read by third parties', function () {
    Notification::swap(new ChannelManager(app()));
    $this->user->notifyNow(new ActivityNotification('Teste', '/agora'));
    $id = $this->user->notifications()->firstOrFail()->id;
    $this->actingAs($this->other)->post('/notificacoes/'.$id.'/ler')->assertNotFound();
    $this->actingAs($this->user)->post('/notificacoes/'.$id.'/ler')->assertRedirect();
});
test('account export and deletion require authenticated ownership', function () {
    $this->actingAs($this->user)->get('/configuracoes/exportar')->assertOk()->assertDownload('phronesis-dados.json');
    $this->delete('/configuracoes', ['password' => 'wrong'])->assertSessionHasErrors('password');
    $this->delete('/configuracoes', ['password' => 'password'])->assertRedirect('/');
    expect($this->user->fresh()->disabled)->toBeTrue();
    expect($this->user->fresh()->name)->toBe('Conta excluída');
});

test('malformed editor nodes fail validation without a server error', function () {
    $data = $this->data;
    $data['content'] = ['type' => 'doc', 'content' => [42]];
    $this->actingAs($this->user)->post('/publicacoes', $data)->assertSessionHasErrors('content');
});

test('publication authors do not leak private profile settings', function () {
    $this->user->update(['location' => 'Hidden location', 'show_location' => false]);
    $this->get('/publicacoes/'.$this->post->slug)->assertInertia(fn (Assert $p) => $p->missing('post.author.email')->missing('post.author.location')->missing('post.author.notifications_enabled'));
});

test('email change requires password and resets verification', function () {
    $this->actingAs($this->user)->post('/configuracoes/email', ['email' => 'new@example.test', 'password' => 'wrong'])->assertSessionHasErrors('password');
    $this->post('/configuracoes/email', ['email' => 'new@example.test', 'password' => 'password'])->assertRedirect();
    expect($this->user->fresh()->email)->toBe('new@example.test');
    expect($this->user->fresh()->email_verified_at)->toBeNull();
    Notification::assertSentTo($this->user, VerifyEmail::class);
});

test('same participant pair reuses a conversation', function () {
    $this->actingAs($this->user)->post('/conversas', ['user_id' => $this->other->id]);
    $this->actingAs($this->other)->post('/conversas', ['user_id' => $this->user->id]);
    expect(Conversation::count())->toBe(1);
    expect(DB::table('conversation_participants')->count())->toBe(2);
});

test('ISBN10 and ISBN13 identify the same catalog edition', function () {
    $data = ['title' => 'Obra para teste de ISBN', 'authors' => 'Autor demonstrativo', 'description' => 'Exemplar demonstrativo em bom estado.', 'price_cents' => 3500, 'condition' => 'good', 'city' => 'São Paulo', 'state' => 'SP', 'pickup' => true, 'shipping' => false, 'status' => 'active'];
    $this->actingAs($this->user)->post('/anuncios', $data + ['isbn' => '0306406152'])->assertRedirect();
    $this->actingAs($this->other)->post('/anuncios', $data + ['isbn' => '9780306406157'])->assertRedirect();
    expect(Book::count())->toBe(1);
    expect(BookEdition::count())->toBe(1);
    expect(BookListing::count())->toBe(2);
});

test('admin cannot remove own administrative access', function () {
    $this->user->forceFill(['role' => 'admin'])->save();
    $this->actingAs($this->user)->post('/admin/usuarios/'.$this->user->id, ['name' => 'Alice', 'role' => 'member', 'disabled' => false])->assertUnprocessable();
    expect($this->user->fresh()->role)->toBe('admin');
});

test('category hierarchy rejects a cycle', function () {
    $this->user->forceFill(['role' => 'admin'])->save();
    $this->actingAs($this->user)->post('/admin/categorias/'.$this->area->id, ['name' => 'Área circular', 'parent_id' => $this->area->id, 'icon' => 'book', 'sort_order' => 0, 'active' => true])->assertUnprocessable();
});
