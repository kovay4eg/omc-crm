<?php

use App\Http\Controllers\AdminProMailAttachmentController;
use App\Http\Controllers\AdminProWebPushController;
use App\Http\Controllers\AndroidAppDownloadController;
use App\Http\Controllers\AppDownloadController;
use App\Http\Controllers\DepartmentMediaController;
use App\Http\Controllers\EmployeePhotoController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\EventImageController;
use App\Http\Controllers\EventShareImageController;
use App\Http\Controllers\EventSummaryController;
use App\Http\Controllers\FirebaseMessagingServiceWorkerController;
use App\Http\Controllers\GoogleController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\IosAppDownloadController;
use App\Http\Controllers\PublicMediaController;
use App\Http\Controllers\SitemapController;
use App\Http\Middleware\EnsureFrontendIsAvailable;
use App\Http\Middleware\RedirectWwwPublicHost;
use App\Http\Middleware\TrackSiteVisit;
use App\Models\CalendarPlan;
use App\Models\Report;
use Illuminate\Support\Facades\Route;

Route::get('/firebase-messaging-sw.js', FirebaseMessagingServiceWorkerController::class)
    ->name('firebase.messaging.worker');

Route::middleware('auth')->put('/admin/admin-pro/mail/push-device', [AdminProWebPushController::class, 'store'])
    ->name('admin-pro.mail.push-device');

Route::middleware(['auth', 'throttle:crm-sensitive-mail'])->get('/admin/admin-pro/mail/messages/{uid}/attachments/{part}', AdminProMailAttachmentController::class)
    ->whereNumber('uid')
    ->where('part', '[0-9]+(?:\.[0-9]+)*')
    ->name('admin-pro.mail.attachment');

Route::get('/download/android', AndroidAppDownloadController::class)
    ->name('app.download.android');

Route::get('/download/ios', IosAppDownloadController::class)
    ->name('app.download.ios');

Route::middleware(RedirectWwwPublicHost::class)->group(function () {
    Route::get('/app', AppDownloadController::class)
        ->name('app.download');

    Route::view('/privacy-policy', 'privacy-policy')
        ->name('privacy-policy');

    Route::view('/support/omc-crm', 'omc-crm-support')
        ->name('omc-crm.support');

    Route::view('/account-deletion', 'account-deletion')
        ->name('account-deletion');

    Route::get('/sitemap.xml', SitemapController::class)
        ->middleware(EnsureFrontendIsAvailable::class)
        ->name('sitemap');
});

Route::get('/media/{path}', PublicMediaController::class)
    ->where('path', '.*')
    ->name('media.show');

// Backward-compatible fallback for links issued before managed media moved to
// /media. Existing public/storage files are still served directly by the web
// server; once archived, the missing file reaches Laravel and resolves here.
Route::get('/storage/{path}', PublicMediaController::class)
    ->where('path', '.*')
    ->name('media.legacy');

if (app()->environment(['local', 'testing'])) {
    Route::view('/holiday-logo-preview', 'holiday-logo-preview')
        ->name('holiday-logo-preview');
}

Route::get('/team/employees/{employee}/photo/{filename?}', [EmployeePhotoController::class, 'show'])
    ->name('employees.photo');

Route::get('/team/departments/{department}/photo/{filename?}', [DepartmentMediaController::class, 'photo'])
    ->name('departments.photo');

Route::get('/team/departments/{department}/slides/{index}/{filename?}', [DepartmentMediaController::class, 'slide'])
    ->whereNumber('index')
    ->name('departments.slide');

Route::middleware([RedirectWwwPublicHost::class, EnsureFrontendIsAvailable::class, TrackSiteVisit::class])->group(function () {
    Route::get('/', [HomeController::class, 'index']);

    Route::get('/events/{event}/image', [EventImageController::class, 'show'])
        ->name('events.image');

    Route::get('/events/{event}/smm-image', [EventImageController::class, 'showSmmImage'])
        ->name('events.smm-image');

    Route::get('/events/{event}/share-image.jpg', [EventShareImageController::class, 'show'])
        ->name('events.share-image');

    Route::get('/events/{event}', [EventController::class, 'show'])
        ->name('events.show');

    Route::get('/event-summaries/{eventSummary}', [EventSummaryController::class, 'show'])
        ->name('event-summaries.show');

    Route::get('/reporting', function () {
        $reports = Report::orderBy('year', 'desc')->get();

        return view('reporting.reporting', compact('reports'));
    })->name('reporting');

    Route::get('/calendar-plan', function () {
        $calendarPlans = CalendarPlan::orderBy('year', 'desc')->get();

        return view('calendar_plan.calendar_plan', compact('calendarPlans'));
    })->name('calendar-plan');
});

Route::middleware('auth')->get('/admin/event-summaries/{event}/preview', [EventSummaryController::class, 'preview'])
    ->name('event-summaries.preview');

Route::post('/exit-preview', function () {
    session()->forget('preview_role');

    return back();
})->name('exit-preview');

Route::get('/login', function () {
    return redirect('/admin/login');
})->name('login');

Route::middleware('auth')->group(function (): void {
    Route::get('/google/redirect', [GoogleController::class, 'redirect'])
        ->name('google.connect');
    Route::delete('/google/disconnect', [GoogleController::class, 'disconnect'])
        ->name('google.disconnect');
});

Route::get('/google/mobile/{token}', [GoogleController::class, 'mobileRedirect'])
    ->middleware(['signed', 'throttle:10,1'])
    ->name('google.mobile.redirect');

Route::get('/google/callback', [GoogleController::class, 'callback'])
    ->middleware('throttle:20,1')
    ->name('google.callback');
