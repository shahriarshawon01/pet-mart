<?php

use App\Modules\Matrimony\Http\Controllers\Member\AccountController;
use App\Modules\Matrimony\Http\Controllers\Member\AuthController;
use App\Modules\Matrimony\Http\Controllers\Member\BillingController;
use App\Modules\Matrimony\Http\Controllers\Member\BrowseController;
use App\Modules\Matrimony\Http\Controllers\Member\ChatController;
use App\Modules\Matrimony\Http\Controllers\Member\ContactRequestController;
use App\Modules\Matrimony\Http\Controllers\Member\InterestController;
use App\Modules\Matrimony\Http\Controllers\Member\ListController;
use App\Modules\Matrimony\Http\Controllers\Member\LookupController;
use App\Modules\Matrimony\Http\Controllers\Member\PhotoController;
use App\Modules\Matrimony\Http\Controllers\Member\ProfileController;
use App\Modules\Matrimony\Http\Controllers\Member\SavedSearchController;
use App\Modules\Matrimony\Http\Controllers\Member\StoryController;
use App\Modules\Matrimony\Http\Controllers\Member\VerificationController;
use App\Http\Controllers\Api\v1\SettingController;
use Illuminate\Support\Facades\Route;

/*
| Matrimony member + public API. Mounted at /api/v1/matrimony with middleware: api, site:matrimony.
| Member routes need a matrimony token (auth:sanctum + site.token). Profiles are addressed by their public code.
*/

$code = '[A-Z]{2}-\d{6}';

// ── Public ─────────────────────────────────────────────────────
Route::middleware('throttle:otp')->group(function () { // per phone and per IP, see AppServiceProvider
    Route::post('/auth/request-otp', [AuthController::class, 'requestOtp']);
    Route::post('/auth/verify-otp', [AuthController::class, 'verifyOtp']);
});
Route::middleware('throttle:auth')->group(function () { // per phone and per IP, see AppServiceProvider
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/login', [AuthController::class, 'login']);
});
Route::get('/auth/options', [AuthController::class, 'options']);
Route::get('/lookups', [LookupController::class, 'index']);
Route::get('/settings', [SettingController::class, 'index']); // public site settings (footer, hero, contact) for this site
Route::get('/plans', [BillingController::class, 'plans']);
Route::get('/stories', [StoryController::class, 'index']);
Route::middleware('throttle:60,1')->group(function () use ($code) {
    Route::get('/profiles', [BrowseController::class, 'index']);
    Route::get('/profiles/{code}', [BrowseController::class, 'show'])->where('code', $code);
});

// ── Members ────────────────────────────────────────────────────
Route::middleware(['auth:sanctum', 'site.token'])->group(function () use ($code) {
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    Route::get('/me', [ProfileController::class, 'show']);
    Route::post('/profile', [ProfileController::class, 'store']);
    Route::put('/profile/settings', [ProfileController::class, 'settings']);
    Route::put('/profile/{section}', [ProfileController::class, 'update'])->where('section', '[a-z]+');
    Route::post('/profile/submit', [ProfileController::class, 'submit']);

    Route::post('/profile/photos', [PhotoController::class, 'store'])->middleware('throttle:20,1');
    Route::post('/profile/photos/{id}/primary', [PhotoController::class, 'primary'])->whereNumber('id');
    Route::delete('/profile/photos/{id}', [PhotoController::class, 'destroy'])->whereNumber('id');
    Route::post('/profile/verification', [VerificationController::class, 'store'])->middleware('throttle:5,60');

    Route::get('/interests', [InterestController::class, 'index']);
    Route::post('/profiles/{code}/interest', [InterestController::class, 'store'])->where('code', $code)->middleware('throttle:30,1');
    Route::post('/interests/{id}/{action}', [InterestController::class, 'respond'])->whereNumber('id')->whereIn('action', ['accept', 'decline', 'withdraw']);

    Route::get('/contact-requests', [ContactRequestController::class, 'index']);
    Route::post('/profiles/{code}/contact-request', [ContactRequestController::class, 'store'])->where('code', $code)->middleware('throttle:20,1');
    Route::post('/contact-requests/{id}/{action}', [ContactRequestController::class, 'decide'])->whereNumber('id')->whereIn('action', ['approve', 'decline']);

    Route::get('/shortlist', [ListController::class, 'shortlist']);
    Route::get('/opened-profiles', [ListController::class, 'opened']);
    Route::match(['post', 'delete'], '/profiles/{code}/shortlist', [ListController::class, 'toggleShortlist'])->where('code', $code);
    Route::get('/blocks', [ListController::class, 'blocks']);
    Route::match(['post', 'delete'], '/profiles/{code}/block', [ListController::class, 'toggleBlock'])->where('code', $code);
    Route::post('/profiles/{code}/report', [ListController::class, 'report'])->where('code', $code)->middleware('throttle:10,60');

    Route::get('/conversations', [ChatController::class, 'index']);
    Route::get('/conversations/{id}/messages', [ChatController::class, 'messages'])->whereNumber('id');
    Route::post('/profiles/{code}/messages', [ChatController::class, 'send'])->where('code', $code)->middleware('throttle:60,1');

    Route::get('/saved-searches', [SavedSearchController::class, 'index']);
    Route::post('/saved-searches', [SavedSearchController::class, 'store']);
    Route::delete('/saved-searches/{id}', [SavedSearchController::class, 'destroy'])->whereNumber('id');

    Route::post('/stories', [StoryController::class, 'store'])->middleware('throttle:3,60');

    Route::get('/payment-methods', [BillingController::class, 'methods']);
    Route::post('/payments', [BillingController::class, 'pay'])->middleware('throttle:5,10');
    Route::get('/orders', [BillingController::class, 'orders']);
    Route::get('/subscription', [BillingController::class, 'subscription']);

    Route::get('/notification-preferences', [AccountController::class, 'preferences']);
    Route::put('/notification-preferences', [AccountController::class, 'updatePreferences']);
    Route::post('/account/delete-request', [AccountController::class, 'requestDeletion']);
});
