<?php

use App\Domains\Administration\AdminController;
use App\Domains\Administration\AnalyticsAndResourcesController;
use App\Domains\Administration\CatalogEditorController;
use App\Domains\Administration\EnsureAdminRole;
use App\Domains\Administration\PhotographyReviewController;
use App\Domains\Administration\ResearchImportController;
use App\Domains\Business\BusinessAccess;
use App\Domains\Business\BusinessController;
use App\Domains\Business\ReviewController;
use App\Domains\Destinations\Models\Destination;
use App\Domains\Discovery\DiscoveryController;
use App\Domains\Recommendation\PreferenceInterpreter;
use App\Domains\Shared\Http\PreferencesController;
use App\Domains\TripPlanning\AuthController;
use App\Domains\TripPlanning\SavedDestinationController;
use App\Domains\TripPlanning\TripController;
use App\Http\Controllers\AdminAccountsController;
use App\Http\Controllers\CircleController;
use App\Http\Controllers\CircleLocationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PrivateComplaintController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/robots.txt', function () {
    $rules = config('app.public_access')
        ? "Allow: /\nSitemap: ".rtrim(config('app.url'), '/').'/sitemap.xml'
        : 'Disallow: /';

    return response("User-agent: *\n".$rules."\n")->header('Content-Type', 'text/plain; charset=UTF-8');
})->name('robots');

Route::get('/sitemap.xml', function () {
    abort_unless(config('app.public_access'), 404);
    $paths = [route('home', [], false), route('explore', [], false)];
    foreach (Destination::published()->where('is_sample_data', false)->orderBy('id')->pluck('slug') as $slug) {
        $paths[] = route('destinations.show', ['slug' => $slug], false);
    }

    return response()->view('sitemap', compact('paths'))->header('Content-Type', 'application/xml');
})->name('sitemap');

// Public discovery (zero registration required)
Route::get('/', [DiscoveryController::class, 'home'])->name('home');
Route::post('/privacy/analytics', function (Request $request) {
    $choice = $request->validate(['choice' => 'required|string|in:accept,reject'])['choice'];
    $response = $request->expectsJson() ? response()->json(['choice' => $choice]) : redirect()->route('info.privacy');
    $response->cookie('ll_analytics', $choice, 90 * 1440, '/', null, $request->isSecure(), true, false, 'Lax');

    return $choice === 'reject' ? $response->withoutCookie('ll_vid') : $response;
})->name('info.analytics');
Route::post('/preferences', [PreferencesController::class, 'update'])->name('preferences.update');
Route::get('/my-trips', [TripController::class, 'guest'])->name('trips.guest');

Route::middleware('throttle:60,1')->group(function () {
    Route::get('/explore', [DiscoveryController::class, 'explore'])->name('explore');
    Route::get('/compare', [DiscoveryController::class, 'compare'])->name('compare');
    Route::get('/api/destinations/{slug}/preview', [DiscoveryController::class, 'preview'])->name('api.destinations.preview');
    Route::get('/api/interpret', fn (Request $request, PreferenceInterpreter $interpreter) => response()->json($interpreter->interpret((string) $request->query('q', '')))
    )->name('api.interpret');
});

Route::get('/destinations/{slug}', [DiscoveryController::class, 'show'])->name('destinations.show');

// Informational & transparency pages
Route::view('/about', 'info.about')->name('info.about');

Route::view('/how-recommendations-work', 'info.page', [
    'kicker' => 'Transparency',
    'title' => 'How recommendations work',
    'paragraphs' => [
        'We check the location, budget and amenities you ask for before sorting places by how closely they match your preferences.',
        'If we can’t confirm a detail you need, we show those places separately. Businesses can’t pay for a higher ranking.',
    ],
])->name('info.recommendations');

