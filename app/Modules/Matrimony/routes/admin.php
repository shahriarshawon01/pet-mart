<?php

use App\Modules\Matrimony\Http\Controllers\Admin\CatalogAdminController;
use App\Modules\Matrimony\Http\Controllers\Admin\ContactRequestAdminController;
use App\Modules\Matrimony\Http\Controllers\Admin\DashboardController;
use App\Modules\Matrimony\Http\Controllers\Admin\PaymentAdminController;
use App\Modules\Matrimony\Http\Controllers\Admin\PhotoAdminController;
use App\Modules\Matrimony\Http\Controllers\Admin\PlanAdminController;
use App\Modules\Matrimony\Http\Controllers\Admin\ProfileAdminController;
use App\Modules\Matrimony\Http\Controllers\Admin\ReportAdminController;
use App\Modules\Matrimony\Http\Controllers\Admin\ServiceAdminController;
use App\Modules\Matrimony\Http\Controllers\Admin\StoryAdminController;
use App\Modules\Matrimony\Http\Controllers\Admin\SubscriptionAdminController;
use App\Modules\Matrimony\Http\Controllers\Admin\SystemAdminController;
use App\Modules\Matrimony\Http\Controllers\Admin\VerificationAdminController as V;
use Illuminate\Support\Facades\Route;

/*
| Matrimony admin API. Mounted at /api/v1/admin/matrimony with middleware: web, admin, site:matrimony.
| Every route names its permission (ModuleSeeder: matrimony_<module>_<action>). Responses use the admin
| panel format { status: 2000, result }.
*/

$p = fn (string ...$names) => 'permission:'.implode(',', $names);

Route::get('/dashboard', [DashboardController::class, 'stats'])->middleware($p('matrimony_dashboard_view'));

// Profiles
Route::get('/profiles', [ProfileAdminController::class, 'index'])->middleware($p('matrimony_profile_view'));
Route::post('/profiles', [ProfileAdminController::class, 'store'])->middleware($p('matrimony_profile_add'));
Route::get('/profiles/{id}', [ProfileAdminController::class, 'show'])->whereNumber('id')->middleware($p('matrimony_profile_view'));
Route::put('/profiles/{id}/{section}', [ProfileAdminController::class, 'updateSection'])->whereNumber('id')->where('section', '[a-z]+')->middleware($p('matrimony_profile_update'));
Route::post('/profiles/{id}/approve', [ProfileAdminController::class, 'approve'])->whereNumber('id')->middleware($p('matrimony_profile_approve'));
Route::post('/profiles/{id}/reject', [ProfileAdminController::class, 'reject'])->whereNumber('id')->middleware($p('matrimony_profile_reject'));
Route::post('/profiles/{id}/reset-password', [ProfileAdminController::class, 'resetPassword'])->whereNumber('id')->middleware($p('matrimony_profile_suspend'));
Route::post('/profiles/{id}/suspend', [ProfileAdminController::class, 'suspend'])->whereNumber('id')->middleware($p('matrimony_profile_suspend'));
Route::delete('/profiles/{id}', [ProfileAdminController::class, 'destroy'])->whereNumber('id')->middleware($p('matrimony_profile_delete'));
Route::get('/revisions', [ProfileAdminController::class, 'revisions'])->middleware($p('matrimony_profile_view'));
Route::post('/revisions/{id}/{action}', [ProfileAdminController::class, 'decideRevision'])->whereNumber('id')->whereIn('action', ['approve', 'reject'])->middleware($p('matrimony_profile_approve'));

// Photos and identity verification
Route::get('/photos', [PhotoAdminController::class, 'index'])->middleware($p('matrimony_photo_view'));
Route::post('/photos/approve', [PhotoAdminController::class, 'approve'])->middleware($p('matrimony_photo_approve'));
Route::post('/photos/{id}/reject', [PhotoAdminController::class, 'reject'])->whereNumber('id')->middleware($p('matrimony_photo_reject'));
Route::get('/verifications', [V::class, 'index'])->middleware($p('matrimony_verification_view'));
Route::get('/verifications/{id}', [V::class, 'show'])->whereNumber('id')->middleware($p('matrimony_verification_view'));
Route::post('/verifications/{id}/approve', [V::class, 'decide'])->whereNumber('id')->defaults('action', 'approve')->middleware($p('matrimony_verification_approve'));
Route::post('/verifications/{id}/reject', [V::class, 'decide'])->whereNumber('id')->defaults('action', 'reject')->middleware($p('matrimony_verification_reject'));

// Payments and plans held by members
Route::get('/payments', [PaymentAdminController::class, 'index'])->middleware($p('matrimony_payment_view'));
Route::post('/payments/{id}/approve', [PaymentAdminController::class, 'approve'])->whereNumber('id')->middleware($p('matrimony_payment_approve'));
Route::post('/payments/{id}/reject', [PaymentAdminController::class, 'reject'])->whereNumber('id')->middleware($p('matrimony_payment_reject'));
Route::get('/subscriptions', [SubscriptionAdminController::class, 'index'])->middleware($p('matrimony_subscription_view'));
Route::post('/subscriptions', [SubscriptionAdminController::class, 'grant'])->middleware($p('matrimony_subscription_grant'));
Route::post('/subscriptions/{id}/extend', [SubscriptionAdminController::class, 'extend'])->whereNumber('id')->middleware($p('matrimony_subscription_extend'));
Route::post('/subscriptions/{id}/cancel', [SubscriptionAdminController::class, 'cancel'])->whereNumber('id')->middleware($p('matrimony_subscription_cancel'));

