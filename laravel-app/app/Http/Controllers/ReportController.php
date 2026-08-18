<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReportRequest;
use App\Models\Club;
use App\Models\LinkupRequest;
use App\Models\Post;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;

class ReportController extends Controller
{
    public function store(StoreReportRequest $request): RedirectResponse
    {
        $modelClass = match ($request->validated('reportable_type')) {
            'post' => Post::class,
            'club' => Club::class,
            'user' => User::class,
            'linkup' => LinkupRequest::class,
        };

        $reportable = $modelClass::findOrFail($request->validated('reportable_id'));

        $request->user()->reportsFiled()->create([
            'reportable_type' => $request->validated('reportable_type'),
            'reportable_id' => $reportable->id,
            'reason' => $request->validated('reason'),
        ]);

        Log::channel('stack')->warning('Content reported', [
            'reporter_id' => $request->user()->id,
            'reportable_type' => $request->validated('reportable_type'),
            'reportable_id' => $reportable->id,
        ]);

        return back()->with('status', 'reported');
    }
}