Route::view('/information-verification', 'info.page', [
    'kicker' => 'Travel information',
    'title' => 'How we check destination details',
    'paragraphs' => [
        'Look under “Sources and travel information” on a destination page for references and the date of the last check, when available. We flag missing information about prices, opening hours and accessibility.',
        'Before you travel, check current prices and hours with the destination. Ask about accessibility or any arrangements you need for your visit.',
    ],
])->name('info.verification');

Route::view('/privacy', 'info.page', ['notice' => 'privacy'])->name('info.privacy');

Route::view('/terms', 'info.page', ['notice' => 'terms'])->name('info.terms');

Route::post('/report-issue/private', [PrivateComplaintController::class, 'store'])
    ->middleware('throttle:5,60,private-complaints-')->name('info.complaints.store');

Route::view('/report-issue', 'info.page', ['notice' => 'report'])->name('info.report');

// Optional read-only shared itinerary (unindexed, unguessable token)
Route::get('/shared/{token}', [TripController::class, 'viewShared'])
    ->middleware('throttle:60,1')
    ->name('trips.shared');

// Minimal tourist authentication
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.submit');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:10,1')->name('password.update');
});

Route::get('/listing-photos/{id}', [BusinessController::class, 'photo'])->whereNumber('id')->name('business.photo');
Route::middleware('auth')->group(function () {
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/device', [NotificationController::class, 'device'])->middleware('throttle:12,1')->name('notifications.device');
    Route::delete('/notifications/device', [NotificationController::class, 'forget'])->name('notifications.forget');
    Route::post('/notifications/read', [NotificationController::class, 'read'])->name('notifications.read');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/verification-notification', [AuthController::class, 'resendVerification'])->middleware('throttle:6,1')->name('verification.send');
    Route::view('/profile', 'auth.profile')->name('profile.show');
    Route::view('/profile/edit', 'auth.profile')->name('profile.edit');
    Route::view('/account/security', 'auth.security')->name('account.security');
    Route::patch('/profile', [AuthController::class, 'updateProfile'])->middleware('throttle:10,1')->name('profile.update');
    Route::get('/account', [AuthController::class, 'account'])->name('account');
    Route::delete('/account', [AuthController::class, 'destroyAccount'])->name('account.destroy');

    Route::post('/business/join', [BusinessController::class, 'join'])->middleware([BusinessAccess::class.':join', 'throttle:5,1,business-join-'])->name('business.join');
    Route::prefix('business')->name('business.')->middleware(BusinessAccess::class)->group(function () {
        Route::get('/', [BusinessController::class, 'index'])->name('index');
        Route::post('/profile', [BusinessController::class, 'profile'])->middleware('throttle:10,1,business-profile-')->name('profile');
        Route::get('/listing/{id?}', [BusinessController::class, 'form'])->whereNumber('id')->name('form');
        Route::post('/submit', [BusinessController::class, 'store'])->middleware('throttle:8,1,business-submit-')->name('submit');
    });

});

