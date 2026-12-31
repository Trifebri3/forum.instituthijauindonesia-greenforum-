<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ForumController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\ModerationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\RadarController;
use App\Http\Controllers\SocialController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ForumController::class, 'index'])->name('forum.index');
Route::get('/forum', [ForumController::class, 'index']);
Route::get('/forum/topic/{slugOrId}', [ForumController::class, 'showPublicTopic'])->name('forum.public.show');
Route::post('/forum/discussion/{id}/share', [ForumController::class, 'recordShare'])->name('forum.discussion.share');

// Explore, Hashtags, Communities & Public Profiles
Route::get('/explore', [SocialController::class, 'explore'])->name('explore');
Route::get('/hashtag/{slug}', [SocialController::class, 'hashtag'])->name('hashtag.show');
Route::get('/communities', [SocialController::class, 'communities'])->name('communities.index');
Route::get('/communities/{slug}', [SocialController::class, 'showCommunity'])->name('communities.show');
Route::get('/u/{username}', [SocialController::class, 'profile'])->name('profile.show');

// Google Play Legal, Privacy, Account Deletion & App Links
Route::get('/privacy-policy', [LegalController::class, 'privacy'])->name('legal.privacy');
Route::get('/terms', [LegalController::class, 'terms'])->name('legal.terms');
Route::get('/delete-account', [LegalController::class, 'deleteAccountForm'])->name('legal.delete-account');
Route::post('/delete-account', [LegalController::class, 'deleteAccountSubmit'])->name('legal.delete-account.submit');
Route::get('/.well-known/assetlinks.json', [LegalController::class, 'assetLinks'])->name('legal.assetlinks');

// SSO & Auth Routes
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'processLocalLogin'])->name('login.local');
Route::get('/auth/portal', [AuthController::class, 'redirectToPortalSso'])->name('login.portal');
Route::get('/auth/google', [AuthController::class, 'redirectToGoogle'])->name('login.google');
Route::get('/sso/in', [AuthController::class, 'redirectToInPortal'])->name('sso.in');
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
    Route::post('/forum/discussion/{id}/pin', [ForumController::class, 'togglePin'])->name('forum.discussion.pin');
    Route::post('/forum/poll/{pollId}/vote', [ForumController::class, 'votePoll'])->name('forum.poll.vote');
    Route::match(['put', 'patch'], '/forum/discussion/{id}', [ForumController::class, 'updateDiscussion'])->name('forum.discussion.update');
    Route::delete('/forum/discussion/{id}', [ForumController::class, 'destroyDiscussion'])->name('forum.discussion.destroy');
    Route::delete('/forum/comment/{id}', [ForumController::class, 'destroyComment'])->name('forum.comment.destroy');

    // Follow, Communities & Direct Messages
    Route::post('/profile/update', [SocialController::class, 'updateProfile'])->name('profile.update');
    Route::post('/u/{userId}/follow', [SocialController::class, 'toggleFollow'])->name('users.follow');
    Route::post('/communities', [SocialController::class, 'storeCommunity'])->name('communities.store');
    Route::post('/communities/{id}/join', [SocialController::class, 'toggleJoinCommunity'])->name('communities.join');
    Route::get('/messages', [SocialController::class, 'messages'])->name('messages.index');
    Route::get('/messages/{peerId}', [SocialController::class, 'messages'])->name('messages.thread');
    Route::post('/messages/{peerId}', [SocialController::class, 'sendMessage'])->name('messages.send');
    Route::patch('/messages/item/{messageId}', [SocialController::class, 'updateMessage'])->name('messages.update');
    Route::delete('/messages/item/{messageId}', [SocialController::class, 'deleteMessage'])->name('messages.destroy');

    // Geolokasi & Pindai Rekan (Nearby Peers Radar)
    Route::get('/radar', [RadarController::class, 'index'])->name('radar.index');
    Route::post('/radar/location', [RadarController::class, 'updateLocation'])->name('radar.location.update');
    Route::post('/radar/privacy', [RadarController::class, 'updatePrivacy'])->name('radar.privacy.update');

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
        Route::post('/user/{id}/block', [ModerationController::class, 'toggleBlockUser'])->name('user.block');
        Route::post('/user/{id}/ban-purge', [ModerationController::class, 'banAndPurgeUser'])->name('user.ban-purge');
    });
});
