<?php

namespace App\Http\Controllers;

use App\Models\Club;
use App\Models\Post;
use App\Models\Report;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function dashboard(Request $request): View
    {
        $stats = [
            'total_users' => User::count(),
            'total_clubs' => Club::count(),
            'total_posts' => Post::count(),
            'flagged_content' => Report::where('status', 'pending')->count(),
        ];

        if ($request->get('tab') === 'flagged') {
            $reports = Report::with('reporter', 'reportable')
                ->where('status', 'pending')
                ->latest()
                ->paginate(20);

            return view('admin.dashboard', ['stats' => $stats, 'reports' => $reports]);
        }

        $users = User::query()
            ->when($request->string('search')->toString(), fn ($query, $search) => $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%");
            }))
            ->latest()
            ->paginate(20);

        $clubs = Club::orderBy('name')->pluck('name', 'id');

        return view('admin.dashboard', ['stats' => $stats, 'users' => $users, 'clubs' => $clubs]);
    }

    public function toggleBan(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['user' => 'You cannot ban your own account.']);
        }

        // is_active is intentionally excluded from $fillable (it must never be
        // mass-assignable from user-facing forms), so it's set directly here
        // in this admin-only, already-authorized action.
        $user->is_active = ! $user->is_active;
        $user->save();

        Log::channel('stack')->warning($user->is_active ? 'User unbanned' : 'User banned', [
            'admin_id' => $request->user()->id,
            'user_id' => $user->id,
        ]);

        return back();
    }

    public function assignClubAdmin(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'club_id' => ['required', 'integer', 'exists:clubs,id'],
            'role' => ['required', Rule::in(['manager', 'admin'])],
        ]);

        $club = Club::findOrFail($validated['club_id']);

        if (! $club->members()->where('users.id', $user->id)->exists()) {
            return back()->withErrors(['club' => 'That user must be a member of the club before they can be made an admin.']);
        }

        $club->admins()->updateOrCreate(
            ['user_id' => $user->id],
            ['role' => $validated['role'], 'assigned_at' => now()]
        );

        Log::channel('stack')->warning('Club admin assigned by platform admin', [
            'admin_id' => $request->user()->id,
            'user_id' => $user->id,
            'club_id' => $club->id,
            'role' => $validated['role'],
        ]);

        return back()->with('status', 'Club role assigned.');
    }

    public function resolveReport(Request $request, Report $report): RedirectResponse
    {
        $report->reportable?->delete();
        $report->update(['status' => 'resolved']);

        Log::channel('stack')->warning('Reported content removed', [
            'admin_id' => $request->user()->id,
            'report_id' => $report->id,
        ]);

        return back();
    }

    public function dismissReport(Request $request, Report $report): RedirectResponse
    {
        $report->update(['status' => 'reviewed']);

        return back();
    }
}
