<?php

namespace App\Http\Controllers;

use App\Models\BookListing;
use App\Models\Community;
use App\Models\LegalDocument;
use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class PublicController extends Controller
{
    public function home(Request $r)
    {
        return Inertia::render('Landing', ['communities' => Community::where('active', true)->with('area')->withCount('members')->limit(4)->get(), 'posts' => Post::publiclyVisible()->unblocked($r->user())->where('type', 'discussion')->with('author', 'community', 'tags')->withCount('comments', 'reactions')->latest()->limit(3)->get(), 'notes' => Post::publiclyVisible()->unblocked($r->user())->where('type', 'study_note')->with('author', 'community', 'tags')->withCount('comments', 'reactions')->latest()->limit(3)->get(), 'listings' => BookListing::available()->with('book.authors', 'seller', 'images')->when($r->user(), fn ($q) => $q->whereNotIn('user_id', $r->user()->blockedIds()))->latest()->limit(4)->get()]);
    }

    public function page(string $slug)
    {
        return Inertia::render('Institutional', ['document' => LegalDocument::where('slug', $slug)->firstOrFail(), 'supportEmail' => $slug === 'contato' ? DB::table('settings')->where('key', 'support_email')->value('value') : null]);
    }

    public function sitemap()
    {
        $urls = [url('/'), url('/comunidades'), url('/estudos'), url('/sebo')];
        foreach (LegalDocument::all() as $page) {
            $urls[] = url('/'.$page->slug);
        }
        foreach (Community::where('active', true)->cursor() as $community) {
            $urls[] = url('/comunidades/'.$community->slug);
        }
        foreach (Post::publiclyVisible()->cursor() as $post) {
            $urls[] = url('/publicacoes/'.$post->slug);
        }
        foreach (BookListing::available()->cursor() as $listing) {
            $urls[] = url('/sebo/anuncios/'.$listing->slug);
        }
        $xml = '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($urls as $url) {
            $xml .= '<url><loc>'.htmlspecialchars($url, ENT_XML1).'</loc></url>';
        }

        return response($xml.'</urlset>', 200, ['Content-Type' => 'application/xml']);
    }
}