// Member interactions that need staff
Route::get('/contact-requests', [ContactRequestAdminController::class, 'index'])->middleware($p('matrimony_contact_request_view'));
Route::post('/contact-requests/{id}/approve', [ContactRequestAdminController::class, 'decide'])->whereNumber('id')->defaults('action', 'approve')->middleware($p('matrimony_contact_request_approve'));
Route::post('/contact-requests/{id}/decline', [ContactRequestAdminController::class, 'decide'])->whereNumber('id')->defaults('action', 'decline')->middleware($p('matrimony_contact_request_decline'));
Route::get('/reports', [ReportAdminController::class, 'index'])->middleware($p('matrimony_report_view'));
Route::post('/reports/{id}/resolve', [ReportAdminController::class, 'resolve'])->whereNumber('id')->middleware($p('matrimony_report_resolve'));
Route::get('/stories', [StoryAdminController::class, 'index'])->middleware($p('matrimony_story_view'));
Route::post('/stories/{id}/publish', [StoryAdminController::class, 'decide'])->whereNumber('id')->defaults('action', 'publish')->middleware($p('matrimony_story_approve'));
Route::post('/stories/{id}/reject', [StoryAdminController::class, 'decide'])->whereNumber('id')->defaults('action', 'reject')->middleware($p('matrimony_story_reject'));

// Catalogue: plans, features, payment methods, lists, questions
Route::get('/plans', [PlanAdminController::class, 'index'])->middleware($p('matrimony_plan_view'));
Route::post('/plans', [PlanAdminController::class, 'storePlan'])->middleware($p('matrimony_plan_add'));
Route::put('/plans/{id}', [PlanAdminController::class, 'updatePlan'])->whereNumber('id')->middleware($p('matrimony_plan_update'));
Route::delete('/plans/{id}', [PlanAdminController::class, 'destroyPlan'])->whereNumber('id')->middleware($p('matrimony_plan_delete'));
Route::post('/features', [PlanAdminController::class, 'storeFeature'])->middleware($p('matrimony_plan_add'));
Route::post('/payment-methods', [PlanAdminController::class, 'saveMethod'])->middleware($p('matrimony_plan_add'));
Route::put('/payment-methods/{id}', [PlanAdminController::class, 'saveMethod'])->whereNumber('id')->middleware($p('matrimony_plan_update'));
Route::get('/catalog', [CatalogAdminController::class, 'index'])->middleware($p('matrimony_catalog_view'));
Route::post('/catalog/questions', [CatalogAdminController::class, 'saveQuestion'])->middleware($p('matrimony_catalog_add'));
Route::put('/catalog/questions/{id}', [CatalogAdminController::class, 'saveQuestion'])->whereNumber('id')->middleware($p('matrimony_catalog_update'));
Route::post('/catalog/{list}', [CatalogAdminController::class, 'saveItem'])->where('list', '[a-z_]+')->middleware($p('matrimony_catalog_add'));
Route::put('/catalog/{list}/{id}', [CatalogAdminController::class, 'saveItem'])->where('list', '[a-z_]+')->whereNumber('id')->middleware($p('matrimony_catalog_update'));

// Assisted service and sales
Route::get('/consultants', [ServiceAdminController::class, 'consultants'])->middleware($p('matrimony_consultant_view'));
Route::post('/consultants', [ServiceAdminController::class, 'saveConsultant'])->middleware($p('matrimony_consultant_add'));
Route::put('/consultants/{id}', [ServiceAdminController::class, 'saveConsultant'])->whereNumber('id')->middleware($p('matrimony_consultant_update'));
Route::post('/consultants/{id}/leaves', [ServiceAdminController::class, 'addLeave'])->whereNumber('id')->middleware($p('matrimony_consultant_update'));
Route::get('/appointments', [ServiceAdminController::class, 'appointments'])->middleware($p('matrimony_consultant_view'));
Route::post('/appointments', [ServiceAdminController::class, 'saveAppointment'])->middleware($p('matrimony_consultant_add'));
Route::put('/appointments/{id}', [ServiceAdminController::class, 'saveAppointment'])->whereNumber('id')->middleware($p('matrimony_consultant_update'));
Route::post('/assignments', [ServiceAdminController::class, 'assign'])->middleware($p('matrimony_consultant_update'));
Route::get('/leads', [ServiceAdminController::class, 'leads'])->middleware($p('matrimony_lead_view'));
Route::post('/leads', [ServiceAdminController::class, 'saveLead'])->middleware($p('matrimony_lead_add'));
Route::put('/leads/{id}', [ServiceAdminController::class, 'saveLead'])->whereNumber('id')->middleware($p('matrimony_lead_update'));

// System
Route::get('/sms-templates', [SystemAdminController::class, 'smsTemplates'])->middleware($p('matrimony_sms_view'));
Route::put('/sms-templates/{id}', [SystemAdminController::class, 'updateSmsTemplate'])->whereNumber('id')->middleware($p('matrimony_sms_update'));
Route::get('/deletion-requests', [SystemAdminController::class, 'deletionRequests'])->middleware($p('matrimony_account_view'));
Route::post('/deletion-requests/{id}/process', [SystemAdminController::class, 'processDeletion'])->whereNumber('id')->middleware($p('matrimony_account_process'));
Route::get('/audit', [SystemAdminController::class, 'audit'])->middleware($p('matrimony_audit_view'));
