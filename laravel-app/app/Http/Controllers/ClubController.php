<?php

namespace App\Http\Controllers;

use App\Http\Requests\JoinClubRequest;
use App\Http\Requests\StoreClubEventRequest;
use App\Http\Requests\StoreClubPostRequest;
use App\Http\Requests\StoreClubRequest;
use App\Http\Requests\UpdateClubMemberRoleRequest;
use App\Models\Club;
use App\Models\ClubAdmin;
use App\Models\ClubEvent;
use App\Models\ClubMember;
use App\Models\User;
use App\Notifications\ClubMembershipDecided;
use App\Notifications\NewClubAnnouncement;
use App\Notifications\NewClubJoinRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ClubController extends Controller
{
    public function index(Request $request): View
    {
        $clubs = Club::query()
            ->when($request->string('search')->toString(), fn ($query, $search) => $query->where('name', 'like', "%{$search}%"))
            ->withCount(['members', 'posts'])
            ->orderBy('name')
            ->paginate(12);

        return view('clubs.index', ['clubs' => $clubs]);
    }

    public function create(): View
    {
        return view('clubs.create');
    }

    public function store(StoreClubRequest $request): RedirectResponse
    {
        $data = $request->safe()->except('cover_image');

        if ($request->hasFile('cover_image')) {
            $data['cover_image'] = $request->file('cover_image')->store('club-covers', 'public');
        }

        $club = Club::create($data);

        $club->admins()->create([
            'user_id' => $request->user()->id,
            'role' => 'owner',
        ]);

        $club->memberships()->create([
            'user_id' => $request->user()->id,
            'status' => 'approved',
            'responded_at' => now(),
        ]);

        return redirect()->route('clubs.show', $club);
    }

    public function show(Request $request, Club $club): View
    {
        $membership = $club->memberships()->where('user_id', $request->user()->id)->first();
        $isAdmin = $club->isAdministeredBy($request->user()) || $request->user()->isAdmin();

        $posts = $club->posts()
            ->with('user')
            ->withCount(['likes', 'comments'])
            ->orderByDesc('is_pinned')
            ->latest()
            ->get();

        $pendingRequests = $isAdmin ? $club->pendingRequests()->with('user')->get() : collect();

        $events = $club->events()->with('organizer')->orderBy('event_date')->get();

        $members = $club->members()->orderBy('name')->get();
        $memberRoles = $club->admins()->pluck('role', 'user_id');
        $isOwner = $memberRoles->get($request->user()->id) === 'owner';

        return view('clubs.show', [
            'club' => $club,
            'is_member' => $membership && $membership->status === 'approved',
            'membership' => $membership,
            'isAdmin' => $isAdmin,
            'isOwner' => $isOwner,
            'posts' => $posts,
            'pendingRequests' => $pendingRequests,
            'events' => $events,
            'members' => $members,
            'memberRoles' => $memberRoles,
        ]);
    }

    public function storeEvent(StoreClubEventRequest $request, Club $club): RedirectResponse
    {
        $this->authorize('manage', $club);

        $club->events()->create($request->validated() + [
            'organizer_id' => $request->user()->id,
        ]);

        return back();
    }

    public function destroyEvent(Request $request, Club $club, ClubEvent $event): RedirectResponse
    {
        $this->authorize('manage', $club);

        abort_unless($event->club_id === $club->id, 404);

        $event->delete();

        return back();
    }

    public function join(JoinClubRequest $request, Club $club): RedirectResponse
    {
        $existing = $club->memberships()->where('user_id', $request->user()->id)->first();

        if ($existing) {
            return back()->withErrors(['club' => 'You already have a membership request for this club.']);
        }

        $status = $club->is_public ? 'approved' : 'pending';

        $membership = $club->memberships()->create([
            'user_id' => $request->user()->id,
            'status' => $status,
            'request_message' => $request->validated('request_message'),
            'responded_at' => $status === 'approved' ? now() : null,
        ]);

        if ($status === 'pending') {
            foreach ($club->admins()->with('user')->get() as $admin) {
                $admin->user->notify(new NewClubJoinRequest($membership));
            }
        }

        return back()->with('status', $status === 'approved' ? 'joined' : 'requested');
    }

    public function leave(Request $request, Club $club): RedirectResponse
    {
        $isOwner = $club->admins()->where('user_id', $request->user()->id)->where('role', 'owner')->exists();

        if ($isOwner) {
            return back()->withErrors(['club' => 'Club owners cannot leave their own club. Transfer ownership or delete the club instead.']);
        }

        $club->memberships()->where('user_id', $request->user()->id)->delete();
        $club->admins()->where('user_id', $request->user()->id)->where('role', '!=', 'owner')->delete();

        return back()->with('status', 'left');
    }

    public function approveMember(Request $request, Club $club, ClubMember $membership): RedirectResponse
    {
        $this->authorize('manage', $club);

        $membership->update([
            'status' => 'approved',
            'responded_at' => now(),
        ]);

        $membership->user->notify(new ClubMembershipDecided($membership));

        return back();
    }

    public function rejectMember(Request $request, Club $club, ClubMember $membership): RedirectResponse
    {
        $this->authorize('manage', $club);

        $membership->update([
            'status' => 'rejected',
            'responded_at' => now(),
        ]);

        $membership->user->notify(new ClubMembershipDecided($membership));

        return back();
    }

    public function updateMemberRole(UpdateClubMemberRoleRequest $request, Club $club, User $member): RedirectResponse
    {
        $this->authorize('manageRoles', $club);

        $isOwnerTarget = $club->admins()->where('user_id', $member->id)->where('role', 'owner')->exists();

        if ($isOwnerTarget) {
            return back()->withErrors(['role' => "The club owner's role can't be changed here."]);
        }

        if (! $club->members()->where('users.id', $member->id)->exists()) {
            return back()->withErrors(['role' => 'That user is not a member of this club.']);
        }

        $role = $request->validated('role');

        if ($role === 'member') {
            $club->admins()->where('user_id', $member->id)->delete();
        } else {
            $club->admins()->updateOrCreate(
                ['user_id' => $member->id],
                ['role' => $role, 'assigned_at' => now()]
            );
        }

        return back()->with('status', 'Member role updated.');
    }

    public function storePost(StoreClubPostRequest $request, Club $club): RedirectResponse
    {
        $membership = $club->memberships()->where('user_id', $request->user()->id)->where('status', 'approved')->first();

        if (! $membership) {
            abort(403, 'Only club members can post here.');
        }

        $isAnnouncement = $request->boolean('is_announcement');

        if ($isAnnouncement) {
            $this->authorize('postAnnouncement', $club);
        }

        $post = $club->posts()->create([
            'user_id' => $request->user()->id,
            'type' => $isAnnouncement ? 'announcement' : 'club',
            'content' => $request->validated('content'),
        ]);

        if ($isAnnouncement) {
            foreach ($club->members as $member) {
                if ($member->id !== $request->user()->id) {
                    $member->notify(new NewClubAnnouncement($post));
                }
            }
        }

        return back();
    }

    public function destroy(Request $request, Club $club): RedirectResponse
    {
        $this->authorize('delete', $club);

        if ($club->cover_image) {
            Storage::disk('public')->delete($club->cover_image);
        }

        $club->delete();

        return redirect()->route('clubs.index');
    }
}
