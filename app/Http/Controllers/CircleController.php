<?php

namespace App\Http\Controllers;

use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class CircleController extends Controller
{
    private function memberships(int $user): Builder
    {
        return DB::table('circle_members')->where('user_id', $user);
    }

    private function notice(int $user, string $message): void
    {
        DB::table('circle_notices')->insert(['user_id' => $user, 'message' => $message, 'created_at' => now()]);
    }

    private function details(Request $request): array
    {
        return $request->validate(['name' => 'required|string|max:80', 'description' => 'nullable|string|max:400']);
    }

    public function index(Request $request): Response
    {
        $id = $request->user()->id;
        abort_if($request->user()->suspended_at || ! $request->user()->email_verified_at, 403);
        DB::table('circle_locations')->where('expires_at', '<=', now())->delete();
        $circles = DB::table('circles')->whereIn('id', $this->memberships($id)->select('circle_id'))->get();
        $members = DB::table('circle_members as m')->join('users as u', 'u.id', 'm.user_id')->whereIn('m.circle_id', $circles->pluck('id'))->get(['m.circle_id', 'm.id as membership', 'u.id', 'u.name'])->groupBy('circle_id');
        $pending = DB::table('circle_invites as i')->join('circles as c', 'c.id', 'i.circle_id')->join('users as u', 'u.id', 'c.owner_id')->where('i.recipient_id', $id)->where('i.expires_at', '>', now())->get(['i.id', 'c.name', 'u.name as inviter', 'i.expires_at']);
        $outgoing = DB::table('circle_invites as i')->join('users as u', 'u.id', 'i.recipient_id')->whereIn('i.circle_id', $circles->where('owner_id', $id)->pluck('id'))->where('i.expires_at', '>', now())->get(['i.id', 'i.circle_id', 'u.name', 'i.expires_at'])->groupBy('circle_id');
        $blocks = DB::table('circle_blocks')->join('users', 'users.id', 'blocked_id')->where('user_id', $id)->pluck('name', 'blocked_id');

        return response()->view('circles', compact('id', 'circles', 'members', 'pending', 'outgoing', 'blocks'))->header('Cache-Control', 'private, no-store');
    }

    public function change(Request $request, string $action): Response
    {
        abort_unless($request->expectsJson(), 406);
        $id = $request->user()->id;

        return DB::transaction(function () use ($id, $action, $request): Response {
            $user = DB::table('users')->where('id', $id)->lockForUpdate()->first();
            abort_unless($user?->email_verified_at && ! $user->suspended_at, 403);
            $target = $request->integer('target');
            $result = [];
            if ($action === 'create') {
                $this->joinLimit($id);
                $circle = DB::table('circles')->insertGetId($this->details($request) + ['owner_id' => $id, 'created_at' => now()]);
                DB::table('circle_members')->insert(['circle_id' => $circle, 'user_id' => $id]);
            } elseif ($action === 'unblock') {
                DB::table('circle_blocks')->where(['user_id' => $id, 'blocked_id' => $target])->delete();
            } elseif (in_array($action, ['review', 'accept', 'decline'], true)) {
                $result = $this->respond($request, $id, $action);
            } else {
                $circle = DB::table('circles')->where('id', $request->integer('circle'))->lockForUpdate()->first();
                abort_unless($circle && $this->memberships($id)->where('circle_id', $circle->id)->exists(), 403);
                if ($action === 'leave') {
                    abort_if($circle->owner_id === $id, 409);
                    $this->memberships($id)->where('circle_id', $circle->id)->delete();
                } elseif ($action === 'block') {
                    $this->checkTarget($circle->id, $target, $id);
                    DB::table('circle_blocks')->updateOrInsert(['user_id' => $id, 'blocked_id' => $target], ['blocked_id' => $target]);
                } else {
                    abort_unless($circle->owner_id === $id, 403);
                    $result = $this->manage($request, $circle, $action, $target);
                }
            }

            return response($result)->header('Cache-Control', 'private, no-store');
        }, 3);
    }

    private function joinLimit(int $user): void
    {
        abort_if($this->memberships($user)->count() >= config('circles.circles'), 409, 'Circle limit reached.');
    }

    private function checkTarget(int $circle, int $target, int $id): void
    {
        abort_unless($id !== $target && $this->memberships($target)->where('circle_id', $circle)->exists(), 404);
    }

    private function respond(Request $request, int $id, string $action): array
    {
        $query = DB::table('circle_invites')->where('recipient_id', $id)->where('expires_at', '>', now());
        if ($request->filled('code')) {
            $code = $request->validate(['code' => 'required|string|size:64'])['code'];
            $query->where('digest', hash('sha256', $code));
        } else {
            $query->where('id', $request->integer('invite'));
        }
        $circle = DB::table('circles')->where('id', (clone $query)->value('circle_id'))->lockForUpdate()->first();
        $invitation = $query->lockForUpdate()->first();
        abort_unless($circle && $invitation && $invitation->circle_id === $circle->id && $invitation->expires_at > now()->toDateTimeString(), 404, 'Invitation expired, revoked or unavailable for this account.');
        if ($action === 'review') {
            return ['name' => $circle->name, 'inviter' => DB::table('users')->where('id', $circle->owner_id)->value('name'), 'expires' => $invitation->expires_at];
        }
        if ($action === 'accept') {
            $this->joinLimit($id);
            abort_if(DB::table('circle_members')->where('circle_id', $circle->id)->count() >= config('circles.members'), 409, 'Circle is full.');
            DB::table('circle_members')->insert(['user_id' => $id, 'circle_id' => $circle->id]);
            $this->notice($circle->owner_id, "A member joined $circle->name.");
        }
        DB::table('circle_invites')->delete($invitation->id);

        return [];
    }

    private function manage(Request $request, object $circle, string $action, int $target): array
    {
        $row = DB::table('circles')->where('id', $circle->id);
        $invites = DB::table('circle_invites')->where('circle_id', $circle->id);
        switch ($action) {
            case 'edit':
                $row->update($this->details($request));
                break;
            case 'close':
                foreach (DB::table('circle_members')->where('circle_id', $circle->id)->pluck('user_id') as $member) {
                    $this->notice($member, "$circle->name was closed.");
                }
                $row->delete();
                break;
            case 'invite':
                $email = $request->validate(['email' => 'required|email|max:255'])['email'];
                $recipient = DB::table('users')->where('email', strtolower($email))->whereNull('suspended_at')->value('id');
                abort_if(! $recipient || $this->memberships($recipient)->where('circle_id', $circle->id)->exists() || DB::table('circle_blocks')->where(['user_id' => $circle->owner_id, 'blocked_id' => $recipient])->orWhere(['user_id' => $recipient, 'blocked_id' => $circle->owner_id])->exists(), 422, 'Cannot invite this account.');
                $code = bin2hex(random_bytes(32));
                DB::table('circle_invites')->upsert([['recipient_id' => $recipient, 'circle_id' => $circle->id, 'digest' => hash('sha256', $code), 'expires_at' => now()->addHours(config('circles.invite_hours'))]], ['circle_id', 'recipient_id'], ['digest', 'expires_at']);
                $this->notice($recipient, "You were invited to $circle->name.");

                return ['code' => $code];
            case 'revoke':
                $invites->where('id', $request->integer('invite'))->delete();
                break;
            case 'remove':
            case 'transfer':
                $this->checkTarget($circle->id, $target, $circle->owner_id);
                if ($action === 'remove') {
                    $this->memberships($target)->where('circle_id', $circle->id)->delete();
                    $this->notice($target, "You were removed from $circle->name.");
                } else {
                    abort_unless(DB::table('users')->where('id', $target)->whereNull('suspended_at')->whereNotNull('email_verified_at')->exists(), 409);
                    $invites->delete();
                    $row->update(['owner_id' => $target]);
                    $this->notice($target, "You now own $circle->name.");
                }
                break;
            default: abort(404);
        }

        return [];
    }
}
