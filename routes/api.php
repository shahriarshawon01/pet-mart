<?php

use App\Http\Controllers\Api\v1\Admin\BannerAdminController;
use App\Http\Controllers\Api\v1\Admin\CategoryAdminController;
use App\Http\Controllers\Api\v1\Admin\ContactMessageAdminController;
use App\Http\Controllers\Api\v1\Admin\InquiryAdminController;
use App\Http\Controllers\Api\v1\Admin\DashboardAdminController;
use App\Http\Controllers\Api\v1\Admin\LocationAdminController;
use App\Http\Controllers\Api\v1\Admin\ModerationController;
use App\Http\Controllers\Api\v1\Admin\NotificationAdminController;
use App\Http\Controllers\Api\v1\Admin\ReportAdminController;
use App\Http\Controllers\Api\v1\Admin\UploadAdminController;
use App\Http\Controllers\Api\v1\Admin\AdminUserController;
use App\Http\Controllers\Api\v1\Admin\MemberAdminController;
use App\Http\Controllers\Api\v1\AuthController;
use App\Http\Controllers\Api\v1\BannerController;
use App\Http\Controllers\Api\v1\CategoryController;
use App\Http\Controllers\Api\v1\ContactController;
use App\Http\Controllers\Api\v1\InquiryController;
use App\Http\Controllers\Api\v1\LocationController;
use App\Http\Controllers\Api\v1\ProductController;
use App\Http\Controllers\Api\v1\ProductReportController;
use App\Http\Controllers\Api\v1\SettingController;
use App\Http\Controllers\Api\v1\UploadController;
use App\Http\Controllers\Api\v1\WishlistController;
use App\Http\Controllers\ConfigurationController;
use App\Http\Controllers\GeneralController;
use App\Http\Controllers\GeneralSettingController;
use App\Http\Controllers\ModuleController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\RolePermissionController;
use Illuminate\Support\Facades\Route;

