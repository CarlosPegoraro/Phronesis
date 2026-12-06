<?php

namespace App\Domains\Moderation;

use App\Http\Controllers\Controller;
use App\Models\BookListing;
use App\Models\Comment;
use App\Models\Message;
use App\Models\Post;
use App\Models\Report;
use App\Models\User;
use App\Notifications\ActivityNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class ReportController extends Controller
{
    public const TARGETS = ['user' => User::class, 'post' => Post::class, 'comment' => Comment::class, 'listing' => BookListing::class, 'message' => Message::class];

    public function store(Request $r)
    {
        $data = $r->validate(['target_type' => 'required|in:user,post,comment,listing,message', 'target_id' => 'required|integer', 'reason' => 'required|in:spam,harassment,discrimination,personal_attack,copyright,fraud,inappropriate,privacy,other', 'description' => 'nullable|string|max:3000']);
        $target = self::TARGETS[$data['target_type']]::findOrFail($data['target_id']);
        match ($data['target_type']) {
            'post' => $this->authorize('view', $target),
            'comment' => $this->authorize('view', $target->post),
            'listing' => $this->authorize('view', $target),
            'message' => $this->authorize('view', $target->conversation),
            default => abort_if($target->disabled || $r->user()->blocks($target), 404)
        };
        Report::create($data + ['user_id' => $r->user()->id]);

        return back()->with('success', 'Denúncia recebida. Sua identidade será preservada.');
    }

    public function index(Request $r)
    {
        abort_unless($r->user()->isAdmin() || $r->user()->role === 'moderator', 403);
        $q = Report::query();
        if (! $r->user()->isAdmin()) {
            $communityIds = DB::table('community_moderators')->where('user_id', $r->user()->id)->pluck('community_id');
            $postIds = Post::whereIn('community_id', $communityIds)->pluck('id');
            $commentIds = Comment::whereIn('post_id', $postIds)->pluck('id');
            $q->where(fn ($s) => $s->where(fn ($a) => $a->where('target_type', 'post')->whereIn('target_id', $postIds))->orWhere(fn ($a) => $a->where('target_type', 'comment')->whereIn('target_id', $commentIds)));
        }
        $reports = $q->latest()->paginate(20);
        $reports->getCollection()->transform(function ($report) {
            $target = self::TARGETS[$report->target_type]::find($report->target_id);
            if ($report->target_type === 'message') {
                DB::table('audit_logs')->insert(['user_id' => auth()->id(), 'action' => 'report.message.view', 'target_type' => 'message', 'target_id' => $report->target_id, 'metadata' => json_encode(['report_id' => $report->id]), 'created_at' => now(), 'updated_at' => now()]);
            }
            $report->setAttribute('target_preview', $target ? ($target->title ?? $target->body ?? $target->description ?? $target->name ?? 'Conteúdo indisponível') : 'Conteúdo indisponível');

            return $report;
        });

        return Inertia::render('Reports', ['reports' => $reports]);
    }

    public function decide(Request $r, Report $report)
    {
        $data = $r->validate(['action' => 'required|in:review,dismiss,hide,restore,warn,suspend', 'reason' => 'required|string|min:10|max:3000']);
        $target = self::TARGETS[$report->target_type]::findOrFail($report->target_id);
        if (! $r->user()->isAdmin()) {
            $post = match ($report->target_type) {
                'post' => $target,'comment' => $target->post,default => null
            };
            abort_unless($post && $r->user()->can('moderate', $post), 403);
            abort_if($data['action'] === 'suspend', 403);
        }
        DB::transaction(function () use ($r, $report, $target, $data) {
            $report = Report::whereKey($report->id)->lockForUpdate()->firstOrFail();
            $action = $data['action'];
            if (in_array($action, ['hide', 'restore'])) {
                abort_unless(in_array($report->target_type, ['post', 'comment', 'listing']), 422, 'Esta ação não se aplica ao tipo de conteúdo.');
                $target->forceFill(['status' => $action === 'hide' ? ($report->target_type === 'listing' ? 'removed' : 'hidden') : ($report->target_type === 'listing' ? 'active' : 'published')])->save();
            }
            $owner = match ($report->target_type) {
                'user' => $target,default => User::find($target->user_id)
            };
            if ($action === 'suspend') {
                abort_if($owner?->isAdmin(), 422, 'Não é possível suspender um administrador por este fluxo.');
                $owner?->forceFill(['suspended_until' => now()->addDays(7)])->save();
            }
            if (in_array($action, ['warn', 'suspend', 'hide'])) {
                $owner?->notify(new ActivityNotification('Aviso de moderação: '.$data['reason'], '/notificacoes'));
            }
            $report->update(['status' => match ($action) {
                'review' => 'under_review','dismiss' => 'dismissed',default => 'resolved'
            }, 'decision' => $data['reason']]);
            DB::table('moderation_actions')->insert(['report_id' => $report->id, 'user_id' => $r->user()->id, 'action' => $action, 'reason' => $data['reason'], 'created_at' => now(), 'updated_at' => now()]);
            DB::table('audit_logs')->insert(['user_id' => $r->user()->id, 'action' => 'report.'.$action, 'target_type' => $report->target_type, 'target_id' => $report->target_id, 'metadata' => json_encode(['report_id' => $report->id]), 'created_at' => now(), 'updated_at' => now()]);
            User::find($report->user_id)?->notify(new ActivityNotification('Sua denúncia recebeu uma atualização.', '/notificacoes'));
        });

        return back()->with('success', 'Decisão registrada na auditoria.');
    }
}
