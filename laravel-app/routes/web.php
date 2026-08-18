<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\BloodController;
use App\Http\Controllers\ClubController;
use App\Http\Controllers\CompetitionController;
use App\Http\Controllers\FeedController;
use App\Http\Controllers\LinkupController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::redirect('/dashboard', '/feed')->name('dashboard');

    // Feed
    Route::get('/feed', [FeedController::class, 'index'])->name('feed.index');
    Route::get('/feed/{post}', [FeedController::class, 'show'])->name('feed.show');
    Route::delete('/feed/{post}', [FeedController::class, 'destroy'])->name('feed.destroy');
    Route::delete('/feed/comments/{comment}', [FeedController::class, 'destroyComment'])->name('feed.comment.destroy');

    Route::middleware('throttle:content-writes')->group(function () {
        Route::post('/feed', [FeedController::class, 'store'])->name('feed.store');
        Route::post('/feed/{post}/comments', [FeedController::class, 'storeComment'])->name('feed.comment');
        Route::post('/feed/{post}/like', [FeedController::class, 'like'])->name('feed.like');
    });

    // Clubs
    Route::get('/clubs', [ClubController::class, 'index'])->name('clubs.index');
    Route::get('/clubs/create', [ClubController::class, 'create'])->name('clubs.create');
    Route::post('/clubs', [ClubController::class, 'store'])->middleware('throttle:content-writes')->name('clubs.store');
    Route::get('/clubs/{club}', [ClubController::class, 'show'])->name('clubs.show');
    Route::delete('/clubs/{club}', [ClubController::class, 'destroy'])->name('clubs.destroy');
    Route::post('/clubs/{club}/join', [ClubController::class, 'join'])->middleware('throttle:content-writes')->name('clubs.join');
    Route::post('/clubs/{club}/leave', [ClubController::class, 'leave'])->middleware('throttle:content-writes')->name('clubs.leave');
    Route::post('/clubs/{club}/members/{membership}/approve', [ClubController::class, 'approveMember'])->middleware('throttle:content-writes')->name('clubs.members.approve');
    Route::post('/clubs/{club}/members/{membership}/reject', [ClubController::class, 'rejectMember'])->middleware('throttle:content-writes')->name('clubs.members.reject');
    Route::post('/clubs/{club}/members/{member}/role', [ClubController::class, 'updateMemberRole'])->middleware('throttle:content-writes')->name('clubs.members.role');
    Route::post('/clubs/{club}/posts', [ClubController::class, 'storePost'])->middleware('throttle:content-writes')->name('clubs.storePost');
    Route::post('/clubs/{club}/events', [ClubController::class, 'storeEvent'])->middleware('throttle:content-writes')->name('clubs.events.store');
    Route::delete('/clubs/{club}/events/{event}', [ClubController::class, 'destroyEvent'])->name('clubs.events.destroy');

    // Competitions
    Route::get('/competitions', [CompetitionController::class, 'index'])->name('competitions.index');
    Route::get('/competitions/create', [CompetitionController::class, 'create'])->name('competitions.create');
    Route::post('/competitions', [CompetitionController::class, 'store'])->middleware('throttle:content-writes')->name('competitions.store');
    Route::get('/competitions/{competition}', [CompetitionController::class, 'show'])->name('competitions.show');
    Route::post('/competitions/{competition}/join', [CompetitionController::class, 'join'])->middleware('throttle:content-writes')->name('competitions.join');
    Route::post('/competitions/{competition}/requests/{competitionRequest}/approve', [CompetitionController::class, 'approveRequest'])->middleware('throttle:content-writes')->name('competitions.requests.approve');
    Route::post('/competitions/{competition}/requests/{competitionRequest}/reject', [CompetitionController::class, 'rejectRequest'])->middleware('throttle:content-writes')->name('competitions.requests.reject');
    Route::post('/competitions/{competition}/group-messages', [CompetitionController::class, 'groupReply'])->middleware('throttle:content-writes')->name('competitions.group.reply');
    Route::post('/competitions/{competition}/close', [CompetitionController::class, 'close'])->middleware('throttle:content-writes')->name('competitions.close');
    Route::delete('/competitions/{competition}', [CompetitionController::class, 'destroy'])->name('competitions.destroy');
    Route::post('/competitions/requests/{competitionRequest}/messages', [CompetitionController::class, 'reply'])->middleware('throttle:content-writes')->name('competitions.requests.reply');

    // LinkUp
    Route::get('/linkup', [LinkupController::class, 'index'])->name('linkup.index');
    Route::get('/linkup/create', [LinkupController::class, 'create'])->name('linkup.create');
    Route::post('/linkup', [LinkupController::class, 'store'])->middleware('throttle:content-writes')->name('linkup.store');
    Route::get('/linkup/{linkup}', [LinkupController::class, 'show'])->name('linkup.show');
    Route::post('/linkup/{linkup}/respond', [LinkupController::class, 'respond'])->middleware('throttle:content-writes')->name('linkup.respond');
    Route::post('/linkup/{linkup}/responses/{response}/approve', [LinkupController::class, 'approveResponse'])->middleware('throttle:content-writes')->name('linkup.responses.approve');
    Route::post('/linkup/{linkup}/responses/{response}/reject', [LinkupController::class, 'rejectResponse'])->middleware('throttle:content-writes')->name('linkup.responses.reject');
    Route::post('/linkup/{linkup}/close', [LinkupController::class, 'close'])->middleware('throttle:content-writes')->name('linkup.close');
    Route::delete('/linkup/{linkup}', [LinkupController::class, 'destroy'])->name('linkup.destroy');
    Route::post('/linkup/responses/{response}/messages', [LinkupController::class, 'reply'])->middleware('throttle:content-writes')->name('linkup.responses.reply');

    // Blood donation
    Route::get('/blood', [BloodController::class, 'index'])->name('blood.index');
    Route::get('/blood/create', [BloodController::class, 'create'])->name('blood.create');
    Route::post('/blood', [BloodController::class, 'store'])->middleware('throttle:content-writes')->name('blood.store');
    Route::get('/blood/{bloodRequest}', [BloodController::class, 'show'])->name('blood.show');
    Route::post('/blood/{bloodRequest}/respond', [BloodController::class, 'respond'])->middleware('throttle:content-writes')->name('blood.respond');
    Route::post('/blood/responses/{response}/consent', [BloodController::class, 'consent'])->middleware('throttle:content-writes')->name('blood.consent');
    Route::post('/blood/{bloodRequest}/close', [BloodController::class, 'close'])->middleware('throttle:content-writes')->name('blood.close');
    Route::delete('/blood/{bloodRequest}', [BloodController::class, 'destroy'])->name('blood.destroy');
    Route::post('/blood/responses/{response}/messages', [BloodController::class, 'reply'])->middleware('throttle:content-writes')->name('blood.responses.reply');

    // Direct messages
    Route::get('/messages', [MessageController::class, 'index'])->name('messages.index');
    Route::get('/messages/{user}', [MessageController::class, 'show'])->name('messages.show');
    Route::post('/messages/{user}', [MessageController::class, 'store'])->middleware('throttle:content-writes')->name('messages.store');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.readAll');

    // Reports
    Route::post('/reports', [ReportController::class, 'store'])->middleware('throttle:content-writes')->name('reports.store');

    // Profile
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Admin
    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
        Route::post('/users/{user}/toggle-ban', [AdminController::class, 'toggleBan'])->name('toggleBan');
        Route::post('/users/{user}/club-admin', [AdminController::class, 'assignClubAdmin'])->name('users.clubAdmin');
        Route::delete('/reports/{report}', [AdminController::class, 'resolveReport'])->name('reports.resolve');
        Route::post('/reports/{report}/dismiss', [AdminController::class, 'dismissReport'])->name('reports.dismiss');
    });
});

require __DIR__.'/auth.php';