/*
| Admin panel API (session login, admin users only).
| Every action route names the permission it needs: permission:<module>_<action>,
| matching the names ModuleSeeder creates. The Super Admin role passes every check.
| Routes without a permission are things every admin needs (menu, own profile, own notifications, image upload).
| `site` reads the X-Site header (pet if absent), so shared screens such as banners, settings and
| contact messages show the selected site's rows. Matrimony-only admin routes live in app/Modules/Matrimony.
*/
Route::middleware(['web', 'admin', 'site'])->group(function () {
    Route::post('/configurations', [ConfigurationController::class, 'getConfigurations']);
    Route::post('/general', [GeneralController::class, 'getGeneralData']);

    Route::get('/profile', [ProfileController::class, 'getProfile']);
    Route::post('/profile', [ProfileController::class, 'updateProfile'])->middleware('throttle:10,1');

    Route::get('/modules', [ModuleController::class, 'index'])->middleware('permission:module_view');
    Route::post('/modules', [ModuleController::class, 'store'])->middleware('permission:module_add');
    Route::post('/modules/status', [ModuleController::class, 'status'])->middleware('permission:module_update');
    Route::put('/modules/{id}', [ModuleController::class, 'update'])->whereNumber('id')->middleware('permission:module_update');
    Route::delete('/modules/{id}', [ModuleController::class, 'destroy'])->whereNumber('id')->middleware('permission:module_delete');

    Route::get('/roles', [RoleController::class, 'index'])->middleware('permission:role_view');
    Route::post('/roles', [RoleController::class, 'store'])->middleware('permission:role_add');
    Route::post('/roles/status', [RoleController::class, 'status'])->middleware('permission:role_update');
    Route::put('/roles/{id}', [RoleController::class, 'update'])->whereNumber('id')->middleware('permission:role_update');
    Route::delete('/roles/{id}', [RoleController::class, 'destroy'])->whereNumber('id')->middleware('permission:role_delete');

    // The controller also checks add vs remove for the requested change, and blocks escalation.
    Route::get('/role_permissions', [RolePermissionController::class, 'index'])->middleware('permission:role_permission_add,role_permission_delete');
    Route::post('/role_permissions', [RolePermissionController::class, 'store'])->middleware('permission:role_permission_add,role_permission_delete');

    Route::prefix('general_setting')->group(function () {
        Route::get('/', [GeneralSettingController::class, 'index'])->middleware('permission:general_setting_view');
        Route::post('/', [GeneralSettingController::class, 'update'])->middleware('permission:general_setting_update');
        Route::post('/{key}/image', [GeneralSettingController::class, 'uploadImage'])
            ->where('key', '[a-z0-9_]+')->middleware('throttle:20,1')->middleware('permission:general_setting_update');
        Route::delete('/{key}/image', [GeneralSettingController::class, 'removeImage'])
            ->where('key', '[a-z0-9_]+')->middleware('permission:general_setting_update');
    });

    Route::prefix('v1/admin')->group(function () {
        Route::get('/dashboard-stats', [DashboardAdminController::class, 'stats'])->middleware('permission:dashboard_view');

        Route::get('/notifications', [NotificationAdminController::class, 'index']);
        Route::get('/notifications/summary', [NotificationAdminController::class, 'summary']);
        Route::post('/notifications/read-all', [NotificationAdminController::class, 'markAllRead']);
        Route::post('/notifications/{id}/read', [NotificationAdminController::class, 'markRead'])->whereUuid('id');
        Route::delete('/notifications/{id}', [NotificationAdminController::class, 'destroy'])->whereUuid('id');

        Route::post('/uploads/images', [UploadAdminController::class, 'image'])->middleware('throttle:30,1');

        Route::get('/moderation', [ModerationController::class, 'index'])->middleware('permission:moderation_view,listing_view');
        Route::get('/moderation/{id}', [ModerationController::class, 'show'])->whereNumber('id')->middleware('permission:moderation_view,listing_view');
        Route::post('/moderation/{id}/approve', [ModerationController::class, 'approve'])->whereNumber('id')->middleware('permission:moderation_approve');
        Route::post('/moderation/{id}/reject', [ModerationController::class, 'reject'])->whereNumber('id')->middleware('permission:moderation_reject');
        Route::post('/moderation/{id}/feature', [ModerationController::class, 'toggleFeatured'])->whereNumber('id')->middleware('permission:moderation_feature');
        Route::delete('/moderation/{id}', [ModerationController::class, 'destroy'])->whereNumber('id')->middleware('permission:listing_delete');

        Route::get('/categories', [CategoryAdminController::class, 'index'])->middleware('permission:category_view');
        Route::post('/categories', [CategoryAdminController::class, 'store'])->middleware('permission:category_add');
        Route::put('/categories/{id}', [CategoryAdminController::class, 'update'])->whereNumber('id')->middleware('permission:category_update');
        Route::delete('/categories/{id}', [CategoryAdminController::class, 'destroy'])->whereNumber('id')->middleware('permission:category_delete');
        Route::post('/categories/{id}/attributes', [CategoryAdminController::class, 'storeAttribute'])->whereNumber('id')->middleware('permission:category_update');
        Route::put('/attributes/{id}', [CategoryAdminController::class, 'updateAttribute'])->whereNumber('id')->middleware('permission:category_update');
        Route::delete('/attributes/{id}', [CategoryAdminController::class, 'destroyAttribute'])->whereNumber('id')->middleware('permission:category_update');

        Route::get('/members', [MemberAdminController::class, 'index'])->middleware('permission:user_view');
        Route::put('/members/{id}', [MemberAdminController::class, 'update'])->whereNumber('id')->middleware('permission:user_update');
        Route::delete('/members/{id}', [MemberAdminController::class, 'destroy'])->whereNumber('id')->middleware('permission:user_delete');
        Route::post('/members/{id}/toggle-verification', [MemberAdminController::class, 'toggleVerification'])->whereNumber('id')->middleware('permission:user_verify');
        Route::post('/members/{id}/toggle-status', [MemberAdminController::class, 'toggleStatus'])->whereNumber('id')->middleware('permission:user_update');

        Route::get('/users', [AdminUserController::class, 'index'])->middleware('permission:admin_user_view');
        Route::post('/users', [AdminUserController::class, 'store'])->middleware('permission:admin_user_add');
        Route::put('/users/{id}', [AdminUserController::class, 'update'])->whereNumber('id')->middleware('permission:admin_user_update');
        Route::delete('/users/{id}', [AdminUserController::class, 'destroy'])->whereNumber('id')->middleware('permission:admin_user_delete');
        Route::post('/users/{id}/toggle-status', [AdminUserController::class, 'toggleStatus'])->whereNumber('id')->middleware('permission:admin_user_update');

        Route::get('/reports', [ReportAdminController::class, 'index'])->middleware('permission:report_view');
        Route::post('/reports/{id}/resolve', [ReportAdminController::class, 'resolve'])->whereNumber('id')->middleware('permission:report_resolve');
        Route::post('/reports/{id}/dismiss', [ReportAdminController::class, 'dismiss'])->whereNumber('id')->middleware('permission:report_dismiss');

        Route::get('/banners', [BannerAdminController::class, 'index'])->middleware('permission:banner_view');
        Route::post('/banners', [BannerAdminController::class, 'store'])->middleware('permission:banner_add');
        Route::put('/banners/{id}', [BannerAdminController::class, 'update'])->whereNumber('id')->middleware('permission:banner_update');
        Route::delete('/banners/{id}', [BannerAdminController::class, 'destroy'])->whereNumber('id')->middleware('permission:banner_delete');

        Route::get('/locations', [LocationAdminController::class, 'index'])->middleware('permission:location_view');
        Route::post('/locations', [LocationAdminController::class, 'store'])->middleware('permission:location_add');
        Route::put('/locations/{id}', [LocationAdminController::class, 'update'])->whereNumber('id')->middleware('permission:location_update');
        Route::delete('/locations/{id}', [LocationAdminController::class, 'destroy'])->whereNumber('id')->middleware('permission:location_delete');
        Route::post('/locations/{id}/toggle-status', [LocationAdminController::class, 'toggleStatus'])->whereNumber('id')->middleware('permission:location_update');

        Route::get('/inquiries/sellers', [InquiryAdminController::class, 'sellers'])->middleware('permission:inquiry_view');
        Route::get('/inquiries/sellers/{seller}/listings', [InquiryAdminController::class, 'listings'])->whereNumber('seller')->middleware('permission:inquiry_view');
        Route::get('/inquiries/listings/{product}/threads', [InquiryAdminController::class, 'threads'])->whereNumber('product')->middleware('permission:inquiry_view');
        Route::get('/inquiries/listings/{product}/threads/{buyer}', [InquiryAdminController::class, 'show'])->whereNumber(['product', 'buyer'])->middleware('permission:inquiry_view');
        Route::delete('/inquiries/listings/{product}/threads/{buyer}', [InquiryAdminController::class, 'destroyThread'])->whereNumber(['product', 'buyer'])->middleware('permission:inquiry_delete');
        Route::post('/inquiries/listings/{product}/threads/{buyer}/restore', [InquiryAdminController::class, 'restoreThread'])->whereNumber(['product', 'buyer'])->middleware('permission:inquiry_delete');
        Route::put('/inquiries/{id}', [InquiryAdminController::class, 'update'])->whereNumber('id')->middleware('permission:inquiry_update');
        Route::delete('/inquiries/{id}', [InquiryAdminController::class, 'destroy'])->whereNumber('id')->middleware('permission:inquiry_delete');
        Route::post('/inquiries/{id}/restore', [InquiryAdminController::class, 'restore'])->whereNumber('id')->middleware('permission:inquiry_delete');

        Route::get('/contact-messages', [ContactMessageAdminController::class, 'index'])->middleware('permission:contact_message_view');
        Route::put('/contact-messages/{id}', [ContactMessageAdminController::class, 'update'])->whereNumber('id')->middleware('permission:contact_message_update');
        Route::delete('/contact-messages/{id}', [ContactMessageAdminController::class, 'destroy'])->whereNumber('id')->middleware('permission:contact_message_delete');
    });
});

