<?php

use App\Domains\Administration\AdminController;
use App\Domains\Administration\AnalyticsAndResourcesController;
use App\Domains\Administration\EnsureAdminRole;
use App\Domains\Discovery\DiscoveryController;
use App\Domains\Recommendation\PreferenceInterpreter;
use App\Domains\Shared\Http\PreferencesController;
use App\Domains\TripPlanning\AuthController;
use App\Domains\TripPlanning\SavedDestinationController;
use App\Domains\TripPlanning\TripController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Public discovery (zero registration required)
Route::get('/', [DiscoveryController::class, 'home'])->name('home');
Route::post('/preferences', [PreferencesController::class, 'update'])->name('preferences.update');
Route::get('/my-trips', fn () => auth()->check() ? redirect()->route('trips.index') : view('trips.guest'))->name('trips.guest');

Route::middleware('throttle:60,1')->group(function () {
    Route::get('/explore', [DiscoveryController::class, 'explore'])->name('explore');
    Route::get('/compare', [DiscoveryController::class, 'compare'])->name('compare');
    Route::get('/api/destinations/{slug}/preview', [DiscoveryController::class, 'preview'])->name('api.destinations.preview');
    Route::get('/api/interpret', fn (Request $request, PreferenceInterpreter $interpreter) =>
        response()->json($interpreter->interpret((string) $request->query('q', '')))
    )->name('api.interpret');
});

Route::get('/destinations/{slug}', [DiscoveryController::class, 'show'])->name('destinations.show');

// Optional read-only shared itinerary (unindexed, unguessable token)
Route::get('/shared/{token}', [TripController::class, 'viewShared'])
    ->middleware('throttle:60,1')
    ->name('trips.shared');

// Minimal tourist authentication
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:10,1')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/verification-notification', [AuthController::class, 'resendVerification'])->middleware('throttle:6,1')->name('verification.send');
    Route::get('/account', [AuthController::class, 'account'])->name('account');
    Route::delete('/account', [AuthController::class, 'destroyAccount'])->name('account.destroy');

    // Saved places
    Route::get('/saved', [SavedDestinationController::class, 'index'])->name('saved.index');
    Route::post('/api/saved/{slug}/toggle', [SavedDestinationController::class, 'toggle'])->name('saved.toggle');
    Route::post('/api/saved/merge', [SavedDestinationController::class, 'mergeGuest'])->name('saved.merge');
    Route::delete('/saved/{slug}', [SavedDestinationController::class, 'destroy'])->name('saved.destroy');

    // My Trips & Itinerary Timeline
    Route::get('/trips', [TripController::class, 'index'])->name('trips.index');
    Route::post('/trips', [TripController::class, 'store'])->name('trips.store');
    Route::get('/trips/{trip}', [TripController::class, 'show'])->name('trips.show');
    Route::put('/trips/{trip}', [TripController::class, 'update'])->name('trips.update');
    Route::post('/trips/{trip}/duplicate', [TripController::class, 'duplicate'])->name('trips.duplicate');
    Route::post('/trips/{trip}/archive', [TripController::class, 'toggleArchive'])->name('trips.archive');
    Route::delete('/trips/{trip}', [TripController::class, 'destroy'])->name('trips.destroy');
    Route::get('/trips/{trip}/print', [TripController::class, 'printView'])->name('trips.print');

    Route::post('/trips/{trip}/days', [TripController::class, 'addDay'])->name('trips.days.store');
    Route::post('/trips/{trip}/activities', [TripController::class, 'addActivity'])->name('trips.activities.store');
    Route::post('/trips/{trip}/activities/{activity}/move', [TripController::class, 'moveActivity'])->name('trips.activities.move');
    Route::post('/trips/{trip}/activities/{activity}/override-cost', [TripController::class, 'overrideActivityCost'])->name('trips.activities.override');
    Route::delete('/trips/{trip}/activities/{activity}', [TripController::class, 'removeActivity'])->name('trips.activities.destroy');
    Route::post('/trips/{trip}/share', [TripController::class, 'updateShare'])->name('trips.share');
});

// Separate Administration & Information Verification Portal (RBAC enforced)
Route::prefix('admin')
    ->middleware(['auth', EnsureAdminRole::class])
    ->name('admin.')
    ->group(function () {
        Route::get('/', [AdminController::class, 'overview'])->name('overview');
        Route::get('/analytics', [AnalyticsAndResourcesController::class, 'analytics'])->name('analytics');
        Route::get('/analytics/export', [AnalyticsAndResourcesController::class, 'exportAnalyticsCsv'])->name('analytics.export');
        Route::get('/resources', [AnalyticsAndResourcesController::class, 'resources'])->name('resources');
        Route::post('/resources/snapshot', [AnalyticsAndResourcesController::class, 'captureSnapshot'])->name('resources.snapshot');
        Route::post('/resources/{serviceKey}/config', [AnalyticsAndResourcesController::class, 'updateQuotaConfig'])->name('resources.config');
        Route::get('/queue', [AdminController::class, 'queue'])->name('queue');
        Route::get('/catalog', [AdminController::class, 'catalog'])->name('catalog');
        Route::post('/destinations/{destination}/publication', [AdminController::class, 'transitionPublication'])->name('destinations.publication');
        Route::get('/sources', [AdminController::class, 'sources'])->name('sources');
        Route::post('/sources', [AdminController::class, 'storeSource'])->name('sources.store');
        Route::post('/sources/{id}/collect', [AdminController::class, 'runCollection'])->name('sources.collect');
        Route::post('/sources/{id}/toggle', [AdminController::class, 'toggleSource'])->name('sources.toggle');
        Route::get('/updates', [AdminController::class, 'proposedUpdates'])->name('updates');
        Route::post('/updates/{id}/resolve', [AdminController::class, 'resolveUpdate'])->name('updates.resolve');
        Route::get('/duplicates', [AdminController::class, 'duplicates'])->name('duplicates');
        Route::post('/duplicates/scan', [AdminController::class, 'scanDuplicates'])->name('duplicates.scan');
        Route::post('/duplicates/{id}/resolve', [AdminController::class, 'resolveDuplicate'])->name('duplicates.resolve');
        Route::get('/audit', [AdminController::class, 'auditLogs'])->name('audit');
        Route::get('/security', [AdminController::class, 'security'])->name('security');
        Route::post('/security/enable', [AdminController::class, 'enableMfa'])->name('security.enable');
        Route::post('/security/disable', [AdminController::class, 'disableMfa'])->name('security.disable');
        Route::get('/mfa-challenge', [AdminController::class, 'showMfaChallenge'])->name('mfa.challenge');
        Route::post('/mfa-challenge', [AdminController::class, 'verifyMfaChallenge'])->middleware('throttle:10,1')->name('mfa.verify');
    });
