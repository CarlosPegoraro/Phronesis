<?php

use App\Domains\Administration\AdminController;
use App\Domains\Community\CommunityController;
use App\Domains\Community\CommunityManagementController;
use App\Domains\Identity\AuthController;
use App\Domains\Identity\ProfileController;
use App\Domains\Marketplace\ListingController;
use App\Domains\Messaging\MessageController;
use App\Domains\Moderation\ReportController;
use App\Domains\Publishing\PostController;
use App\Domains\Search\SearchController;
use App\Http\Controllers\PublicController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicController::class, 'home'])->name('home');
Route::get('/sitemap.xml', [PublicController::class, 'sitemap'])->name('sitemap');
foreach (['sobre', 'diretrizes', 'termos', 'privacidade', 'contato'] as $slug) {
    Route::get('/'.$slug, [PublicController::class, 'page'])->defaults('slug', $slug)->name('pages.'.['sobre' => 'about', 'diretrizes' => 'guidelines', 'termos' => 'terms', 'privacidade' => 'privacy', 'contato' => 'contact'][$slug]);
}
Route::get('/comunidades', [CommunityController::class, 'index'])->name('communities.index');
Route::get('/comunidades/{community:slug}', [CommunityController::class, 'show'])->name('communities.show');
Route::get('/estudos', [PostController::class, 'studies'])->name('studies.index');
Route::get('/sebo', [ListingController::class, 'index'])->name('listings.index');
Route::get('/sebo/anuncios/{listing:slug}', [ListingController::class, 'show'])->name('listings.show');
Route::get('/livros/{book:slug}', [ListingController::class, 'book'])->name('books.show');
Route::get('/perfil/{user:username}', [ProfileController::class, 'show'])->name('profiles.show');
Route::get('/pesquisa', SearchController::class)->name('search');
Route::get('/anexos/{attachment}', [PostController::class, 'attachment'])->name('attachments.show');
Route::middleware('guest')->group(function () {
    foreach (['entrar' => 'login', 'cadastro' => 'register', 'recuperar-senha' => 'forgot'] as $url => $mode) {
        Route::get('/'.$url, [AuthController::class, 'page'])->defaults('mode', $mode)->name(match ($mode) {
            'login' => 'login','register' => 'register',default => 'password.request'
        });
    }
    Route::post('/entrar', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.store');
    Route::post('/cadastro', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('register.store');
    Route::post('/recuperar-senha', [AuthController::class, 'forgot'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/redefinir-senha/{token}', [AuthController::class, 'page'])->defaults('mode', 'reset')->name('password.reset');
    Route::post('/redefinir-senha', [AuthController::class, 'reset'])->middleware('throttle:5,1')->name('password.update');
});
Route::middleware('auth')->group(function () {
    Route::post('/sair', [AuthController::class, 'logout'])->name('logout');
    Route::get('/email/verificar', [AuthController::class, 'page'])->defaults('mode', 'verify')->name('verification.notice');
    Route::get('/email/verificar/{id}/{hash}', [AuthController::class, 'verify'])->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/reenviar', [AuthController::class, 'resend'])->middleware('throttle:1,1')->name('verification.send');
    Route::get('/agora', [PostController::class, 'feed'])->name('agora');
    Route::get('/onboarding', [ProfileController::class, 'edit'])->name('onboarding');
    Route::get('/descobrir-comunidades', [CommunityController::class, 'discover'])->name('communities.discover');
    Route::get('/comunidades/{community}/gestao', [CommunityManagementController::class, 'edit'])->name('communities.manage');
    Route::put('/comunidades/{community}/gestao', [CommunityManagementController::class, 'update'])->middleware('verified')->name('communities.manage.update');
    Route::get('/comunidades/{community}/moderadores/candidatos', [CommunityManagementController::class, 'candidates'])->name('communities.moderators.candidates');
    Route::post('/comunidades/{community}/moderadores', [CommunityManagementController::class, 'moderator'])->middleware('verified')->name('communities.moderators.update');
    Route::get('/admin/revisao-comunidades', [CommunityManagementController::class, 'catalog'])->name('communities.catalog');
    Route::post('/admin/revisao-comunidades/reunir', [CommunityManagementController::class, 'merge'])->middleware('verified')->name('communities.catalog.merge');
    Route::post('/admin/revisao-comunidades/{community}/area', [CommunityManagementController::class, 'area'])->middleware('verified')->name('communities.catalog.area');
    Route::get('/configuracoes', [ProfileController::class, 'edit'])->name('settings.edit');
    Route::post('/configuracoes', [ProfileController::class, 'update'])->name('settings.update');
    Route::post('/configuracoes/email', [ProfileController::class, 'email'])->middleware('throttle:3,60')->name('settings.email');
    Route::post('/configuracoes/senha', [ProfileController::class, 'password'])->name('settings.password');
    Route::post('/configuracoes/sessoes', [ProfileController::class, 'revoke'])->name('settings.sessions');
    Route::get('/configuracoes/exportar', [ProfileController::class, 'export'])->middleware('throttle:2,1')->name('settings.export');
    Route::delete('/configuracoes', [ProfileController::class, 'destroy'])->name('settings.destroy');
    Route::post('/usuarios/{user}/bloquear', [ProfileController::class, 'block'])->name('users.block');
    Route::delete('/usuarios/{user}/bloquear', [ProfileController::class, 'unblock'])->name('users.unblock');
    Route::post('/usuarios/{user}/acompanhar', [ProfileController::class, 'follow'])->middleware('throttle:writing')->name('users.follow');
    Route::post('/comunidades/{community}/ingressar', [CommunityController::class, 'join'])->name('communities.join');
    Route::delete('/comunidades/{community}/ingressar', [CommunityController::class, 'leave'])->name('communities.leave');
    Route::post('/solicitar-comunidade', [CommunityController::class, 'request'])->middleware('throttle:5,60')->name('communities.request');
    Route::get('/minhas-publicacoes', [PostController::class, 'mine'])->name('posts.mine');
    Route::get('/salvos', [PostController::class, 'saved'])->name('posts.saved');
    Route::get('/meus-anuncios', [ListingController::class, 'mine'])->name('listings.mine');
    Route::get('/notificacoes', [MessageController::class, 'notifications'])->name('notifications.index');
    Route::post('/notificacoes/ler-todas', [MessageController::class, 'readAll'])->name('notifications.readAll');
    Route::post('/notificacoes/{id}/ler', [MessageController::class, 'read'])->name('notifications.read');
    Route::get('/mensagens', [MessageController::class, 'index'])->name('messages.index');
    Route::get('/mensagens/{conversation}', [MessageController::class, 'index'])->name('messages.show');
    Route::middleware(['verified', 'throttle:writing'])->group(function () {
        Route::get('/publicacoes/criar', [PostController::class, 'create'])->name('posts.create');
        Route::post('/publicacoes', [PostController::class, 'store'])->name('posts.store');
        Route::get('/publicacoes/{post}/editar', [PostController::class, 'edit'])->name('posts.edit');
        Route::put('/publicacoes/{post}', [PostController::class, 'update'])->name('posts.update');
        Route::post('/publicacoes/{post}/util', [PostController::class, 'react'])->name('posts.react');
        Route::post('/publicacoes/{post}/salvar', [PostController::class, 'bookmark'])->name('posts.bookmark');
        Route::post('/publicacoes/{post}/comentarios', [PostController::class, 'comment'])->name('comments.store');
        Route::put('/comentarios/{comment}', [PostController::class, 'editComment'])->name('comments.update');
        Route::post('/comentarios/{comment}/aceitar', [PostController::class, 'accept'])->name('comments.accept');
        Route::post('/comentarios/{comment}/util', [PostController::class, 'reactComment'])->name('comments.react');
        Route::post('/publicacoes/{post}/fixar', [PostController::class, 'pin'])->name('posts.pin');
        Route::post('/publicacoes/{post}/anexos', [PostController::class, 'upload'])->name('attachments.store');
        Route::get('/anuncios/criar', [ListingController::class, 'create'])->name('listings.create');
        Route::post('/anuncios', [ListingController::class, 'store'])->name('listings.store');
        Route::get('/anuncios/{listing}/editar', [ListingController::class, 'edit'])->name('listings.edit');
        Route::post('/anuncios/{listing}', [ListingController::class, 'update'])->name('listings.update');
        Route::post('/anuncios/{listing}/status', [ListingController::class, 'status'])->name('listings.status');
    });
    Route::post('/conversas', [MessageController::class, 'start'])->middleware(['verified', 'throttle:messages'])->name('conversations.store');
    Route::post('/mensagens/{conversation}', [MessageController::class, 'send'])->middleware(['verified', 'throttle:messages'])->name('messages.store');
    Route::post('/denuncias', [ReportController::class, 'store'])->middleware(['verified', 'throttle:reports'])->name('reports.store');
    Route::get('/admin/denuncias', [ReportController::class, 'index'])->name('admin.reports');
    Route::post('/admin/denuncias/{report}', [ReportController::class, 'decide'])->name('admin.reports.decide');
    Route::get('/admin', [AdminController::class, 'dashboard'])->name('admin.dashboard');
    Route::post('/admin/configuracoes', [AdminController::class, 'settings'])->name('admin.settings');
    Route::delete('/admin/{resource}/{id}', [AdminController::class, 'destroy'])->name('admin.resources.destroy');
    Route::get('/admin/{resource}', [AdminController::class, 'index'])->name('admin.resources.index');
    Route::post('/admin/{resource}/{id?}', [AdminController::class, 'save'])->name('admin.resources.save');
});
// Placed after /criar so public slugs never intercept the authenticated composer.
Route::get('/publicacoes/{post:slug}', [PostController::class, 'show'])->name('posts.show');
