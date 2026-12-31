<?php

use App\Http\Controllers\Api\ForumApiController;
use App\Http\Controllers\Api\ForumGovernanceApiController;
use App\Http\Controllers\RadarController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/forum')->group(function () {
    Route::get('/health', [ForumApiController::class, 'health']);
    Route::get('/sso-urls', [ForumApiController::class, 'ssoUrls']);
    Route::post('/login', [ForumApiController::class, 'login']);
    Route::post('/sso-exchange', [ForumApiController::class, 'ssoExchange']);
    Route::post('/moderation/sync-user', [ForumApiController::class, 'syncUserFromPortal']);
    Route::get('/moderation/overview', [ForumGovernanceApiController::class, 'overview']);
    Route::delete('/moderation/discussions/{id}', [ForumGovernanceApiController::class, 'takedownDiscussion']);
    Route::delete('/moderation/comments/{id}', [ForumGovernanceApiController::class, 'takedownComment']);
    Route::post('/moderation/reports/{id}/resolve', [ForumGovernanceApiController::class, 'resolveReport']);
    Route::post('/moderation/users/{id}/restrict', [ForumGovernanceApiController::class, 'toggleRestrictUser']);
    Route::post('/moderation/users/{id}/block', [ForumGovernanceApiController::class, 'toggleBlockUser']);

    // Public read endpoints (optionally personalized when Bearer JWT is provided)
    Route::middleware(['forum.jwt.optional'])->group(function () {
        Route::get('/discussions', [ForumApiController::class, 'listDiscussions']);
        Route::get('/discussions/{idOrSlug}', [ForumApiController::class, 'showDiscussion']);
        Route::post('/discussions/{id}/share', [ForumApiController::class, 'shareDiscussion']);
        Route::get('/communities', [ForumApiController::class, 'listCommunities']);
        Route::get('/communities/{slug}', [ForumApiController::class, 'showCommunity']);
        Route::get('/hashtags/trending', [ForumApiController::class, 'trendingHashtags']);
        Route::get('/explore', [ForumApiController::class, 'explore']);
        Route::get('/u/{username}', [ForumApiController::class, 'profile']);
    });

    // Authenticated endpoints (JWT Bearer)
    Route::middleware(['forum.jwt'])->group(function () {
        Route::get('/me', [ForumApiController::class, 'me']);
        Route::post('/profile', [ForumApiController::class, 'updateProfile']);
        Route::post('/account/delete', [ForumApiController::class, 'deleteAccount']);

        // Discussions, Comments, Polls, Reactions
        Route::post('/discussions', [ForumApiController::class, 'storeDiscussion']);
        Route::match(['put', 'patch'], '/discussions/{id}', [ForumApiController::class, 'updateDiscussion']);
        Route::delete('/discussions/{id}', [ForumApiController::class, 'destroyDiscussion']);
        Route::post('/discussions/{id}/comments', [ForumApiController::class, 'storeComment']);
        Route::delete('/comments/{id}', [ForumApiController::class, 'destroyComment']);
        Route::post('/discussions/{id}/reactions', [ForumApiController::class, 'toggleReaction']);
        Route::post('/discussions/{id}/repost', [ForumApiController::class, 'repostDiscussion']);
        Route::post('/discussions/{id}/favorite', [ForumApiController::class, 'toggleFavorite']);
        Route::post('/discussions/{id}/report', [ForumApiController::class, 'reportDiscussion']);
        Route::post('/poll/{pollId}/vote', [ForumApiController::class, 'votePoll']);

        // Communities & Follow
        Route::post('/communities', [ForumApiController::class, 'storeCommunity']);
        Route::post('/communities/{id}/join', [ForumApiController::class, 'toggleJoinCommunity']);
        Route::post('/users/{userId}/follow', [ForumApiController::class, 'toggleFollow']);
        Route::post('/users/{userId}/block', [ForumApiController::class, 'toggleBlockUser']);
        Route::post('/admin/users/{userId}/block', [ForumApiController::class, 'adminToggleBlockUser']);
        Route::post('/admin/users/{userId}/restrict', [ForumApiController::class, 'adminToggleRestrictUser']);

        // Direct Messages
        Route::get('/messages', [ForumApiController::class, 'listMessages']);
        Route::get('/messages/{peerId}', [ForumApiController::class, 'messageThread']);
        Route::post('/messages/{peerId}', [ForumApiController::class, 'sendMessage']);
        Route::patch('/messages/item/{messageId}', [ForumApiController::class, 'updateMessage']);
        Route::delete('/messages/item/{messageId}', [ForumApiController::class, 'deleteMessage']);

        // Notifications
        Route::get('/notifications', [ForumApiController::class, 'listNotifications']);
        Route::get('/notifications/unread-count', [ForumApiController::class, 'unreadNotificationsCount']);
        Route::post('/notifications/mark-all-read', [ForumApiController::class, 'markAllNotificationsRead']);

        // Geospatial Nearby Peers Radar API
        Route::get('/radar/nearby', [RadarController::class, 'nearbyApi']);
        Route::post('/radar/location', [RadarController::class, 'updateLocation']);
        Route::post('/radar/privacy', [RadarController::class, 'updatePrivacy']);
    });
});
