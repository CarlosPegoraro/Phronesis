<?php

namespace App\Domains\Administration;

use App\Domains\Marketplace\Isbn;
use App\Http\Controllers\Controller;
use App\Models\AcademicArea;
use App\Models\Author;
use App\Models\Book;
use App\Models\BookEdition;
use App\Models\BookListing;
use App\Models\Community;
use App\Models\LegalDocument;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;

class AdminController extends Controller
{
    private const RESOURCES = [
        'usuarios' => [User::class, 'Usuários', ['name' => 'required|string|max:100', 'role' => 'required|in:member,moderator,admin', 'disabled' => 'boolean', 'suspended_until' => 'nullable|date', 'bio' => 'nullable|string|max:1500', 'institution' => 'nullable|string|max:200', 'course' => 'nullable|string|max:200', 'education' => 'nullable|string|max:250']],
        'categorias' => [AcademicArea::class, 'Áreas acadêmicas', ['name' => 'required|string|max:150', 'description' => 'nullable|string|max:3000', 'parent_id' => 'nullable|integer|exists:academic_areas,id', 'icon' => 'required|string|max:30', 'sort_order' => 'required|integer|min:0', 'active' => 'boolean']],
        'comunidades' => [Community::class, 'Comunidades', ['name' => 'required|string|max:150', 'description' => 'required|string|max:3000', 'academic_area_id' => 'required|integer|exists:academic_areas,id', 'rules' => 'nullable|string|max:10000', 'active' => 'boolean']],
        'publicacoes' => [Post::class, 'Publicações', ['title' => 'required|string|max:200', 'status' => 'required|in:draft,published,archived,hidden,removed']],
        'livros' => [Book::class, 'Livros', ['title' => 'required|string|max:250', 'description' => 'nullable|string|max:5000', 'academic_area_id' => 'nullable|integer|exists:academic_areas,id', 'language' => 'required|string|max:20']],
        'edicoes' => [BookEdition::class, 'Edições', ['book_id' => 'required|integer|exists:books,id', 'isbn' => 'nullable|string|max:13', 'publisher' => 'nullable|string|max:200', 'year' => 'nullable|integer|min:1000|max:2100', 'edition_number' => 'nullable|string|max:30', 'language' => 'required|string|max:20', 'pages' => 'nullable|integer|min:1']],
        'autores' => [Author::class, 'Autores', ['name' => 'required|string|max:200']],
        'anuncios' => [BookListing::class, 'Anúncios', ['status' => 'required|in:draft,active,reserved,sold,inactive,removed']],
        'tags' => [Tag::class, 'Tags', ['name' => 'required|string|max:30']],
        'paginas' => [LegalDocument::class, 'Páginas institucionais', ['title' => 'required|string|max:200', 'slug' => 'required|in:sobre,diretrizes,termos,privacidade,contato', 'version' => 'required|string|max:30', 'body' => 'required|string|max:30000', 'requires_review' => 'boolean']],
    ];

    public function dashboard(Request $r)
    {
        Gate::authorize('admin');
        $r->validate(['days' => 'nullable|integer|min:1|max:365']);
        $since = now()->subDays($r->integer('days', 30));

        return Inertia::render('Admin', ['metrics' => ['Usuários' => User::count(), 'E-mails verificados' => User::whereNotNull('email_verified_at')->count(), 'Ativos nos últimos 30 dias' => User::where('last_active_at', '>=', now()->subDays(30))->where('disabled', false)->count(), 'Novos cadastros no período' => User::where('created_at', '>=', $since)->count(), 'Comunidades' => Community::count(), 'Publicações' => Post::where('status', 'published')->count(), 'Notas de estudo' => Post::where('type', 'study_note')->where('status', 'published')->count(), 'Anúncios ativos' => BookListing::where('status', 'active')->count(), 'Vendidos' => BookListing::where('status', 'sold')->count(), 'Denúncias pendentes' => DB::table('reports')->whereIn('status', ['pending', 'under_review'])->count(), 'Ações de moderação' => DB::table('moderation_actions')->count()], 'days' => $r->integer('days', 30)]);
    }

