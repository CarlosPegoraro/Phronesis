<?php

namespace App\Domains\Search;

use App\Http\Controllers\Controller;
use App\Models\AcademicArea;
use App\Models\Book;
use App\Models\BookListing;
use App\Models\Community;
use App\Models\Post;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class SearchController extends Controller
{
    public function __invoke(Request $r)
    {
        $r->validate(['q' => 'nullable|string|max:100', 'entity' => 'nullable|in:posts,communities,users,books,listings', 'area' => 'nullable|integer|exists:academic_areas,id', 'sort' => 'nullable|in:recent,title']);
        $q = trim((string) $r->query('q', ''));
        $term = '%'.mb_strtolower(str_replace(['%', '_'], ['\%', '\_'], $q)).'%';
        $entity = $r->query('entity', 'posts');
        $results = null;
        if ($q !== '') {
            $query = match ($entity) {
                'communities' => Community::where('active', true)->whereRaw('lower(name) like ?', [$term]),
                'users' => User::where('searchable', true)->where('disabled', false)->where(fn ($s) => $s->whereRaw('lower(name) like ?', [$term])->orWhereRaw('lower(username) like ?', [$term]))->select('id', 'name', 'username', 'bio'),
                'books' => Book::with('authors')->where(fn ($s) => $s->whereRaw('lower(title) like ?', [$term])->orWhereHas('authors', fn ($a) => $a->whereRaw('lower(name) like ?', [$term]))),
                'listings' => BookListing::available()->whereHas('seller', fn ($s) => $s->where('disabled', false))->whereHas('book', fn ($s) => $s->whereRaw('lower(title) like ?', [$term]))->with('book.authors'),
                default => Post::publiclyVisible()->unblocked($r->user())->where(fn ($s) => $s->whereRaw('lower(title) like ?', [$term])->orWhereRaw('lower(search_text) like ?', [$term])->when(DB::getDriverName() === 'pgsql', fn ($s) => $s->orWhereRaw("to_tsvector('portuguese', title || ' ' || search_text) @@ plainto_tsquery('portuguese', ?)", [$q])))->with('author', 'community', 'tags')->withCount('comments', 'reactions')
            };
            if ($r->user() && in_array($entity, ['users', 'listings'])) {
                $query->whereNotIn($entity === 'users' ? 'id' : 'user_id', $r->user()->blockedIds());
            }
            if ($r->filled('area')) {
                if (in_array($entity, ['posts', 'books', 'communities'])) {
                    $query->where('academic_area_id', $r->integer('area'));
                } elseif ($entity === 'listings') {
                    $query->whereHas('book', fn ($s) => $s->where('academic_area_id', $r->integer('area')));
                } elseif ($entity === 'users') {
                    $query->whereHas('interests', fn ($s) => $s->where('academic_areas.id', $r->integer('area')));
                }
            }
            if ($r->query('sort') === 'title') {
                if ($entity === 'listings') {
                    $query->orderBy(Book::select('title')->whereColumn('books.id', 'book_listings.book_id'));
                } else {
                    $query->orderBy(in_array($entity, ['users', 'communities']) ? 'name' : 'title');
                }
            }
            $results = $query->orderByDesc('id')->paginate(15)->withQueryString();
        }

        return Inertia::render('Search', ['q' => $q, 'entity' => $entity, 'results' => $results, 'areas' => AcademicArea::all(), 'area' => $r->query('area', ''), 'sort' => $r->query('sort', 'recent')]);
    }
}