Route::prefix('v1')->group(function () {
    Route::middleware('throttle:auth')->group(function () { // per phone and per IP, see AppServiceProvider
        Route::post('/auth/register', [AuthController::class, 'register']);
        Route::post('/auth/login', [AuthController::class, 'login']);
    });
    Route::middleware('throttle:otp')->group(function () {
        Route::post('/auth/forgot-password', [AuthController::class, 'forgotPassword']);
        Route::post('/auth/verify-otp', [AuthController::class, 'verifyOtp']);
        Route::post('/auth/reset-password', [AuthController::class, 'resetPassword']);
    });

    Route::get('/categories', [CategoryController::class, 'index']);
    Route::get('/categories/{slug}', [CategoryController::class, 'show']);
    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/{identifier}', [ProductController::class, 'show']);
    Route::get('/locations', [LocationController::class, 'index']);
    Route::get('/settings', [SettingController::class, 'index']);
    Route::get('/banners', [BannerController::class, 'index']);
    Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:3,10');

    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::put('/auth/me', [AuthController::class, 'updateProfile']);
        Route::post('/auth/change-password', [AuthController::class, 'changePassword'])->middleware('throttle:5,1');
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        Route::post('/uploads/images', [UploadController::class, 'image'])->middleware('throttle:30,1');

        Route::post('/products', [ProductController::class, 'store'])->middleware('throttle:10,1');
        Route::put('/products/{id}', [ProductController::class, 'update'])->whereNumber('id');
        Route::get('/my-listings', [ProductController::class, 'myListings']);
        Route::post('/products/{id}/mark-sold', [ProductController::class, 'markAsSold'])->whereNumber('id');
        Route::delete('/products/{id}', [ProductController::class, 'destroy'])->whereNumber('id');

        Route::get('/wishlist', [WishlistController::class, 'index']);
        Route::post('/wishlist/toggle', [WishlistController::class, 'toggle']);

        Route::get('/inquiries', [InquiryController::class, 'index']);
        Route::post('/inquiries', [InquiryController::class, 'store'])->middleware('throttle:10,1');
        Route::post('/inquiries/{id}/reply', [InquiryController::class, 'reply'])->whereNumber('id')->middleware('throttle:20,1');
        Route::post('/inquiries/{id}/read', [InquiryController::class, 'markRead'])->whereNumber('id');

        Route::post('/products/{id}/report', [ProductReportController::class, 'store'])->whereNumber('id')->middleware('throttle:10,1');
    });
});