    private function spec(string $resource): array
    {
        abort_unless(isset(self::RESOURCES[$resource]), 404);
        Gate::authorize('admin');

        return self::RESOURCES[$resource];
    }

    public function index(Request $r, string $resource)
    {
        if ($resource === 'auditoria') {
            Gate::authorize('admin');

            return Inertia::render('AdminResource', ['resource' => $resource, 'title' => 'Auditoria', 'rows' => DB::table('audit_logs')->latest()->paginate(30), 'fields' => []]);
        }
        if ($resource === 'configuracoes') {
            Gate::authorize('admin');

            return Inertia::render('AdminSettings', ['settings' => DB::table('settings')->pluck('value', 'key'), 'requests' => DB::table('community_requests')->latest()->paginate(20), 'moderators' => DB::table('community_moderators')->get(), 'communities' => Community::all(), 'users' => User::whereIn('role', ['moderator', 'admin'])->select('id', 'name')->get()]);
        }
        [$class,$title,$fields] = $this->spec($resource);

        $rows = $class::orderByDesc('id')->paginate(20);
        if ($resource === 'usuarios') {
            $rows->getCollection()->each(fn ($user) => $user->makeVisible(['email', 'disabled', 'suspended_until']));
        }

        return Inertia::render('AdminResource', ['resource' => $resource, 'title' => $title, 'rows' => $rows, 'fields' => array_keys($fields),
            'options' => ['academic_area_id' => AcademicArea::pluck('name', 'id'), 'parent_id' => AcademicArea::pluck('name', 'id'), 'book_id' => Book::pluck('title', 'id'), 'role' => ['member' => 'Membro', 'moderator' => 'Moderador', 'admin' => 'Administrador'], 'status' => $resource === 'anuncios' ? ['draft' => 'Rascunho', 'active' => 'Disponível', 'reserved' => 'Reservado', 'sold' => 'Vendido', 'inactive' => 'Inativo', 'removed' => 'Removido'] : ['draft' => 'Rascunho', 'published' => 'Publicado', 'archived' => 'Arquivado', 'hidden' => 'Oculto', 'removed' => 'Removido']], 'readOnlyCreate' => in_array($resource, ['usuarios', 'publicacoes', 'anuncios'])]);
    }

    public function save(Request $r, string $resource, ?int $id = null)
    {
        [$class,$title,$rules] = $this->spec($resource);
        abort_if(! $id && in_array($resource, ['usuarios', 'publicacoes', 'anuncios']), 422);
        $data = $r->validate($rules);
        $model = $id ? $class::findOrFail($id) : new $class;
        if ($resource === 'usuarios' && $model->id === $r->user()->id) {
            abort_if(($data['role'] ?? '') !== 'admin' || ($data['disabled'] ?? false), 422, 'Não é possível remover seu próprio acesso administrativo.');
        }
        if ($resource === 'categorias' && ! empty($data['parent_id'])) {
            $parent = AcademicArea::findOrFail($data['parent_id']);
            $depth = 1;
            while ($parent) {
                abort_if($parent->id === $model->id || ++$depth > 3, 422, 'Hierarquia cíclica ou superior a três níveis.');
                $parent = $parent->parent_id ? AcademicArea::find($parent->parent_id) : null;
            }
        }
        if ($resource === 'edicoes' && ! empty($data['isbn'])) {
            abort_unless(Isbn::valid($data['isbn']), 422, 'ISBN inválido.');
            $data['isbn'] = Isbn::canonical($data['isbn']);
            abort_if(BookEdition::where('isbn', $data['isbn'])->when($id, fn ($q) => $q->where('id', '!=', $id))->exists(), 422, 'ISBN já cadastrado.');
        }
        if (! $id && in_array($resource, ['categorias', 'comunidades', 'livros', 'tags'])) {
            $data['slug'] = Str::slug($data['name'] ?? $data['title']).'-'.Str::lower(Str::random(6));
        }
        DB::transaction(function () use ($r, $model, $data, $resource) {
            $model->forceFill($data)->save();
            DB::table('audit_logs')->insert(['user_id' => $r->user()->id, 'action' => 'admin.save', 'target_type' => $resource, 'target_id' => $model->id, 'created_at' => now(), 'updated_at' => now()]);
        });

        return back()->with('success', 'Registro salvo.');
    }

