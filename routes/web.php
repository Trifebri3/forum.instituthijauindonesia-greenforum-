<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ForumController;
use App\Http\Controllers\ModerationController;
use App\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ForumController::class, 'index'])->name('forum.index');
Route::get('/forum', [ForumController::class, 'index']);
Route::get('/forum/topic/{slugOrId}', [ForumController::class, 'showPublicTopic'])->name('forum.public.show');
Route::post('/forum/discussion/{id}/share', [ForumController::class, 'recordShare'])->name('forum.discussion.share');

// SSO & Auth Routes
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'processLocalLogin'])->name('login.local');
Route::get('/auth/portal', [AuthController::class, 'redirectToPortalSso'])->name('login.portal');
Route::get('/auth/google', [AuthController::class, 'redirectToGoogle'])->name('login.google');
Route::get('/sso/callback', [AuthController::class, 'ssoCallback'])->name('sso.callback');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Authenticated Forum Actions
Route::middleware(['auth'])->group(function () {
    Route::post('/forum/discussion', [ForumController::class, 'storeDiscussion'])->name('forum.discussion.store');
    Route::post('/forum/comment/{id}', [ForumController::class, 'storeComment'])->name('forum.comment.store');
    Route::post('/forum/discussion/{id}/reaction', [ForumController::class, 'toggleReaction'])->name('forum.discussion.reaction');
    Route::post('/forum/discussion/{id}/repost', [ForumController::class, 'repostDiscussion'])->name('forum.discussion.repost');
    Route::post('/forum/discussion/{id}/favorite', [ForumController::class, 'toggleFavorite'])->name('forum.discussion.favorite');
    Route::post('/forum/discussion/{id}/report', [ForumController::class, 'reportDiscussion'])->name('forum.discussion.report');
    Route::delete('/forum/discussion/{id}', [ForumController::class, 'destroyDiscussion'])->name('forum.discussion.destroy');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount'])->name('notifications.unreadCount');
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('notifications.markAllRead');

    // Moderation Desk
    Route::prefix('moderation')->name('moderation.')->group(function () {
        Route::get('/', [ModerationController::class, 'index'])->name('index');
        Route::post('/report/{id}/resolve', [ModerationController::class, 'resolveReport'])->name('report.resolve');
        Route::delete('/discussion/{id}/takedown', [ModerationController::class, 'takedownDiscussion'])->name('discussion.takedown');
        Route::delete('/comment/{id}/takedown', [ModerationController::class, 'takedownComment'])->name('comment.takedown');
        Route::post('/user/{id}/restrict', [ModerationController::class, 'toggleRestrictUser'])->name('user.restrict');
    });
});
