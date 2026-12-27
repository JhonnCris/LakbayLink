<?php

namespace App\Domains\Administration;

use App\Domains\Business\BusinessAccess;
use App\Domains\Destinations\Models\Destination;
use App\Domains\Destinations\ResearchCity;
use App\Domains\Destinations\ReviewedPhotography;
use App\Domains\Shared\Security\SafeUrlValidator;
use App\Http\Controllers\Controller;
use App\Services\FirebasePush;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly SafeUrlValidator $urlValidator,
        private readonly DuplicateDetector $duplicates,
    ) {}

    public function overview(VisitorAnalyticsService $analytics, ResourceMonitoringService $resources): View
    {
        $publication = DB::table('destinations')->groupBy('publication_status')->selectRaw('publication_status, count(*) as total')->pluck('total', 'publication_status');
        $verification = DB::table('destinations')->groupBy('verification_status')->selectRaw('verification_status, count(*) as total')->pluck('total', 'verification_status');
        $registrations = DB::table('users')->orderByDesc('id')->limit(5)->get(['name', 'created_at']);
        $roles = DB::table('role_user')->join('roles', 'role_user.role_id', '=', 'roles.id')->groupBy('roles.name')->selectRaw('roles.name, count(distinct role_user.user_id) as total')->pluck('total', 'name');
        $applications = DB::table('business_requests')->whereIn('kind', ['new', 'claim'])->groupBy('status')->selectRaw('status, count(*) as total')->pluck('total', 'status');
        $counts = [
            'users' => DB::table('users')->count(),
            'published' => $publication['published'] ?? 0,
            'pending_review' => ($publication['draft'] ?? 0) + ($publication['pending_review'] ?? 0),
            'archived' => $publication['archived'] ?? 0,
            'sources' => DB::table('information_sources')->where('is_active', true)->count(),
            'duplicates' => DB::table('duplicate_candidates')->where('status', 'pending')->count(),
            'proposed_updates' => DB::table('proposed_updates')->where('status', 'pending')->count(),
            'failed_jobs' => DB::table('source_collection_jobs')->where('status', 'failed')->count(),
        ];

        $todayReport = $analytics->buildReport('today');
        $resourceSummary = $resources->collectOverview();

        $recentLogs = DB::table('audit_logs')
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        return view('admin.overview', [
            ...compact('publication', 'verification', 'registrations', 'roles', 'applications'),
            'counts' => $counts,
            'recentLogs' => $recentLogs,
            'todayMetrics' => $todayReport['metrics'],
            'resourceSummary' => $resourceSummary,
        ]);
    }

    public function research(ResearchCompletenessService $completeness): View
    {
        $staleDays = max(1, (int) config('lakbay.stale_evidence_days', 90));

        return view('admin.research', $completeness->buildDashboard($staleDays));
    }

    public function exportResearchBacklog(Request $request): RedirectResponse
    {
        $exitCode = Artisan::call('lakbay:export-research-backlog');

        $this->audit->log(
            'research.backlog_exported',
            Destination::class,
            0,
            ['exit_code' => $exitCode],
            $request
        );

        if ($exitCode !== 0) {
            return back()->withErrors(['export' => 'Unable to export research coordination files.']);
        }

        return back()->with('status', 'Updated catalog_snapshot.json, research_backlog.json, and coverage_gaps.json in research/exports/.');
    }

    public function queue(): View
    {
        $items = Destination::query()
            ->with(['city', 'primaryCategory', 'prices.unit', 'amenities', 'media', 'verificationRecords'])
            ->whereIn('publication_status', ['draft', 'pending_review'])
            ->orderBy('is_sample_data')
            ->orderByDesc('updated_at')
            ->get();

        $observationsByDestination = $items->isEmpty()
            ? collect()
            : DB::table('source_observations')
                ->whereIn('destination_id', $items->pluck('id'))
                ->orderByDesc('retrieved_at')
                ->get()
                ->groupBy('destination_id');

        return view('admin.queue', [
            'items' => $items,
            'observationsByDestination' => $observationsByDestination,
        ]);
    }

    public function catalog(Request $request): View
    {
        $status = (string) $request->query('status', '');
        $q = trim((string) $request->query('q', ''));

        $query = Destination::query()->with(['city', 'primaryCategory', 'prices.unit']);
        if ($status !== '') {
            $query->where('publication_status', $status);
        }
        if ($q !== '') {
            $query->where('official_name', 'like', "%{$q}%");
        }

        return view('admin.catalog', [
            'destinations' => $query->orderBy('official_name')->paginate(20)->withQueryString(),
            'statusFilter' => $status,
            'search' => $q,
        ]);
    }

    public function transitionPublication(Request $request, Destination $destination): RedirectResponse
    {
        $validated = $request->validate([
            'to_status' => ['required', 'in:published,draft,pending_review,archived'],
            'reason' => ['required_if:to_status,published', 'nullable', 'string', 'max:500'],
            'verified' => ['accepted_if:to_status,published'],
        ]);

        $toStatus = $validated['to_status'];

        DB::transaction(function () use ($request, $destination, $toStatus, $validated) {
            $destination = Destination::lockForUpdate()->findOrFail($destination->id);
            BusinessAccess::authorizeCatalogChange($request, $destination->id);
            $fromStatus = $destination->publication_status;
            if ($toStatus === 'published') {
                if (! in_array($fromStatus, ['draft', 'pending_review'], true)
                    || ! in_array($destination->operating_status, ['open', 'seasonal', 'unconfirmed'], true)
                    || $destination->verification_status === 'disputed'
                    || ! in_array($destination->city?->slug, ['davao-city', 'samal-island'], true)
                    || ! $destination->primary_category_id || blank($destination->address_line)
                    || blank($destination->official_name) || ($destination->is_sample_data && app()->environment('production'))) {
                    throw ValidationException::withMessages(['reason' => 'Resolve the listing status, identity, category and location before publishing.']);
                }
                if (DB::table('duplicate_candidates')->where('status', 'pending')
                    ->where(fn ($query) => $query->where('destination_a_id', $destination->id)->orWhere('destination_b_id', $destination->id))->exists()) {
                    throw ValidationException::withMessages(['reason' => 'Resolve pending duplicate matches before publishing.']);
                }
                DB::table('verification_records')->insert([
                    'destination_id' => $destination->id,
                    'reviewer_id' => $request->user()->id,
                    'status' => 'verified',
                    'evidence_notes' => $validated['reason'],
                    'reviewed_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                if ($destination->operating_status === 'unconfirmed') {
                    $destination->operating_status = 'open';
                }
            }
            $destination->forceFill([
                'publication_status' => $toStatus,
                'published_at' => $toStatus === 'published' ? now() : $destination->published_at,
                'verification_status' => $toStatus === 'published' ? 'verified' : $destination->verification_status,
                'last_verified_at' => $toStatus === 'published' ? now() : $destination->last_verified_at,
            ])->save();

            if ($toStatus === 'published') {
                app(ReviewedPhotography::class)->attach($destination);
            }

            DB::table('publication_records')->insert([
                'destination_id' => $destination->id,
                'actor_id' => $request->user()->id,
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'reason' => $validated['reason'] ?? null,
                'transitioned_at' => now(),
            ]);
            FirebasePush::savedPlace($destination->id);

            $this->audit->log(
                "destination.{$toStatus}",
                Destination::class,
                $destination->id,
                ['from' => $fromStatus, 'to' => $toStatus, 'reason' => $validated['reason'] ?? null],
                $request
            );
        });

        return back()->with('status', "Updated '{$destination->official_name}' to {$toStatus}.");
    }

    public function sources(): View
    {
        $sources = DB::table('information_sources')->orderBy('name')->get();
        $jobs = DB::table('source_collection_jobs')->orderByDesc('created_at')->limit(10)->get();

        return view('admin.sources', [
            'sources' => $sources,
            'jobs' => $jobs,
        ]);
    }

    public function storeSource(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'source_type' => ['required', 'in:official_tourism,lgu,official_website,licensed_dataset,admin_submission,secondary'],
            'base_url' => ['required', 'string', 'max:500'],
            'reliability_tier' => ['required', 'in:authoritative,high,standard,low'],
        ]);

        if (! $this->urlValidator->isAllowed($validated['base_url'])) {
            return back()->withErrors([
                'base_url' => 'This URL is not permitted (only public HTTP/HTTPS URLs are allowed).',
            ])->withInput();
        }

        $id = DB::table('information_sources')->insertGetId([
            'name' => $validated['name'],
            'source_type' => $validated['source_type'],
            'base_url' => $validated['base_url'],
            'reliability_tier' => $validated['reliability_tier'],
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->audit->log('source.created', 'information_source', $id, $validated, $request);

        return back()->with('status', 'Information source registered.');
    }

    public function toggleSource(Request $request, int $id): RedirectResponse
    {
        $source = DB::table('information_sources')->where('id', $id)->firstOrFail();
        $next = ! $source->is_active;

        DB::table('information_sources')->where('id', $id)->update([
            'is_active' => $next,
            'updated_at' => now(),
        ]);

        $this->audit->log($next ? 'source.enabled' : 'source.disabled', 'information_source', $id, ['is_active' => $next], $request);

        return back()->with('status', $next ? 'Source enabled.' : 'Source disabled.');
    }

    public function duplicates(): View
    {
        $pending = DB::table('duplicate_candidates')
            ->where('status', 'pending')
            ->get();
        $ids = $pending->pluck('destination_a_id')->merge($pending->pluck('destination_b_id'))->unique();
        $destinations = Destination::whereKey($ids)->get()->keyBy('id');
        foreach ($pending as $row) {
            $row->a = $destinations->get($row->destination_a_id);
            $row->b = $destinations->get($row->destination_b_id);
        }

        return view('admin.duplicates', ['candidates' => $pending]);
    }

    public function scanDuplicates(Request $request): RedirectResponse
    {
        $found = $this->duplicates->detect();
        $inserted = 0;

        foreach ($found as $m) {
            $inserted += DB::table('duplicate_candidates')->insertOrIgnore([
                'destination_a_id' => $m['a_id'],
                'destination_b_id' => $m['b_id'],
                'similarity_reason' => $m['reason'],
                'status' => 'pending',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->audit->log('duplicates.scanned', 'duplicate_candidates', null, ['found' => count($found), 'new' => $inserted], $request);

        return back()->with('status', "Duplicate scan complete: {$inserted} new candidate(s) flagged for review.");
    }

    public function resolveDuplicate(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate(['resolution' => ['required', 'in:separate,merged']]);
        DB::table('duplicate_candidates')->where('id', $id)->update([
            'status' => $validated['resolution'],
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'updated_at' => now(),
        ]);

        $this->audit->log('duplicate.resolved', 'duplicate_candidate', $id, $validated, $request);

        return back()->with('status', 'Duplicate candidate marked as '.$validated['resolution'].'.');
    }

    public function auditLogs(): View
    {
        $logs = DB::table('audit_logs')->orderByDesc('created_at')->paginate(30);

        return view('admin.audit', ['logs' => $logs]);
    }

    public function runCollection(Request $request, int $id, SourceCollectionService $collector): RedirectResponse
    {
        $result = $collector->collect($id, null, 'text/html', $request->user()->id);

        if ($result['status'] === 'failed') {
            return back()->withErrors(['collection' => 'Collection failed: '.$result['error']]);
        }

        return back()->with('status', "Collection completed: {$result['discovered']} discovered, {$result['extracted']} extracted, {$result['proposed_updates']} proposed update(s).");
    }

    public function proposedUpdates(): View
    {
        $updates = DB::table('proposed_updates')
            ->where('status', 'pending')
            ->orderByDesc('created_at')
            ->get();
        $destinations = Destination::whereKey($updates->pluck('destination_id')->unique())->get()->keyBy('id');
        foreach ($updates as $row) {
            $row->destination = $destinations->get($row->destination_id);
        }

        return view('admin.updates', ['updates' => $updates]);
    }

    public function resolveUpdate(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate(['decision' => ['required', 'in:approve,reject']]);
        DB::transaction(function () use ($request, $id, $validated) {
            $update = DB::table('proposed_updates')->where('id', $id)->lockForUpdate()->firstOrFail();
            abort_unless($update->status === 'pending', 409, 'This proposal has already been reviewed.');
            if ($validated['decision'] === 'approve') {
                $destination = Destination::lockForUpdate()->findOrFail($update->destination_id);
                BusinessAccess::authorizeCatalogChange($request, $destination->id);
                $field = $update->field_name;
                $value = trim((string) $update->proposed_value);
                $valid = match ($field) {
                    'summary' => true,
                    'address_line' => mb_strlen($value) <= 255 && ResearchCity::fromAddress($value) === $destination->city->slug,
                    'contact_phone' => mb_strlen($value) <= 64,
                    'official_website_url' => mb_strlen($value) <= 500 && $this->urlValidator->isAllowed($value),
                    default => false,
                };
                abort_unless($valid && $value !== '', 422, 'Invalid proposed field or value.');
                abort_unless(trim((string) $destination->{$field}) === (string) $update->current_value, 409, 'The listing changed after collection.');
                $destination->update([$field => $value]);
            }

            DB::table('proposed_updates')->where('id', $update->id)->update([
                'status' => $validated['decision'] === 'approve' ? 'approved' : 'rejected',
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'updated_at' => now(),
            ]);

            $this->audit->log(
                'proposed_update.'.$validated['decision'],
                Destination::class,
                (int) $update->destination_id,
                ['field' => $update->field_name, 'from' => $update->current_value, 'to' => $update->proposed_value],
                $request
            );
        });

        return back()->with('status', $validated['decision'] === 'approve' ? 'Proposed update approved.' : 'Proposed update rejected.');
    }

    public function security(Request $request, TotpMfaService $totp): View
    {
        $user = $request->user();
        $pendingSecret = $request->session()->get('admin_mfa_pending_secret');
        if (! $user->mfa_enabled && ! $pendingSecret) {
            $pendingSecret = $totp->generateSecret();
            $request->session()->put('admin_mfa_pending_secret', $pendingSecret);
        }

        return view('admin.security', [
            'user' => $user,
            'pendingSecret' => $pendingSecret,
            'provisioningUri' => $pendingSecret ? $totp->provisioningUri($user->email, $pendingSecret) : null,
        ]);
    }

    public function enableMfa(Request $request, TotpMfaService $totp): RedirectResponse
    {
        $validated = $request->validate(['code' => ['required', 'string', 'size:6']]);
        $pendingSecret = (string) $request->session()->get('admin_mfa_pending_secret', '');

        if ($pendingSecret === '' || ! $totp->verifyCode($pendingSecret, $validated['code'])) {
            return back()->withErrors(['code' => 'Invalid 6-digit authentication code. Please try again.']);
        }

        $codes = $totp->generateRecoveryCodes(8);
        $user = $request->user();
        $user->forceFill([
            'mfa_enabled' => true,
            'totp_secret' => $totp->encryptSecret($pendingSecret),
            'mfa_recovery_codes' => $codes['hashed'],
        ])->save();

        $request->session()->forget('admin_mfa_pending_secret');
        $request->session()->put('admin_mfa_verified', true);

        $this->audit->log('admin.mfa_enabled', 'user', $user->id, null, $request);

        return back()
            ->with('status', 'Two-factor authentication (TOTP) enabled. Save these recovery codes safely — they will only be shown once.')
            ->with('recovery_codes', $codes['plain']);
    }

    public function disableMfa(Request $request): RedirectResponse
    {
        $request->validate(['password' => ['required', 'current_password']]);
        $user = $request->user();
        $user->forceFill([
            'mfa_enabled' => false,
            'totp_secret' => null,
            'mfa_recovery_codes' => null,
        ])->save();

        $this->audit->log('admin.mfa_disabled', 'user', $user->id, null, $request);

        return back()->with('status', 'Two-factor authentication disabled.');
    }

    public function showMfaChallenge(): View
    {
        return view('admin.mfa-challenge');
    }

    public function verifyMfaChallenge(Request $request, TotpMfaService $totp): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:32'],
        ]);

        $user = $request->user();
        $raw = trim($validated['code']);

        // 1. Check 6-digit TOTP code
        if ($user->totp_secret && strlen(preg_replace('/\D+/', '', $raw) ?? '') === 6) {
            $secret = $totp->decryptSecret($user->totp_secret);
            if ($totp->verifyCode($secret, $raw)) {
                $request->session()->put('admin_mfa_verified', true);
                $request->session()->regenerate();
                $this->audit->log('admin.mfa_challenge_passed', 'user', $user->id, ['method' => 'totp'], $request);

                return redirect()->route('admin.overview');
            }
        }

        // Check the expensive hash before taking a row lock, then recheck membership under lock.
        foreach ($user->mfa_recovery_codes ?? [] as $hash) {
            if (Hash::check($raw, $hash)) {
                $consumed = DB::transaction(function () use ($user, $hash, $request): bool {
                    $current = $user->newQuery()->lockForUpdate()->findOrFail($user->id);
                    $codes = $current->mfa_recovery_codes ?? [];
                    $index = array_search($hash, $codes, true);
                    if (! $current->mfa_enabled || $index === false) {
                        return false;
                    }

                    unset($codes[$index]);
                    $current->forceFill(['mfa_recovery_codes' => array_values($codes)])->saveOrFail();
                    $this->audit->log('admin.mfa_recovery_used', 'user', $current->id, ['remaining' => count($codes)], $request);

                    return true;
                });
                if (! $consumed) {
                    break;
                }
                $request->session()->put('admin_mfa_verified', true);
                $request->session()->regenerate();

                return redirect()->route('admin.overview')->with('status', 'Recovery code accepted. Consider regenerating codes under Security & MFA.');
            }
        }

        $this->audit->log('admin.mfa_challenge_failed', 'user', $user->id, null, $request);

        return back()->withErrors(['code' => 'Invalid authentication or recovery code.']);
    }
}
