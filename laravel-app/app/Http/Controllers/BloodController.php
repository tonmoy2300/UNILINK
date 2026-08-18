<?php

namespace App\Http\Controllers;

use App\Http\Requests\RespondBloodRequestRequest;
use App\Http\Requests\StoreBloodRequestRequest;
use App\Models\BloodRequest;
use App\Models\BloodResponse;
use App\Notifications\BloodContactRevealed;
use App\Notifications\BloodResponseDecided;
use App\Notifications\NewBloodResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BloodController extends Controller
{
    public function index(Request $request): View
    {
        $requests = BloodRequest::query()
            ->where('status', 'open')
            ->with('requester')
            ->latest()
            ->paginate(10);

        $myRequests = $request->user()
            ->bloodRequests()
            ->withCount('responses')
            ->latest()
            ->get();

        return view('blood.index', ['requests' => $requests, 'myRequests' => $myRequests]);
    }

    public function create(): View
    {
        return view('blood.create');
    }

    public function store(StoreBloodRequestRequest $request): RedirectResponse
    {
        $bloodRequest = $request->user()->bloodRequests()->create($request->validated());

        return redirect()->route('blood.show', $bloodRequest);
    }

    public function show(Request $request, BloodRequest $bloodRequest): View
    {
        $isOwner = $bloodRequest->isOwnedBy($request->user());
        $myResponse = $bloodRequest->responses()->where('donor_id', $request->user()->id)->first();

        $bloodRequest->load($isOwner ? ['responses.donor'] : []);

        return view('blood.show', [
            'bloodRequest' => $bloodRequest,
            'isOwner' => $isOwner,
            'myResponse' => $myResponse,
        ]);
    }

    public function respond(RespondBloodRequestRequest $request, BloodRequest $bloodRequest): RedirectResponse
    {
        $this->authorize('respond', $bloodRequest);

        $response = $bloodRequest->responses()->firstOrCreate(
            ['donor_id' => $request->user()->id],
            ['message' => $request->validated('message'), 'status' => 'pending']
        );

        $bloodRequest->requester->notify(new NewBloodResponse($response));

        return redirect()->route('blood.show', $bloodRequest);
    }

    public function acceptResponse(Request $request, BloodRequest $bloodRequest, BloodResponse $response): RedirectResponse
    {
        $this->authorize('update', $bloodRequest);

        abort_unless($response->blood_request_id === $bloodRequest->id, 404);

        $response->update(['status' => 'accepted']);
        $response->donor->notify(new BloodResponseDecided($response));

        return redirect()->route('blood.show', $bloodRequest);
    }

    public function declineResponse(Request $request, BloodRequest $bloodRequest, BloodResponse $response): RedirectResponse
    {
        $this->authorize('update', $bloodRequest);

        abort_unless($response->blood_request_id === $bloodRequest->id, 404);

        $response->update(['status' => 'declined']);
        $response->donor->notify(new BloodResponseDecided($response));

        return redirect()->route('blood.show', $bloodRequest);
    }

    /**
     * Either the donor or the requester opts in to sharing contact details.
     * Contact info is only revealed once both parties have consented.
     */
    public function consent(Request $request, BloodResponse $response): RedirectResponse
    {
        $this->authorize('consent', $response);

        $wasRevealed = $response->contactIsRevealed();

        $response->markConsentGiven($request->user());

        if (! $wasRevealed && $response->fresh()->contactIsRevealed()) {
            $response->donor->notify(new BloodContactRevealed($response));
            $response->bloodRequest->requester->notify(new BloodContactRevealed($response));
        }

        return redirect()->route('blood.show', $response->bloodRequest);
    }

    public function close(Request $request, BloodRequest $bloodRequest): RedirectResponse
    {
        $this->authorize('update', $bloodRequest);

        $bloodRequest->update(['status' => 'closed']);

        return redirect()->route('blood.index');
    }

    public function destroy(Request $request, BloodRequest $bloodRequest): RedirectResponse
    {
        $this->authorize('delete', $bloodRequest);

        $bloodRequest->delete();

        return redirect()->route('blood.index');
    }
}
