<?php

namespace App\Domains\Messaging;

use App\Http\Controllers\Controller;
use App\Models\BookListing;
use App\Models\Conversation;
use App\Models\User;
use App\Notifications\ActivityNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class MessageController extends Controller
{
    public function start(Request $r)
    {
        $data = $r->validate(['user_id' => 'required|integer|exists:users,id', 'book_listing_id' => 'nullable|integer|exists:book_listings,id']);
        $other = User::findOrFail($data['user_id']);
        abort_if($other->id === $r->user()->id || $other->disabled || $r->user()->blocks($other), 403);
        if (! empty($data['book_listing_id'])) {
            $listing = BookListing::findOrFail($data['book_listing_id']);
            $this->authorize('view', $listing);
            abort_unless($listing->user_id === $other->id && in_array($listing->status, ['active', 'reserved']), 422);
        }
        $pair = [$other->id, $r->user()->id];
        sort($pair);
        $key = implode(':', $pair).':'.($data['book_listing_id'] ?? 0);
        $conversation = DB::transaction(function () use ($key, $data, $pair) {
            $c = Conversation::firstOrCreate(['pair_key' => $key], ['book_listing_id' => $data['book_listing_id'] ?? null]);
            $c->participants()->syncWithoutDetaching($pair);

            return $c;
        });

        return redirect('/mensagens/'.$conversation->id);
    }

    public function index(Request $r, ?Conversation $conversation = null)
    {
        if ($conversation) {
            $this->authorize('view', $conversation);
        }
        $conversations = Conversation::whereHas('participants', fn ($q) => $q->where('users.id', $r->user()->id))->with(['participants' => fn ($q) => $q->select('users.id', 'name', 'username'), 'listing.book'])->withCount(['messages as unread_count' => fn ($q) => $q->where('user_id', '!=', $r->user()->id)->whereRaw('messages.created_at > coalesce((select read_at from conversation_participants where conversation_participants.conversation_id = messages.conversation_id and conversation_participants.user_id = ?), ?)', [$r->user()->id, '1970-01-01'])])->latest('updated_at')->paginate(20);
        $messages = null;
        if ($conversation) {
            $messages = $conversation->messages()->with('author')->latest('id')->paginate(30);
            $conversation->participants()->updateExistingPivot($r->user()->id, ['read_at' => now()]);
        }

        return Inertia::render('Messages', ['conversations' => $conversations, 'conversation' => $conversation?->load('participants', 'listing.book'), 'messages' => $messages, 'canSend' => $conversation ? $r->user()->can('send', $conversation) : false]);
    }

    public function send(Request $r, Conversation $conversation)
    {
        $this->authorize('send', $conversation);
        $data = $r->validate(['body' => 'required|string|min:1|max:5000']);
        DB::transaction(function () use ($r, $conversation, $data) {
            $conversation->messages()->create($data + ['user_id' => $r->user()->id]);
            $conversation->touch();
            $conversation->participants()->updateExistingPivot($r->user()->id, ['read_at' => now()]);
        });
        foreach ($conversation->participants as $user) {
            if ($user->id !== $r->user()->id && Cache::add('message-notification:'.$user->id.':'.$conversation->id, true, now()->addMinutes(2))) {
                $user->notify(new ActivityNotification('Você recebeu uma nova mensagem.', '/mensagens/'.$conversation->id));
            }
        }

        return back();
    }

    public function notifications(Request $r)
    {
        return Inertia::render('Notifications', ['notifications' => $r->user()->notifications()->paginate(20)]);
    }

    public function read(Request $r, string $id)
    {
        $notification = $r->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        return back();
    }

    public function readAll(Request $r)
    {
        $r->user()->unreadNotifications->markAsRead();

        return back();
    }
}
