<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class NotificationController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $items = [];
        $add = function (string $key, ?string $at, string $title, string $message, string $route) use (&$items, $user): void {
            if ($at && $at >= $user->getRawOriginal('created_at')) {
                $items[$key] = compact('at', 'title', 'message', 'route') + [
                    'unread' => $at > $user->notifications_read_at,
                ];
            }
        };

        $add('verification', $user->getRawOriginal('email_verified_at'), 'Email verified', 'Your email address has been verified.', 'account');
        foreach (DB::table('audit_logs')->where('entity_type', 'user')->where('entity_id', $user->id)->whereIn('action', ['account.password_reset', 'business.suspend', 'business.restore'])->latest()->limit(10)->get(['id', 'action', 'created_at']) as $event) {
            $title = match ($event->action) {
                'account.password_reset' => 'Password reset completed',
                'business.suspend' => 'Business access suspended',
                'business.restore' => 'Business access restored',
            };
            $add("account-$event->id", $event->created_at, $title, 'Review your account if this change was unexpected.', 'account');
        }
        foreach (DB::table('itineraries')->where('user_id', $user->id)->whereNotNull('share_revoked_at')->latest('share_revoked_at')->limit(10)->get(['id', 'share_revoked_at']) as $trip) {
            $add("trip-$trip->id", $trip->share_revoked_at, 'Trip sharing stopped', 'A previous trip link no longer grants access.', 'trips.index');
        }
        $changes = DB::table('saved_destinations as s')->join('publication_records as p', 'p.destination_id', '=', 's.destination_id')
            ->where('s.user_id', $user->id)->whereColumn('p.transitioned_at', '>', 's.saved_at')->latest('p.transitioned_at')->limit(10)->get(['p.id', 'p.transitioned_at']);
        foreach ($changes as $change) {
            $add("saved-$change->id", $change->transitioned_at, 'Saved place updated', 'The publication status of a saved place changed. Check your saved places before traveling.', 'saved.index');
        }

        $submissions = DB::table('business_requests')->where('user_id', $user->id)->latest('updated_at')->limit(20)->get(['id', 'status', 'created_at', 'reviewed_at']);
        foreach ($submissions as $row) {
            $add("submission-$row->id", $row->created_at, 'Submission received', "Business request #$row->id was submitted for review.", 'business.index');
            $decision = match ($row->status) {
                'approved' => 'Submission approved',
                'rejected' => 'Submission rejected',
                'changes_requested' => 'Revision requested',
                default => null,
            };
            if ($decision) {
                $add("decision-$row->id", $row->reviewed_at, $decision, "See the decision for business request #$row->id.", 'business.index');
            }
        }
        foreach (DB::table('business_ownerships')->where('user_id', $user->id)->latest('updated_at')->limit(10)->get(['destination_id', 'status', 'updated_at', 'created_at']) as $listing) {
            if ($listing->updated_at !== $listing->created_at) {
                $add("listing-$listing->destination_id", $listing->updated_at, 'Listing updated', "Listing access is $listing->status.", 'business.index');
            }
        }

        $staff = $user->mfa_enabled ? $request->session()->get('admin_mfa_verified', false) : ! app()->environment('production');
        $role = $staff ? DB::table('role_user')->join('roles', 'roles.id', '=', 'role_user.role_id')
            ->where('role_user.user_id', $user->id)->whereIn('roles.name', ['admin', 'verifier'])->orderBy('roles.name')->value('roles.name') : null;
        if ($role) {
            foreach (DB::table('proposed_updates')->where('status', 'pending')->latest()->limit(10)->get(['id', 'created_at']) as $proposal) {
                $add("proposal-$proposal->id", $proposal->created_at, 'Research review needed', "Proposal #$proposal->id is awaiting verification.", 'admin.updates');
            }
            foreach (DB::table('destinations')->where('publication_status', 'draft')->whereNull('deleted_at')->latest('updated_at')->limit(10)->get(['id', 'updated_at']) as $draft) {
                $add("draft-$draft->id", $draft->updated_at, 'Publication review', "Draft #$draft->id was created or edited.", 'admin.queue');
            }
        }
        if ($role === 'admin') {
            foreach (DB::table('business_requests')->whereIn('status', ['pending', 'disputed'])->where('user_id', '!=', $user->id)->latest()->limit(15)->get(['id', 'created_at']) as $pending) {
                $add("review-$pending->id", $pending->created_at, 'Business review needed', "Submission #$pending->id is awaiting review.", 'admin.business');
            }
            foreach (DB::table('audit_logs')->where('action', 'like', '%.failed')->latest()->limit(10)->get(['id', 'action', 'created_at']) as $failure) {
                $add("failure-$failure->id", $failure->created_at, $failure->action === 'mailjet.failed' ? 'Email submission failed' : 'Operation failed', 'Check the operations log for details.', 'admin.operations');
            }
        }
        krsort($items);
        uasort($items, fn (array $a, array $b): int => $b['at'] <=> $a['at']);
        if ($request->expectsJson()) {
            $unread = array_filter($items, fn (array $item): bool => $item['unread']);

            return response(['account' => $user->id, 'count' => count($unread), 'latest' => $unread ? hash('sha256', array_key_first($unread).reset($unread)['at']) : null])
                ->header('Cache-Control', 'private, no-store');
        }

        return response()->view('notifications', compact('items'))->header('Cache-Control', 'private, no-store');
    }

    public function read(Request $request): RedirectResponse
    {
        $request->user()->forceFill(['notifications_read_at' => now()])->save();

        return redirect()->route('notifications.index');
    }
}
