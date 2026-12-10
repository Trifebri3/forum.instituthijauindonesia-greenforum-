<?php

use App\Http\Controllers\Api\ForumApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/forum')->group(function () {
    Route::get('/health', [ForumApiController::class, 'health']);
    Route::post('/sso-exchange', [ForumApiController::class, 'ssoExchange']);
    Route::get('/discussions', [ForumApiController::class, 'listDiscussions']);
    Route::post('/moderation/sync-user', [ForumApiController::class, 'syncUserFromPortal']);

    Route::middleware(['forum.jwt'])->group(function () {
        Route::post('/discussions', [ForumApiController::class, 'storeDiscussion']);
        Route::post('/discussions/{id}/comments', [ForumApiController::class, 'storeComment']);
        Route::post('/discussions/{id}/reactions', [ForumApiController::class, 'toggleReaction']);
    });
});
