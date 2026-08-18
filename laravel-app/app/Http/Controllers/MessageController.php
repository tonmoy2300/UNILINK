<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDirectMessageRequest;
use App\Models\Conversation;
use App\Models\User;
use App\Notifications\NewDirectMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MessageController extends Controller
{
    public function index(Request $request): View
    {
        $conversations = $request->user()->conversations()
            ->with(['userOne', 'userTwo', 'messages' => fn ($query) => $query->latest()->limit(1)])
            ->get()
            ->sortByDesc(fn (Conversation $conversation) => $conversation->last_message_at ?? $conversation->created_at)
            ->values();

        return view('messages.index', [
            'conversations' => $conversations,
            'viewer' => $request->user(),
        ]);
    }

    public function show(Request $request, User $user): View
    {
        abort_if($user->id === $request->user()->id, 404);

        $conversation = Conversation::between($request->user()->id, $user->id)->first();

        if ($conversation) {
            $conversation->messages()
                ->where('sender_id', $user->id)
                ->whereNull('read_at')
                ->update(['read_at' => now()]);

            $conversation->load('messages.sender');
        }

        return view('messages.show', [
            'otherUser' => $user,
            'conversation' => $conversation,
            'messages' => $conversation?->messages ?? collect(),
        ]);
    }

    public function store(StoreDirectMessageRequest $request, User $user): RedirectResponse
    {
        abort_if($user->id === $request->user()->id, 404);

        $conversation = Conversation::findOrCreateBetween($request->user(), $user);

        $message = $conversation->messages()->create([
            'sender_id' => $request->user()->id,
            'body' => $request->validated('body'),
        ]);

        $conversation->update(['last_message_at' => $message->created_at]);

        $user->notify(new NewDirectMessage($message));

        return redirect()->route('messages.show', $user);
    }
}
