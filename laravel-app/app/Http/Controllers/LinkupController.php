<?php

namespace App\Http\Controllers;

use App\Http\Requests\RespondLinkupRequest;
use App\Http\Requests\StoreLinkupRequest;
use App\Http\Requests\StorePrivateMessageRequest;
use App\Models\LinkupRequest;
use App\Models\LinkupResponse;
use App\Notifications\LinkupResponseDecided;
use App\Notifications\NewLinkupResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LinkupController extends Controller
{
    public function index(Request $request): View
    {
        $requests = LinkupRequest::query()
            ->where('status', 'open')
            ->when($request->string('category')->toString(), fn ($query, $category) => $query->where('category', $category))
            ->with('user')
            ->latest()
            ->paginate(10);

        return view('linkup.index', ['requests' => $requests]);
    }

    public function create(): View
    {
        return view('linkup.create');
    }

    public function store(StoreLinkupRequest $request): RedirectResponse
    {
        $linkup = $request->user()->linkupRequests()->create($request->validated());

        return redirect()->route('linkup.show', $linkup);
    }

    public function show(Request $request, LinkupRequest $linkup): View
    {
        $isOwner = $linkup->isOwnedBy($request->user());
        $myResponse = $linkup->responses()->where('user_id', $request->user()->id)->first();

        $linkup->load($isOwner ? ['responses.user', 'responses.messages.sender'] : []);
        $myResponse?->load('messages.sender');

        return view('linkup.show', [
            'linkup' => $linkup,
            'isOwner' => $isOwner,
            'myResponse' => $myResponse,
        ]);
    }

    public function reply(StorePrivateMessageRequest $request, LinkupResponse $response): RedirectResponse
    {
        abort_unless($response->canMessage($request->user()), 403);

        $response->messages()->create([
            'sender_id' => $request->user()->id,
            'body' => $request->validated('body'),
        ]);

        return redirect()->route('linkup.show', $response->linkup_request_id);
    }

    public function respond(RespondLinkupRequest $request, LinkupRequest $linkup): RedirectResponse
    {
        $this->authorize('respond', $linkup);

        $response = $linkup->responses()->updateOrCreate(
            ['user_id' => $request->user()->id],
            $request->validated() + ['status' => 'pending']
        );

        if ($response->response === 'interested') {
            $linkup->user->notify(new NewLinkupResponse($response));
        }

        return redirect()->route('linkup.show', $linkup);
    }

    public function approveResponse(Request $request, LinkupRequest $linkup, LinkupResponse $response): RedirectResponse
    {
        $this->authorize('update', $linkup);

        abort_unless($response->linkup_request_id === $linkup->id, 404);

        $response->update(['status' => 'approved']);
        $response->user->notify(new LinkupResponseDecided($response));

        return redirect()->route('linkup.show', $linkup);
    }

    public function rejectResponse(Request $request, LinkupRequest $linkup, LinkupResponse $response): RedirectResponse
    {
        $this->authorize('update', $linkup);

        abort_unless($response->linkup_request_id === $linkup->id, 404);

        $response->update(['status' => 'rejected']);
        $response->user->notify(new LinkupResponseDecided($response));

        return redirect()->route('linkup.show', $linkup);
    }

    public function close(Request $request, LinkupRequest $linkup): RedirectResponse
    {
        $this->authorize('update', $linkup);

        $linkup->update(['status' => 'closed']);

        return redirect()->route('linkup.index');
    }

    public function destroy(Request $request, LinkupRequest $linkup): RedirectResponse
    {
        $this->authorize('delete', $linkup);

        $linkup->delete();

        return redirect()->route('linkup.index');
    }
}
