<?php

namespace App\Http\Controllers;

use App\Http\Requests\JoinCompetitionRequest;
use App\Http\Requests\StoreCompetitionRequest;
use App\Http\Requests\StorePrivateMessageRequest;
use App\Models\Competition;
use App\Models\CompetitionRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CompetitionController extends Controller
{
    public function index(): View
    {
        $competitions = Competition::query()
            ->with('organizer')
            ->withCount('requests')
            ->orderBy('date')
            ->paginate(12);

        return view('competitions.index', ['competitions' => $competitions]);
    }

    public function create(): View
    {
        return view('competitions.create');
    }

    public function store(StoreCompetitionRequest $request): RedirectResponse
    {
        $competition = Competition::create($request->validated() + [
            'organizer_id' => $request->user()->id,
        ]);

        return redirect()->route('competitions.show', $competition);
    }

    public function show(Request $request, Competition $competition): View
    {
        $competition->load(['organizer']);
        $myRequest = $competition->requests()->where('user_id', $request->user()->id)->first();

        $isOrganizer = $competition->organizer_id === $request->user()->id;

        $myRequest?->load('messages.sender');

        return view('competitions.show', [
            'competition' => $competition,
            'myRequest' => $myRequest,
            'isOrganizer' => $isOrganizer,
            'requests' => $isOrganizer ? $competition->requests()->with(['user', 'messages.sender'])->get() : collect(),
        ]);
    }

    public function reply(StorePrivateMessageRequest $request, CompetitionRequest $competitionRequest): RedirectResponse
    {
        abort_unless($competitionRequest->isVisibleTo($request->user()), 403);

        $competitionRequest->messages()->create([
            'sender_id' => $request->user()->id,
            'body' => $request->validated('body'),
        ]);

        return redirect()->route('competitions.show', $competitionRequest->competition_id);
    }

    public function join(JoinCompetitionRequest $request, Competition $competition): RedirectResponse
    {
        if ($competition->status !== 'open') {
            return back()->withErrors(['competition' => 'This competition is closed for registration.']);
        }

        if ($competition->max_participants !== null && $competition->requests()->count() >= $competition->max_participants) {
            return back()->withErrors(['competition' => 'This competition has reached its maximum number of participants.']);
        }

        $competition->requests()->firstOrCreate(
            ['user_id' => $request->user()->id],
            ['message' => $request->validated('message')]
        );

        return redirect()->route('competitions.show', $competition);
    }

    public function close(Request $request, Competition $competition): RedirectResponse
    {
        $this->authorize('close', $competition);

        $competition->update(['status' => 'closed']);

        return redirect()->route('competitions.show', $competition);
    }

    public function destroy(Request $request, Competition $competition): RedirectResponse
    {
        $this->authorize('delete', $competition);

        $competition->delete();

        return redirect()->route('competitions.index');
    }
}
