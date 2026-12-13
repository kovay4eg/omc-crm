<?php

use App\Http\Controllers\Api\V1\AdminProController as ApiAdminProController;
use App\Http\Controllers\Api\V1\AdminProMailController as ApiAdminProMailController;
use App\Http\Controllers\Api\V1\AppAnnouncementController as ApiAppAnnouncementController;
use App\Http\Controllers\Api\V1\AppStateController as ApiAppStateController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ContentDocumentController as ApiContentDocumentController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\EventController as ApiEventController;
use App\Http\Controllers\Api\V1\EventRegistrationController as ApiEventRegistrationController;
use App\Http\Controllers\Api\V1\EventSummaryController as ApiEventSummaryController;
use App\Http\Controllers\Api\V1\GoogleRegistrationSyncController as ApiGoogleRegistrationSyncController;
use App\Http\Controllers\Api\V1\HomepageSettingsController as ApiHomepageSettingsController;
use App\Http\Controllers\Api\V1\MobilePushDeviceController as ApiMobilePushDeviceController;
use App\Http\Controllers\Api\V1\PartnerController as ApiPartnerController;
use App\Http\Controllers\Api\V1\PositionController as ApiPositionController;
use App\Http\Controllers\Api\V1\SupportConversationController as ApiSupportConversationController;
use App\Http\Controllers\Api\V1\SystemLogController as ApiSystemLogController;
use App\Http\Controllers\Api\V1\TeamController as ApiTeamController;
use App\Http\Controllers\Api\V1\TeamDepartmentController as ApiTeamDepartmentController;
use App\Http\Controllers\Api\V1\TwoFactorController as ApiTwoFactorController;
use App\Http\Controllers\Api\V1\UserController as ApiUserController;
use App\Http\Controllers\Api\V1\WebsiteAppearanceController as ApiWebsiteAppearanceController;
use App\Http\Controllers\EventRegistrationController;
use App\Http\Controllers\GoogleController;
use App\Http\Controllers\MaintenanceGameScoreController;
use App\Http\Middleware\EnsureCrmApiAccess;
use App\Http\Middleware\EnsureFrontendIsAvailable;
use App\Http\Middleware\EnsureRegularEvent;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:crm-login');

    Route::middleware(['auth:sanctum', EnsureCrmApiAccess::class, 'throttle:crm-api'])->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::get('/dashboard', DashboardController::class);
        Route::get('/app-state', [ApiAppStateController::class, 'show']);
        Route::patch('/app-state', [ApiAppStateController::class, 'update']);
        Route::apiResource('app-announcements', ApiAppAnnouncementController::class)
            ->except('show');
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/auth/sessions', [AuthController::class, 'sessions']);
        Route::delete('/auth/sessions/others', [AuthController::class, 'destroyOtherSessions']);
        Route::delete('/auth/sessions/{token}', [AuthController::class, 'destroySession'])
            ->whereNumber('token');
        Route::put('/auth/push-device', [ApiMobilePushDeviceController::class, 'update']);
        Route::delete('/auth/push-device', [ApiMobilePushDeviceController::class, 'destroy']);
        Route::post('/auth/push-device/test', [ApiMobilePushDeviceController::class, 'test'])
            ->middleware('throttle:3,1');
        Route::get('/auth/two-factor', [ApiTwoFactorController::class, 'status']);
        Route::prefix('/auth/two-factor')->middleware('throttle:crm-two-factor')->group(function () {
            Route::post('/prepare', [ApiTwoFactorController::class, 'prepare']);
            Route::post('/confirm', [ApiTwoFactorController::class, 'confirm']);
            Route::post('/recovery-codes', [ApiTwoFactorController::class, 'regenerate']);
            Route::delete('/', [ApiTwoFactorController::class, 'disable']);
        });
        Route::get('/google/status', [GoogleController::class, 'status']);
        Route::post('/google/authorization', [GoogleController::class, 'authorization'])
            ->middleware('throttle:5,1');
        Route::delete('/google', [GoogleController::class, 'disconnect']);

        Route::get('/support/conversations', [ApiSupportConversationController::class, 'index']);
        Route::get('/support/conversations/{supportConversation}', [ApiSupportConversationController::class, 'show']);
        Route::middleware('throttle:crm-support-write')->group(function () {
            Route::post('/support/conversations', [ApiSupportConversationController::class, 'store']);
            Route::post('/support/conversations/{supportConversation}/messages', [ApiSupportConversationController::class, 'storeMessage']);
            Route::patch('/support/conversations/{supportConversation}/status', [ApiSupportConversationController::class, 'updateStatus']);
        });
        Route::post('/admin-pro/transfer', [ApiAdminProController::class, 'transfer']);
        Route::get('/admin-pro/mail/status', [ApiAdminProMailController::class, 'status'])
            ->middleware('throttle:crm-sensitive-mail');
        Route::post('/admin-pro/mail/messages', [ApiAdminProMailController::class, 'store'])
            ->middleware('throttle:crm-mail-send');
        Route::prefix('/admin-pro/mail/messages')->middleware('throttle:crm-sensitive-mail')->group(function () {
            Route::get('/', [ApiAdminProMailController::class, 'index']);
            Route::get('/{uid}', [ApiAdminProMailController::class, 'show'])->whereNumber('uid');
            Route::patch('/{uid}', [ApiAdminProMailController::class, 'update'])->whereNumber('uid');
            Route::delete('/{uid}', [ApiAdminProMailController::class, 'destroy'])->whereNumber('uid');
        });

        Route::get('/events', [ApiEventController::class, 'index']);
        Route::post('/events', [ApiEventController::class, 'store']);
        Route::prefix('/events/{event}')->middleware(EnsureRegularEvent::class)->group(function () {
            Route::get('/', [ApiEventController::class, 'show']);
            Route::match(['put', 'patch'], '/', [ApiEventController::class, 'update']);
            Route::delete('/', [ApiEventController::class, 'destroy']);
            Route::post('/cancel', [ApiEventController::class, 'cancel']);
            Route::post('/reschedule', [ApiEventController::class, 'reschedule']);
            Route::get('/registrations', [ApiEventRegistrationController::class, 'index']);
            Route::post('/registrations', [ApiEventRegistrationController::class, 'store']);
            Route::match(['put', 'patch'], '/registrations/{registration}', [ApiEventRegistrationController::class, 'update']);
            Route::delete('/registrations/{registration}', [ApiEventRegistrationController::class, 'destroy']);
            Route::post('/registrations/google-sync', ApiGoogleRegistrationSyncController::class)
                ->middleware('throttle:6,1');
        });

        Route::get('/event-summaries', [ApiEventSummaryController::class, 'index']);
        Route::post('/event-summaries', [ApiEventSummaryController::class, 'store']);
        Route::get('/events/{event}/summary', [ApiEventSummaryController::class, 'show']);
        Route::post('/events/{event}/summary', [ApiEventSummaryController::class, 'update']);
        Route::delete('/event-summary-images/{image}', [ApiEventSummaryController::class, 'destroyImage']);
        Route::patch('/event-summaries/{summary}/images/reorder', [ApiEventSummaryController::class, 'reorderImages']);

        Route::get('/homepage-settings', [ApiHomepageSettingsController::class, 'show']);
        Route::post('/homepage-settings', [ApiHomepageSettingsController::class, 'update']);
        Route::get('/website-appearance', [ApiWebsiteAppearanceController::class, 'show']);
        Route::patch('/website-appearance', [ApiWebsiteAppearanceController::class, 'update']);

        Route::get('/partners', [ApiPartnerController::class, 'index']);
        Route::post('/partners', [ApiPartnerController::class, 'store']);
        Route::patch('/partners/reorder', [ApiPartnerController::class, 'reorder']);
        Route::delete('/partners/{index}', [ApiPartnerController::class, 'destroy'])->whereNumber('index');

        Route::get('/content-documents/{type}', [ApiContentDocumentController::class, 'index']);
        Route::post('/content-documents/{type}', [ApiContentDocumentController::class, 'store']);
        Route::post('/content-documents/{type}/{document}', [ApiContentDocumentController::class, 'update'])
            ->whereNumber('document');
        Route::delete('/content-documents/{type}/{document}', [ApiContentDocumentController::class, 'destroy'])
            ->whereNumber('document');

        Route::get('/team', [ApiTeamController::class, 'index']);
        Route::get('/team/options', [ApiTeamController::class, 'options']);
        Route::apiResource('team/positions', ApiPositionController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::post('/team', [ApiTeamController::class, 'store']);
        Route::patch('/team/reorder', [ApiTeamController::class, 'reorder']);
        Route::post('/team/banner', [ApiTeamController::class, 'updateBanner']);
        Route::post('/team/departments', [ApiTeamDepartmentController::class, 'store']);
        Route::post('/team/departments/{department}', [ApiTeamDepartmentController::class, 'update'])->whereNumber('department');
        Route::delete('/team/departments/{department}', [ApiTeamDepartmentController::class, 'destroy'])->whereNumber('department');
        Route::post('/team/{employee}', [ApiTeamController::class, 'update']);
        Route::delete('/team/{employee}', [ApiTeamController::class, 'destroy']);

        Route::apiResource('users', ApiUserController::class)->except('show');
        Route::patch('/users/{user}/mail-access', [ApiUserController::class, 'updateMailAccess'])
            ->whereNumber('user')->middleware('throttle:5,1');
        Route::get('/activity-logs', [ApiSystemLogController::class, 'index']);
    });
});

Route::post('/register', [EventRegistrationController::class, 'store'])
    ->middleware([EnsureFrontendIsAvailable::class, 'throttle:public-event-registration']);

Route::get('/maintenance-game/leaderboard', [MaintenanceGameScoreController::class, 'index'])
    ->middleware('throttle:30,1');

Route::post('/maintenance-game/scores', [MaintenanceGameScoreController::class, 'store'])
    ->middleware('throttle:8,1');