Route::middleware(['auth', 'verified:account'])->group(function () {
    if (config('circles.enabled')) {
        Route::get('/circles', [CircleController::class, 'index'])->name('circles.index');
        Route::get('/circles/locations', [CircleLocationController::class, 'index'])->middleware('throttle:30,1,circle-read')->name('circles.locations');
        Route::post('/circles/locations/{action}', [CircleLocationController::class, 'change'])->whereIn('action', ['start', 'update', 'extend'])->middleware('throttle:180,1,circle-write')->name('circles.sharing');
        Route::post('/circles/locations/{stopAction}', [CircleLocationController::class, 'change'])->whereIn('stopAction', ['stop', 'stop-all'])->middleware('throttle:60,1,circle-stop')->name('circles.stop');
        Route::post('/circles/{action}', [CircleController::class, 'change'])->middleware('throttle:12,1,circle-admin')->name('circles.change');

    }
    // Saved places
    Route::get('/recent', [SavedDestinationController::class, 'index'])->name('recent.index');
    Route::delete('/recent/{id?}', [SavedDestinationController::class, 'forgetRecent'])->whereNumber('id')->name('recent.destroy');
    Route::get('/saved', [SavedDestinationController::class, 'index'])->name('saved.index');
    Route::post('/api/saved/{slug}/toggle', [SavedDestinationController::class, 'toggle'])->name('saved.toggle');
    Route::post('/api/saved/merge', [SavedDestinationController::class, 'mergeGuest'])->name('saved.merge');
    Route::delete('/saved/{slug}', [SavedDestinationController::class, 'destroy'])->name('saved.destroy');

    // My Trips & Itinerary Timeline
    Route::get('/trips', [TripController::class, 'index'])->name('trips.index');
    Route::post('/api/trips/merge-guest', [TripController::class, 'mergeGuest'])->name('trips.merge');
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
        Route::prefix('business')->middleware(BusinessAccess::class.':admin')->group(function () {
            Route::get('/', [ReviewController::class, 'index'])->name('business');
            Route::get('/requests/{id}/{type}', [ReviewController::class, 'evidence'])->whereNumber('id')->middleware('throttle:40,1,business-evidence-')->name('business.evidence');
            Route::post('/requests/{id}', [ReviewController::class, 'decide'])->whereNumber('id')->name('business.decide');
            Route::post('/control/{target}/{id}', [ReviewController::class, 'control'])->whereIn('target', ['account', 'listing'])->whereNumber('id')->name('business.control');
        });
        Route::get('/', [AdminController::class, 'overview'])->name('overview');
        Route::middleware(BusinessAccess::class.':admin')->group(function () {
            Route::get('/complaints', [PrivateComplaintController::class, 'index'])->name('complaints');
            Route::post('/complaints/{id}', [PrivateComplaintController::class, 'resolve'])->whereNumber('id')->name('complaints.resolve');
            Route::get('/accounts', [AdminAccountsController::class, 'index'])->name('accounts');
            Route::post('/accounts/{id}', [AdminAccountsController::class, 'control'])->whereNumber('id')->middleware('throttle:15,1')->name('accounts.control');
            Route::get('/operations', [AdminAccountsController::class, 'operations'])->name('operations');
        });
        Route::get('/analytics', [AnalyticsAndResourcesController::class, 'analytics'])->name('analytics');
        Route::get('/analytics/export', [AnalyticsAndResourcesController::class, 'exportAnalyticsCsv'])->name('analytics.export');
        Route::get('/resources', [AnalyticsAndResourcesController::class, 'resources'])->name('resources');
        Route::post('/resources/snapshot', [AnalyticsAndResourcesController::class, 'captureSnapshot'])->name('resources.snapshot');
        Route::post('/resources/{serviceKey}/config', [AnalyticsAndResourcesController::class, 'updateQuotaConfig'])->name('resources.config');
        Route::get('/queue', [AdminController::class, 'queue'])->name('queue');
        Route::get('/research', [AdminController::class, 'research'])->name('research');
        Route::get('/research/photos', [PhotographyReviewController::class, 'index'])->name('photos');
        Route::post('/research/photos/{key}', [PhotographyReviewController::class, 'review'])->name('photos.review');
        Route::get('/research/import', [ResearchImportController::class, 'index'])->name('research.import');
        Route::post('/research/import', [ResearchImportController::class, 'preview'])->middleware('throttle:10,1')->name('research.preview');
        Route::post('/research/confirm', [ResearchImportController::class, 'confirm'])->name('research.confirm');
        Route::post('/research/export', [AdminController::class, 'exportResearchBacklog'])->name('research.export');
        Route::get('/catalog', [AdminController::class, 'catalog'])->name('catalog');
        Route::get('/catalog/draft/{destination?}', [CatalogEditorController::class, 'edit'])->name('draft.edit');
        Route::post('/catalog/draft/{destination?}', [CatalogEditorController::class, 'save'])->name('draft.save');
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
