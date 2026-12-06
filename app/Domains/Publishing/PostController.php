<?php

namespace App\Domains\Publishing;

use App\Domains\Community\CommunitySuggestions;
use App\Http\Controllers\Controller;
use App\Http\Requests\PostRequest;
use App\Models\AcademicArea;
use App\Models\Book;
use App\Models\BookListing;
use App\Models\Comment;
use App\Models\Community;
use App\Models\Post;
use App\Models\PostAttachment;
use App\Models\User;
use App\Notifications\ActivityNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class PostController extends Controller
{
    private function listingQuery(Request $r)
    {
        return Post::publiclyVisible()->unblocked($r->user())->with(['author', 'community', 'tags'])->withCount(['comments', 'reactions']);
    }

    public function feed(Request $r)
    {
        $mode = $r->query('feed', 'recent');
        $q = $this->listingQuery($r);
        if ($mode === 'mine') {
            $q->where(fn ($q) => $q->whereIn('community_id', $r->user()->communities()->select('communities.id'))->orWhereIn('user_id', $r->user()->following()->select('users.id'))->orWhere('user_id', $r->user()->id));
        }
        if ($mode === 'featured') {
            $q->orderByRaw('(2 * (select count(*) from post_reactions where post_reactions.post_id = posts.id) + (select count(*) from comments where comments.post_id = posts.id and comments.status = ?)) desc', ['published']);
        }

        return Inertia::render('Agora', ['posts' => $q->latest()->paginate(12)->withQueryString(), 'feed' => $mode, 'suggestions' => app(CommunitySuggestions::class)->forUser($r->user(), limit: 5), 'recentNotes' => $this->listingQuery($r)->where('type', 'study_note')->latest()->limit(3)->get(), 'recentListings' => BookListing::available()->with('book.authors')->latest()->limit(3)->get()]);
    }

    public function studies(Request $r)
    {
        return Inertia::render('PostList', ['title' => 'Estudos e referências', 'posts' => $this->listingQuery($r)->whereIn('type', ['study_note', 'review', 'reference_share'])->latest()->paginate(12)->withQueryString()]);
    }

    public function mine(Request $r)
    {
        return Inertia::render('PostList', ['title' => 'Minhas publicações', 'posts' => Post::where('user_id', $r->user()->id)->with(['author', 'community', 'tags'])->withCount(['comments', 'reactions'])->latest()->paginate(12)]);
    }

    public function saved(Request $r)
    {
        return Inertia::render('PostList', ['title' => 'Itens salvos', 'posts' => $this->listingQuery($r)->whereHas('bookmarks', fn ($q) => $q->where('users.id', $r->user()->id))->latest()->paginate(12)]);
    }

    public function create(Request $r)
    {
        return $this->editor($r);
    }

    public function edit(Request $r, Post $post)
    {
        $this->authorize('update', $post);

        return $this->editor($r, $post);
    }

    private function editor(Request $r, ?Post $post = null)
    {
        return Inertia::render('PostEditor', ['post' => $post?->load('references', 'tags', 'attachments'), 'areas' => AcademicArea::where('active', true)->get(), 'communities' => Community::where('active', true)->get(), 'books' => Book::orderBy('title')->limit(200)->get()]);
    }

    public function store(PostRequest $r, SavePost $save)
    {
        $post = $save->execute($r->validated(), $r->user()->id);

        return redirect('/publicacoes/'.$post->slug)->with('success', 'Publicação salva.');
    }

    public function update(PostRequest $r, Post $post, SavePost $save)
    {
        $this->authorize('update', $post);
        $save->execute($r->validated(), $r->user()->id, $post);

        return redirect('/publicacoes/'.$post->slug)->with('success', 'Publicação atualizada.');
    }

    public function show(Request $r, Post $post)
    {
        $this->authorize('view', $post);
        $comments = $post->comments()->where('status', 'published')->when($r->user(), fn ($q) => $q->whereNotIn('user_id', $r->user()->blockedIds()))->with('author')->withCount('reactions')->oldest()->paginate(30);

        return Inertia::render('Post', ['post' => $post->load(['author', 'community', 'area', 'tags', 'references', 'attachments'])->loadCount(['comments', 'reactions']), 'comments' => $comments, 'canModerate' => $r->user()?->can('moderate', $post) ?? false, 'canEdit' => $r->user()?->can('update', $post) ?? false, 'useful' => $r->user() ? $post->reactions()->where('users.id', $r->user()->id)->exists() : false, 'saved' => $r->user() ? $post->bookmarks()->where('users.id', $r->user()->id)->exists() : false]);
    }

    public function react(Request $r, Post $post)
    {
        $this->authorize('view', $post);
        abort_unless($post->status === 'published', 422);
        $result = DB::transaction(function () use ($post, $r) {
            Post::whereKey($post->id)->lockForUpdate()->firstOrFail();

            return $post->reactions()->toggle($r->user()->id);
        });
        if (count($result['attached']) && $post->user_id !== $r->user()->id) {
            $post->author->notify(new ActivityNotification('Sua publicação recebeu uma contribuição útil.', '/publicacoes/'.$post->slug));
        }

        return back();
    }

    public function bookmark(Request $r, Post $post)
    {
        $this->authorize('view', $post);
        DB::transaction(function () use ($post, $r) {
            Post::whereKey($post->id)->lockForUpdate()->firstOrFail();

            return $post->bookmarks()->toggle($r->user()->id);
        });

        return back();
    }

    public function comment(Request $r, Post $post)
    {
        $this->authorize('view', $post);
        abort_unless($post->status === 'published', 422);
        $data = $r->validate(['body' => 'required|string|min:2|max:10000', 'parent_id' => 'nullable|integer']);
        if (! empty($data['parent_id'])) {
            abort_unless($post->comments()->where('id', $data['parent_id'])->where('status', 'published')->exists(), 422);
        }
        $comment = $post->comments()->create([...$data, 'user_id' => $r->user()->id]);
        $recipients = collect([$post->user_id]);
        if ($comment->parent_id) {
            $recipients->push(Comment::findOrFail($comment->parent_id)->user_id);
        }
        foreach ($recipients->unique()->reject(fn ($id) => $id === $r->user()->id) as $id) {
            $user = User::find($id);
            if ($user && ! $r->user()->blocks($user)) {
                $user->notify(new ActivityNotification('Uma nova contribuição na conversa.', '/publicacoes/'.$post->slug));
            }
        }

        return back()->with('success', 'Comentário publicado.');
    }

    public function editComment(Request $r, Comment $comment)
    {
        abort_unless($comment->user_id === $r->user()->id && $comment->status === 'published', 403);
        $this->authorize('view', $comment->post);
        $comment->update($r->validate(['body' => 'required|string|min:2|max:10000']));

        return back();
    }

    public function accept(Request $r, Comment $comment)
    {
        $post = $comment->post;
        $this->authorize('update', $post);
        abort_unless($post->type === 'discussion' && $comment->status === 'published', 422);
        DB::transaction(function () use ($post, $comment) {
            Post::whereKey($post->id)->lockForUpdate()->firstOrFail();
            $post->comments()->update(['accepted' => false]);
            $comment->forceFill(['accepted' => true])->save();
        });
        if ($comment->user_id !== $r->user()->id) {
            $comment->author->notify(new ActivityNotification('Sua resposta foi aceita pelo autor. Isso não representa validação científica.', '/publicacoes/'.$post->slug));
        }

        return back();
    }

    public function reactComment(Request $r, Comment $comment)
    {
        $this->authorize('view', $comment->post);
        abort_unless($comment->status === 'published', 404);
        $comment->reactions()->toggle($r->user()->id);

        return back();
    }

    public function pin(Request $r, Post $post)
    {
        $this->authorize('moderate', $post);
        DB::transaction(function () use ($post, $r) {
            $post->forceFill(['pinned' => ! $post->pinned])->save();
            DB::table('audit_logs')->insert(['user_id' => $r->user()->id, 'action' => 'post.pin', 'target_type' => 'post', 'target_id' => $post->id, 'created_at' => now(), 'updated_at' => now()]);
        });

        return back();
    }

    public function upload(Request $r, Post $post)
    {
        $this->authorize('update', $post);
        $r->validate(['file' => 'required|file|mimes:pdf,txt,jpg,jpeg,png,webp|max:'.config('platform.upload_max_kb')]);
        abort_if($post->attachments()->count() >= 10, 422, 'Limite de 10 anexos por publicação.');
        $file = $r->file('file');
        $path = $file->store('attachments', 'local');
        $post->attachments()->create(['path' => $path, 'name' => basename($file->getClientOriginalName()), 'mime' => $file->getMimeType(), 'size' => $file->getSize()]);

        return back()->with('success', 'Arquivo anexado.');
    }

    public function attachment(Request $r, PostAttachment $attachment)
    {
        $this->authorize('view', $attachment->post);

        if ($r->boolean('inline') && in_array($attachment->mime, ['image/jpeg', 'image/png', 'image/webp'])) {
            return response()->file(Storage::disk('local')->path($attachment->path), ['Content-Type' => $attachment->mime, 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
        }

        return Storage::disk('local')->download($attachment->path, $attachment->name, ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }
}