    public function destroy(Request $r, string $resource, int $id)
    {
        [$class] = $this->spec($resource);
        abort_unless(in_array($resource, ['categorias', 'comunidades', 'livros', 'edicoes', 'autores', 'tags']), 422, 'Este recurso deve ser arquivado ou desativado.');
        $model = $class::findOrFail($id);
        $inUse = match ($resource) {
            'categorias' => DB::table('academic_areas')->where('parent_id', $id)->exists() || Community::where('academic_area_id', $id)->exists() || Post::where('academic_area_id', $id)->exists() || Book::where('academic_area_id', $id)->exists(),
            'comunidades' => Post::where('community_id', $id)->exists() || $model->aliases()->exists() || $model->canonical_community_id !== null,
            'livros' => BookListing::where('book_id', $id)->exists() || Post::where('book_id', $id)->exists(),
            'edicoes' => BookListing::where('book_edition_id', $id)->exists(),
            'autores' => DB::table('book_authors')->where('author_id', $id)->exists(),
            'tags' => DB::table('post_tags')->where('tag_id', $id)->exists()
        };
        if ($inUse) {
            return back()->with('error', 'Este registro possui vínculos. Edite ou desative o registro para preservar o histórico.');
        }
        DB::transaction(function () use ($r, $model, $resource, $id) {
            $model->delete();
            DB::table('audit_logs')->insert(['user_id' => $r->user()->id, 'action' => 'admin.delete', 'target_type' => $resource, 'target_id' => $id, 'created_at' => now(), 'updated_at' => now()]);
        });

        return back()->with('success', 'Registro excluído.');
    }

    public function settings(Request $r)
    {
        Gate::authorize('admin');
        $data = $r->validate(['support_email' => 'required|email|max:200', 'community_request_id' => 'nullable|integer|exists:community_requests,id', 'request_status' => 'nullable|in:approved,rejected', 'community_id' => 'nullable|integer|exists:communities,id', 'moderator_id' => 'nullable|integer|exists:users,id', 'remove_moderator' => 'boolean']);
        DB::transaction(function () use ($r, $data) {
            DB::table('settings')->updateOrInsert(['key' => 'support_email'], ['value' => $data['support_email'], 'created_at' => now(), 'updated_at' => now()]);
            if (! empty($data['community_request_id'])) {
                DB::table('community_requests')->where('id', $data['community_request_id'])->update(['status' => $data['request_status'] ?? 'pending', 'updated_at' => now()]);
            }
            if (! empty($data['community_id']) && ! empty($data['moderator_id'])) {
                abort_unless(User::whereKey($data['moderator_id'])->whereIn('role', ['admin', 'moderator'])->exists(), 422);
                $community = Community::whereKey($data['community_id'])->whereNull('canonical_community_id')->lockForUpdate()->firstOrFail();
                if ($data['remove_moderator'] ?? false) {
                    $community->moderators()->detach($data['moderator_id']);
                } else {
                    $community->moderators()->syncWithoutDetaching([$data['moderator_id']]);
                }
            }
            DB::table('audit_logs')->insert(['user_id' => $r->user()->id, 'action' => 'admin.settings', 'target_type' => 'settings', 'created_at' => now(), 'updated_at' => now()]);
        });

        return back()->with('success', 'Configurações salvas.');
    }
}
