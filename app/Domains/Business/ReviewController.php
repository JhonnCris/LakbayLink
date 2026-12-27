<?php

namespace App\Domains\Business;

use App\Domains\Administration\AuditLogger;
use App\Domains\Destinations\Models\Destination;
use App\Models\User;
use App\Services\FirebasePush;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ReviewController
{
    public function index(Request $request): View
    {
        $request->validate(['q' => 'nullable|string|max:120', 'status' => 'nullable|in:pending,approved,rejected,disputed,changes_requested,expired', 'kind' => 'nullable|in:new,claim,revision']);
        $q = trim((string) $request->input('q'));
        $like = '%'.$q.'%';
        $requests = DB::table('business_requests as r')->leftJoin('users as u', 'u.id', '=', 'r.user_id')->leftJoin('destinations as d', 'd.id', '=', 'r.destination_id')
            ->leftJoin('business_ownerships as b', 'b.destination_id', '=', 'r.destination_id')
            ->when($request->status, fn ($query, $status) => $query->where('r.status', $status))
            ->when($request->kind, fn ($query, $kind) => $query->where('r.kind', $kind))
            ->when($q !== '', fn ($query) => $query->where(fn ($s) => $s->whereLike('u.email', $like)->orWhereLike('u.name', $like)->orWhereLike('d.official_name', $like)->orWhereLike('r.proposal->official_name', $like)))
            ->select('r.id', 'r.kind', 'r.status', 'r.user_id', 'r.destination_id', 'r.feedback', 'r.proposal', 'r.created_at', 'u.name', 'u.email', 'u.business_contact', 'u.business_suspended_at', 'u.suspended_at', 'd.official_name', 'd.address_line', 'd.slug', 'b.user_id as incumbent')
            ->selectRaw('r.proof is not null as has_proof, r.photo is not null as has_photo')
            ->orderByDesc('r.id')->paginate(10)->withQueryString();
        $owners = DB::table('users as u')->join('role_user as ru', 'ru.user_id', '=', 'u.id')->join('roles as role', 'role.id', '=', 'ru.role_id')->where('role.name', 'business_owner')
            ->when($q !== '', fn ($query) => $query->where(fn ($s) => $s->whereLike('u.name', $like)->orWhereLike('u.email', $like)))
            ->orderByDesc('u.id')->paginate(10, ['u.id', 'u.name', 'u.email', 'u.business_suspended_at'], 'owners')->withQueryString();
        $managed = DB::table('business_ownerships as b')->join('destinations as d', 'd.id', '=', 'b.destination_id')->leftJoin('users as u', 'u.id', '=', 'b.user_id')
            ->when($q !== '', fn ($query) => $query->where(fn ($s) => $s->whereLike('u.email', $like)->orWhereLike('d.official_name', $like)))
            ->orderByDesc('b.updated_at')->paginate(10, ['b.*', 'd.official_name', 'd.publication_status', 'u.email'], 'managed')->withQueryString();

        return view('admin.business', compact('requests', 'owners', 'managed', 'q') + [
            'categories' => DB::table('destination_categories')->pluck('name', 'id'),
            'amenities' => DB::table('amenities')->pluck('name', 'id'),
            'units' => DB::table('price_units')->pluck('label', 'id'),
            'events' => DB::table('audit_logs')->whereLike('action', 'business.%')->orderByDesc('id')->paginate(12, ['actor_id', 'action', 'entity_type', 'entity_id', 'created_at'], 'events')->withQueryString(),
        ]);
    }

    public function evidence(Request $request, int $id, string $type, AuditLogger $audit): Response
    {
        abort_unless(in_array($type, ['proof', 'photo'], true), 404);
        $row = DB::table('business_requests')->whereIn('status', ['pending', 'disputed'])->where('created_at', '>', now()->subDays(30))->find($id);
        abort_unless(is_object($row) && $row->{$type} && $row->user_id !== $request->user()->id, 404);
        $audit->log('business.viewed_'.$type, 'business_request', $id, null, $request);
        $bytes = base64_decode($type === 'proof' ? Crypt::decryptString($row->proof) : $row->photo, true);

        return response($bytes, 200, ['Content-Type' => 'image/png', 'X-Content-Type-Options' => 'nosniff', 'Content-Security-Policy' => "default-src 'none'; sandbox", 'Referrer-Policy' => 'no-referrer']);
    }

    public function decide(Request $request, int $id, ListingWorkflow $flow): RedirectResponse
    {
        $flow->decide($request, $id);

        return back()->with('status', 'Review recorded.');
    }

    public function control(Request $request, string $target, int $id, AuditLogger $audit): RedirectResponse
    {
        $account = $target === 'account';
        $data = $request->validate(['action' => ['required', $account ? 'in:suspend,restore' : 'in:suspend,restore,revoke,unpublish'], 'reason' => 'required|string|max:400', 'revision' => [$account ? 'nullable' : 'required', 'integer']]);
        DB::transaction(function () use ($id, $account, $data, $request, $audit) {
            $action = $data['action'];
            if ($account) {
                $user = User::lockForUpdate()->findOrFail($id);
                abort_unless(BusinessAccess::enrolled($id) && $user->id !== $request->user()->id, 403);
                $user->business_suspended_at = $action === 'suspend' ? now() : null;
                $user->save();
            } else {
                $place = Destination::lockForUpdate()->findOrFail($id);
                $owner = ListingWorkflow::ownership($id);
                abort_unless($owner && $owner->user_id !== $request->user()->id && $owner->revision === (int) $data['revision'], 409);
                $change = ['revision' => $owner->revision + 1, 'updated_at' => now()];
                if ($action === 'unpublish') {
                    FirebasePush::savedPlace($id);
                    DB::table('publication_records')->insert(['destination_id' => $id, 'actor_id' => $request->user()->id, 'from_status' => $place->publication_status, 'to_status' => 'archived', 'reason' => $data['reason'], 'transitioned_at' => now()]);
                    $place->publication_status = 'archived';
                    $place->save();
                } else {
                    abort_unless($owner->user_id, 409);
                    $change['status'] = match ($action) {
                        'revoke' => 'revoked','suspend' => 'suspended',default => 'active'
                    };
                    if ($action === 'revoke') {
                        ListingWorkflow::cancelRevisions($id);
                        $change['user_id'] = null;
                    }
                }
                DB::table('business_ownerships')->where('destination_id', $id)->update($change);
                $data['previous_owner'] = $owner->user_id;
            }
            $audit->log('business.'.$action, $account ? 'user' : 'destination', $id, $data, $request);
            if ($recipient = $account ? $id : $owner->user_id) {
                FirebasePush::notify($recipient);
            }
        });

        return back()->with('status', 'Access decision recorded.');
    }
}
