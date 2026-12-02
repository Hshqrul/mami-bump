<?php

use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\ContractionSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HealthLogController;
use App\Http\Controllers\KickSessionController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\PartnerController;
use App\Http\Controllers\PartnerInvitationController;
use App\Http\Controllers\PregnancyController;
use App\Http\Controllers\PrivacyController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\SafetyController;
use App\Http\Controllers\ToolsController;
use App\Http\Controllers\WeekController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', fn () => auth()->check()
    ? redirect()->route('dashboard')
    : Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
    ]));

Route::get('/privasi', fn () => Inertia::render('Privacy/Notice'))->name('privacy.notice');

// Partner (husband) invitation link: guests are sent to register first, then come back here.
// Throttled because the token is a secret.
Route::get('/jemputan/{token}', [PartnerInvitationController::class, 'show'])->middleware('throttle:20,1')->name('partner.invitation.show');

Route::middleware('auth')->group(function () {
    // Onboarding (3 steps: dates -> nickname -> done)
    Route::get('/onboarding', [OnboardingController::class, 'show'])->name('onboarding.show');
    Route::post('/onboarding', [OnboardingController::class, 'store'])->name('onboarding.store');
    Route::get('/onboarding/selesai', [OnboardingController::class, 'complete'])->name('onboarding.complete');

    Route::post('/jemputan/{token}/terima', [PartnerInvitationController::class, 'accept'])->middleware('throttle:10,1')->name('partner.invitation.accept');

    Route::get('/tanda-bahaya', [SafetyController::class, 'dangerSigns'])->name('danger-signs');

    // PDPA 2010: export & delete my data
    Route::get('/profil/data', [PrivacyController::class, 'show'])->name('privacy.data');
    Route::get('/profil/data/eksport.json', [PrivacyController::class, 'exportJson'])->name('privacy.export.json');
    Route::get('/profil/data/eksport.csv', [PrivacyController::class, 'exportCsv'])->name('privacy.export.csv');
    Route::get('/profil/padam-akaun', [PrivacyController::class, 'deletePage'])->name('privacy.delete');
    Route::delete('/profil/padam-akaun', [PrivacyController::class, 'destroy'])->name('privacy.destroy');

    // Web Push subscription management (per user/device)
    Route::post('/push/subscribe', [PushSubscriptionController::class, 'store'])->name('push.subscribe');
    Route::delete('/push/subscribe', [PushSubscriptionController::class, 'destroy'])->name('push.unsubscribe');

    Route::middleware('pregnancy')->group(function () {
        Route::get('/utama', DashboardController::class)->name('dashboard');

        Route::get('/pasangan', [PartnerController::class, 'index'])->name('partner.index');
        Route::post('/pasangan', [PartnerController::class, 'store'])->name('partner.store');
        Route::patch('/pasangan/{pregnancyShare}', [PartnerController::class, 'update'])->name('partner.update');
        Route::delete('/pasangan/{pregnancyShare}', [PartnerController::class, 'destroy'])->name('partner.destroy');

        Route::get('/temujanji', [AppointmentController::class, 'index'])->name('appointments.index');
        Route::post('/temujanji', [AppointmentController::class, 'store'])->name('appointments.store');
        Route::put('/temujanji/{appointment}', [AppointmentController::class, 'update'])->name('appointments.update');
        Route::patch('/temujanji/{appointment}/selesai', [AppointmentController::class, 'complete'])->name('appointments.complete');
        Route::delete('/temujanji/{appointment}', [AppointmentController::class, 'destroy'])->name('appointments.destroy');

        // Tools: kick counter + contraction timer (work offline; sessions sync via POST)
        Route::get('/alat', [ToolsController::class, 'index'])->name('tools.index');
        Route::get('/alat/sepakan', [KickSessionController::class, 'index'])->name('kicks.index');
        Route::post('/alat/sepakan', [KickSessionController::class, 'store'])->name('kicks.store');
        Route::post('/alat/sepakan/ping', [KickSessionController::class, 'ping'])->middleware('throttle:90,1')->name('kicks.ping');
        Route::delete('/alat/sepakan/{kickSession}', [KickSessionController::class, 'destroy'])->whereNumber('kickSession')->name('kicks.destroy');
        Route::get('/alat/kontraksi', [ContractionSessionController::class, 'index'])->name('contractions.index');
        Route::post('/alat/kontraksi', [ContractionSessionController::class, 'store'])->name('contractions.store');
        Route::delete('/alat/kontraksi/{contractionSession}', [ContractionSessionController::class, 'destroy'])->whereNumber('contractionSession')->name('contractions.destroy');

        Route::get('/log', [HealthLogController::class, 'index'])->name('health-logs.index');
        Route::get('/log/baru', [HealthLogController::class, 'create'])->name('health-logs.create');
        Route::post('/log', [HealthLogController::class, 'store'])->name('health-logs.store');
        Route::get('/log/{healthLog}/ubah', [HealthLogController::class, 'edit'])->whereNumber('healthLog')->name('health-logs.edit');
        Route::put('/log/{healthLog}', [HealthLogController::class, 'update'])->whereNumber('healthLog')->name('health-logs.update');
        Route::delete('/log/{healthLog}', [HealthLogController::class, 'destroy'])->whereNumber('healthLog')->name('health-logs.destroy');

        Route::get('/minggu/{week?}', [WeekController::class, 'index'])->whereNumber('week')->name('weeks.index');

        Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('/profil', [ProfileController::class, 'update'])->name('profile.update');

        Route::put('/kehamilan/{pregnancy}', [PregnancyController::class, 'update'])->name('pregnancy.update');
        Route::post('/kehamilan/{pregnancy}/bersalin', [PregnancyController::class, 'deliver'])->name('pregnancy.deliver');
    });
});

require __DIR__.'/auth.php';
