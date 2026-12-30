<?php

namespace App\Domains\Business;

use App\Domains\Administration\AuditLogger;
use App\Domains\Destinations\Models\Destination;
use App\Http\Requests\BusinessSubmissionRequest;
use App\Models\User;
use App\Notifications\BusinessDecision;
use App\Notifications\BusinessSubmission;
use App\Services\FirebasePush;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ListingWorkflow
{
    public function __construct(private readonly ListingPublisher $publisher, private readonly AuditLogger $audit) {}

    public static function version(Destination $place, ?object $owner): string
    {
        $state = [$place->getRawOriginal(), $owner?->revision];
        foreach (['destination_prices' => 'id', 'operating_hours' => 'day_of_week', 'destination_amenities' => 'amenity_id'] as $table => $order) {
            $state[] = DB::table($table)->where('destination_id', $place->id)->orderBy($order)->get();
        }

        return hash('sha256', json_encode($state, JSON_THROW_ON_ERROR));
    }

    public static function ownership(int $id): ?object
    {
        return DB::table('business_ownerships')->where('destination_id', $id)->first();
    }

    public static function assertOwner(?object $owner, int $id): void
    {
        abort_unless($owner && $owner->user_id === $id && $owner->status === 'active', 403);
    }

    public static function account(int $id): User
    {
        $user = User::lockForUpdate()->findOrFail($id);
        abort_unless(BusinessAccess::enrolled($id) && $user->hasVerifiedEmail() && ! $user->business_suspended_at && ! $user->suspended_at, 403);

        return $user;
    }

    public function submit(BusinessSubmissionRequest $request): void
    {
        $data = $request->proposal();
        if ($request->hasFile('photo')) {
            $data['photo_authorized'] = true;
        }
        $kind = $request->input('kind');
        $userId = $request->user()->id;
        $proof = $request->hasFile('proof') ? Crypt::encryptString(PrivateImages::read($request->file('proof'), 'proof')) : null;
        $photo = $request->hasFile('photo') ? PrivateImages::read($request->file('photo'), 'photo') : null;
        DB::transaction(function () use ($userId, $kind, $data, $request, $photo, $proof) {
            self::account($userId);
            abort_if(DB::table('business_requests')->where('user_id', $userId)->whereNotNull('pending_key')->count() >= 12, 429);
            $place = $kind === 'new' ? null : Destination::where('is_sample_data', false)->where('publication_status', 'published')->lockForUpdate()->findOrFail($request->integer('destination_id'));
            $owner = $place ? self::ownership($place->id) : null;
            $version = $place ? self::version($place, $owner) : null;
            $status = 'pending';
            if (! empty($data['remove_photo'])) {
                abort_unless($kind === 'revision' && $owner?->user_id === $userId && DB::table('business_requests')->where('destination_id', $place->id)->where('status', 'approved')->whereNotNull('photo')->where('id', $data['remove_photo'])->exists(), 403);
            }
            if ($kind === 'claim') {
                abort_if($owner?->user_id === $userId, 409);
                if ($owner?->user_id || DB::table('business_requests')->where('destination_id', $place->id)->where('kind', 'claim')->whereIn('status', ['pending', 'disputed'])->exists()) {
                    $status = 'disputed';
                    DB::table('business_requests')->where('destination_id', $place->id)->where('kind', 'claim')->where('status', 'pending')->update(['status' => 'disputed', 'updated_at' => now()]);
                }
            } else {
                if ($place) {
                    self::assertOwner($owner, $userId);
                    abort_unless(hash_equals($version, $request->input('version')), 409, __('business.stale'));
                }
                $city = $this->publisher->checkIdentity($data, $place);
            }
            $key = hash('sha256', match ($kind) {
                'new' => 'new:'.$city.':'.$this->publisher->identity($data['official_name']),
                'claim' => "claim:{$userId}:{$place->id}",
                default => "revision:{$place->id}",
            });
            if (DB::table('business_requests')->where('pending_key', $key)->exists()) {
                throw ValidationException::withMessages(['kind' => __('business.pending')]);
            }
            $id = DB::table('business_requests')->insertGetId([
                'user_id' => $userId, 'kind' => $kind, 'status' => $status, 'pending_key' => $key, 'destination_id' => $place?->id,
                'version' => $version, 'proposal' => json_encode($data, JSON_THROW_ON_ERROR), 'proof' => $proof, 'photo' => $photo,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $this->audit->log('business.submitted', 'business_request', $id, ['kind' => $kind, 'status' => $status], $request, null, 'business_owner');
            DB::afterCommit(function () use ($userId, $id): void {
                $recipients = User::whereNotNull('email_verified_at')->whereNull('suspended_at')
                    ->where(function ($query) use ($userId) {
                        $query->whereKey($userId)->orWhereIn('id', DB::table('role_user')
                            ->join('roles', 'roles.id', '=', 'role_user.role_id')
                            ->where('roles.name', 'admin')->select('role_user.user_id'));
                    })->get();
                foreach ($recipients as $recipient) {
                    FirebasePush::notify($recipient->id);
                    try {
                        $recipient->notify(new BusinessSubmission($recipient->id !== $userId));
                    } catch (\Throwable) {
                        logger()->warning('Business submission email failed', ['request_id' => $id]);
                    }
                }
            });
        }, 3);
    }

    public static function cancelRevisions(int $id): void
    {
        DB::table('business_requests')->where('destination_id', $id)->where('kind', 'revision')->whereIn('status', ['pending', 'disputed'])
            ->update(['pending_key' => null, 'status' => 'expired', 'photo' => null, 'updated_at' => now()]);
    }

    public function decide(Request $request, int $id): void
    {
        $input = $request->validate(['decision' => ['required', 'in:approve,reject,revise,dispute'], 'feedback' => ['required', 'string', 'max:800'], 'confirmed' => ['accepted_if:decision,approve']]);
        $reviewer = $request->user()->id;
        $row = DB::table('business_requests')->find($id, ['user_id', 'destination_id']);
        abort_unless(is_object($row) && $row->user_id, 404);
        abort_if($row->user_id === $reviewer, 403);
        DB::transaction(function () use ($row, $reviewer, $id, $request, $input) {
            $approval = $input['decision'] === 'approve';
            if ($approval) {
                if (DB::connection()->getDriverName() === 'pgsql') {
                    abort_unless(DB::selectOne("select pg_try_advisory_xact_lock(hashtext('lakbaylink'), hashtext('import-research')) as acquired")->acquired, 409, 'Research import in progress. Retry after it finishes.');
                }
                self::account($row->user_id);
            }
            $place = $row->destination_id ? Destination::lockForUpdate()->findOrFail($row->destination_id) : null;
            $submission = DB::table('business_requests')->lockForUpdate()->find($id);
            abort_unless(is_object($submission) && $submission->user_id === $row->user_id && in_array($submission->status, ['pending', 'disputed'], true), 409);
            if ($approval && $submission->status === 'disputed' && $submission->kind !== 'claim') {
                abort(409, 'Return the disputed information for revision before approval.');
            }
            $status = match ($input['decision']) {
                'approve' => 'approved','revise' => 'changes_requested','dispute' => 'disputed',default => 'rejected'
            };
            if ($approval) {
                abort_if(now()->subDays(30)->gte($submission->created_at), 409, 'Submission expired.');
                $place = $this->approve($submission, $place, $reviewer, $request);
            }
            $changes = ['status' => $status, 'feedback' => $input['feedback'], 'reviewer_id' => $reviewer, 'reviewed_at' => now(), 'updated_at' => now(), 'destination_id' => $place?->id];
            if ($status !== 'disputed') {
                FirebasePush::notify($row->user_id);
                $changes += ['pending_key' => null, 'proof' => null];
                if (! $approval) {
                    $changes['photo'] = null;
                }
            }
            DB::table('business_requests')->where('id', $id)->update($changes);
            $this->audit->log('business.'.$status, 'business_request', $id, ['destination' => $place?->id, 'applicant' => $row->user_id], $request);
            if ($status !== 'disputed') {
                DB::afterCommit(function () use ($row, $id, $status): void {
                    try {
                        $applicant = User::find($row->user_id);
                        if ($applicant?->hasVerifiedEmail()) {
                            $applicant->notify(new BusinessDecision($status));
                        }
                    } catch (\Throwable) {
                        logger()->warning('Business review notification failed', ['request_id' => $id]);
                    }
                });
            }
        }, 3);
    }

    private function approve(object $row, ?Destination $place, int $reviewer, Request $request): Destination
    {
        $owner = $place ? self::ownership($place->id) : null;
        if ($place) {
            abort_unless(! $place->is_sample_data && $place->publication_status === 'published' && $place->verification_status !== 'disputed' && in_array($place->city?->slug, ['samal-island', 'davao-city'], true), 409);
            abort_if(DB::table('duplicate_candidates')->where('status', 'pending')->where(fn ($q) => $q->where('destination_a_id', $place->id)->orWhere('destination_b_id', $place->id))->exists(), 409);
            abort_unless(hash_equals($row->version, self::version($place, $owner)), 409, __('business.stale'));
        }
        if ($row->kind === 'revision') {
            self::assertOwner($owner, $row->user_id);
        } else {
            abort_unless($row->proof, 409);
            if ($owner?->user_id) {
                abort_unless($row->kind === 'claim' && $row->status === 'disputed' && $request->boolean('transfer') && $reviewer !== $owner->user_id, 409);
                self::cancelRevisions($place->id);
                $this->audit->log('business.transferred', 'destination', $place->id, ['from' => $owner->user_id, 'to' => $row->user_id, 'request' => $row->id], $request);
            }
        }
        if ($place && $row->kind === 'claim') {
            abort_if(DB::table('business_requests')->where('destination_id', $place->id)->where('kind', 'claim')->where('id', '!=', $row->id)->whereIn('status', ['pending', 'disputed'])->exists(), 409, 'Resolve other claims first.');
        }
        $data = json_decode($row->proposal, true, 512, JSON_THROW_ON_ERROR);
        abort_if($row->photo && ($data['photo_authorized'] ?? false) !== true, 409, __('business.rights'));
        if ($row->kind !== 'claim') {
            $place = $this->publisher->apply($data, $place, $reviewer);
            if (! empty($data['remove_photo'])) {
                $removed = DB::table('business_requests')->where('destination_id', $place->id)->where('status', 'approved')->where('id', $data['remove_photo'])->whereNotNull('photo')->update(['photo' => null]);
                abort_unless($removed === 1, 409);
            }
        }
        DB::table('business_ownerships')->updateOrInsert(['destination_id' => $place->id], [
            'user_id' => $row->user_id, 'status' => 'active', 'revision' => ($owner->revision ?? 0) + 1,
            'created_at' => $owner->created_at ?? now(), 'updated_at' => now(),
        ]);
        DB::table('verification_records')->insert(['destination_id' => $place->id, 'reviewer_id' => $reviewer, 'status' => 'verified', 'evidence_notes' => 'Business '.$row->kind.' reviewed #'.$row->id, 'reviewed_at' => now(), 'created_at' => now(), 'updated_at' => now()]);

        return $place;
    }
}
