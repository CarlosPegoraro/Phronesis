<?php

namespace App\Domains\Marketplace;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListingRequest;
use App\Models\AcademicArea;
use App\Models\Author;
use App\Models\Book;
use App\Models\BookEdition;
use App\Models\BookListing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;

class ListingController extends Controller
{
    public function index(Request $r)
    {
        $q = BookListing::available()->with(['book.authors', 'seller', 'images'])->whereHas('seller', fn ($q) => $q->where('disabled', false));
        if ($r->user()) {
            $q->whereNotIn('user_id', $r->user()->blockedIds());
        }
        if ($r->filled('q')) {
            $term = '%'.mb_strtolower(mb_substr($r->string('q'), 0, 100)).'%';
            $q->whereHas('book', fn ($q) => $q->whereRaw('lower(title) like ?', [$term])->orWhereHas('authors', fn ($q) => $q->whereRaw('lower(name) like ?', [$term])));
        }
        if ($r->filled('area')) {
            $q->whereHas('book', fn ($q) => $q->where('academic_area_id', $r->integer('area')));
        }
        if (in_array($r->query('condition'), ['new', 'like_new', 'good', 'fair'])) {
            $q->where('condition', $r->query('condition'));
        }
        if ($r->filled('city')) {
            $q->whereRaw('lower(city) like ?', ['%'.mb_strtolower(mb_substr($r->string('city'), 0, 100)).'%']);
        }
        if ($r->filled('max_price')) {
            $q->where('price_cents', '<=', max(0, $r->integer('max_price') * 100));
        }

        return Inertia::render('Marketplace', ['listings' => $q->latest()->paginate(12)->withQueryString(), 'areas' => AcademicArea::all(), 'filters' => $r->only('q', 'area', 'condition', 'city', 'max_price')]);
    }

    public function mine(Request $r)
    {
        return Inertia::render('Marketplace', ['listings' => BookListing::where('user_id', $r->user()->id)->with(['book.authors', 'seller', 'images'])->latest()->paginate(12), 'areas' => AcademicArea::all(), 'filters' => [], 'mine' => true]);
    }

    private function editor(?BookListing $listing = null)
    {
        return Inertia::render('ListingEditor', ['listing' => $listing?->load('book.authors', 'edition', 'images'), 'books' => Book::with('authors', 'editions')->orderBy('title')->get(), 'areas' => AcademicArea::all()]);
    }

    public function create()
    {
        return $this->editor();
    }

    public function edit(BookListing $listing)
    {
        $this->authorize('update', $listing);

        return $this->editor($listing);
    }

    public function store(ListingRequest $r)
    {
        $listing = $this->save($r);

        return redirect('/sebo/anuncios/'.$listing->slug)->with('success', 'Anúncio salvo.');
    }

    public function update(ListingRequest $r, BookListing $listing)
    {
        $this->authorize('update', $listing);
        abort_if($listing->status === 'removed', 403);
        $this->save($r, $listing);

        return redirect('/sebo/anuncios/'.$listing->slug)->with('success', 'Anúncio atualizado.');
    }

    private function save(ListingRequest $r, ?BookListing $listing = null): BookListing
    {
        return DB::transaction(function () use ($r, $listing) {
            $data = $r->validated();
            $bookId = $data['book_id'] ?? null;
            $editionId = $data['book_edition_id'] ?? null;
            if (! $bookId) {
                $existing = ! empty($data['isbn']) ? BookEdition::where('isbn', Isbn::canonical($data['isbn']))->first() : null;
                if ($existing) {
                    $bookId = $existing->book_id;
                    $editionId = $existing->id;
                } else {
                    $book = Book::create(['title' => $data['title'], 'slug' => Str::slug($data['title']).'-'.Str::random(8), 'academic_area_id' => $data['academic_area_id'] ?? null]);
                    $bookId = $book->id;
                    foreach (array_filter(array_map('trim', explode(';', $data['authors']))) as $name) {
                        $author = Author::firstOrCreate(['name' => $name]);
                        $book->authors()->syncWithoutDetaching([$author->id]);
                    }
                    $edition = BookEdition::create(['book_id' => $bookId, 'isbn' => ! empty($data['isbn']) ? Isbn::canonical($data['isbn']) : null, 'publisher' => $data['publisher'] ?? null, 'year' => $data['year'] ?? null]);
                    $editionId = $edition->id;
                }
            }
            if ($editionId) {
                abort_unless(BookEdition::whereKey($editionId)->where('book_id', $bookId)->exists(), 422, 'Edição incompatível com o livro.');
            }
            $values = collect($data)->only(['description', 'price_cents', 'condition', 'city', 'state', 'pickup', 'shipping', 'status'])->all() + ['book_id' => $bookId, 'book_edition_id' => $editionId];
            if ($listing) {
                $listing->update($values);
            } else {
                $listing = BookListing::create($values + ['user_id' => $r->user()->id, 'slug' => Str::slug(Book::findOrFail($bookId)->title).'-'.Str::random(8)]);
            }
            foreach ($r->file('images', []) as $image) {
                abort_if($listing->images()->count() >= 6, 422, 'Limite de seis fotos.');
                $listing->images()->create(['path' => $image->store('listings', 'public')]);
            }

            return $listing;
        });
    }

    public function show(Request $r, BookListing $listing)
    {
        $this->authorize('view', $listing);

        return Inertia::render('Listing', ['listing' => $listing->load(['book.authors', 'seller', 'edition', 'images']), 'canEdit' => $r->user()?->can('update', $listing) ?? false]);
    }

    public function status(Request $r, BookListing $listing)
    {
        $this->authorize('update', $listing);
        abort_if($listing->status === 'removed', 403);
        $listing->update($r->validate(['status' => 'required|in:active,reserved,sold,inactive']));

        return back()->with('success', 'Disponibilidade atualizada.');
    }

    public function book(Request $r, Book $book)
    {
        return Inertia::render('Book', ['book' => $book->load('authors', 'editions'), 'listings' => $book->listings()->where('status', 'active')->when($r->user(), fn ($q) => $q->whereNotIn('user_id', $r->user()->blockedIds()))->with('book.authors', 'seller', 'images')->paginate(12), 'posts' => $book->posts()->publiclyVisible()->unblocked($r->user())->with('author', 'community', 'tags')->withCount('comments', 'reactions')->latest()->paginate(10)]);
    }
}
