<?php

namespace App\Providers;

use App\Models\BloodResponse;
use App\Models\Club;
use App\Models\Competition;
use App\Models\CompetitionRequest;
use App\Models\LinkupRequest;
use App\Models\LinkupResponse;
use App\Models\Post;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Relation::enforceMorphMap([
            'post' => Post::class,
            'club' => Club::class,
            'user' => User::class,
            'linkup' => LinkupRequest::class,
            'linkup_response' => LinkupResponse::class,
            'blood_response' => BloodResponse::class,
            'competition_request' => CompetitionRequest::class,
            'competition' => Competition::class,
        ]);

        RateLimiter::for('content-writes', function ($request) {
            return Limit::perMinute(20)->by($request->user()?->id ?: $request->ip());
        });
    }
}
