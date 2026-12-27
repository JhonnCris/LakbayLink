<?php

namespace App\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CircleLocationController extends Controller
{
    public function index(Request $request): Response
    {
        $id = $request->user()->id;
        abort_if($request->user()->suspended_at || ! $request->user()->email_verified_at, 403);
        $now = CarbonImmutable::now();
        $rows = DB::table('circle_members as viewer')
            ->join('circle_members as member', 'member.circle_id', 'viewer.circle_id')
            ->join('users as u', 'u.id', 'member.user_id')
            ->join('circle_locations as l', 'l.member_id', 'member.id')
            ->whereColumn('viewer.id', '<=', 'l.audience_through')
            ->where('viewer.user_id', $id)
            ->whereNotIn('u.id', DB::table('circle_blocks')->select('blocked_id')->where('user_id', $id))
            ->whereNotIn('u.id', DB::table('circle_blocks')->select('user_id')->where('blocked_id', $id))
            ->whereNull('u.suspended_at')->whereNotNull('u.email_verified_at')
            ->where('l.expires_at', '>', $now)->get(['member.circle_id', 'u.id', 'u.name', 'l.approximate', 'l.latitude', 'l.longitude', 'l.accuracy', 'l.sample', 'l.expires_at', 'l.started_at']);
        $data = [];
        foreach ($rows as $row) {
            $age = max(0, ($now->getTimestampMs() - $row->sample) / 1000);
            $item = ['id' => $row->id, 'name' => $row->name, 'circle' => $row->circle_id, 'approximate' => (bool) $row->approximate, 'sample' => $row->sample, 'age' => $age, 'remaining' => CarbonImmutable::parse($row->expires_at)->timestamp - $now->timestamp, 'started' => $row->started_at];
            if ($age <= 300) {
                $item += ['lat' => $row->latitude, 'lng' => $row->longitude, 'accuracy' => $row->accuracy];
            }
            $data[] = $item;
        }

        return response(['locations' => $data])->header('Cache-Control', 'private, no-store');
    }

    public function change(Request $request, string $action): Response
    {
        abort_unless($request->expectsJson() && $request->isJson() && ! $request->query(), 406);
        $id = $request->user()->id;

        try {
            return DB::transaction(function () use ($request, $id, $action): Response {
                $user = DB::table('users')->where('id', $id)->lockForUpdate()->first();
                $members = DB::table('circle_members')->where('user_id', $id);
                $locations = DB::table('circle_locations');
                if ($action === 'stop-all') {
                    $locations->whereIn('member_id', $members->select('id'))->delete();

                    return response([], 200);
                }
                if ($action === 'start') {
                    $circle = $request->integer('circle');
                    DB::table('circles')->where('id', $circle)->lockForUpdate()->first();
                    $audience = DB::table('circle_members')->where('circle_id', $circle)->max('id');
                }
                $member = $members->where('circle_id', $request->integer('circle'))->lockForUpdate()->first();
                abort_unless($member, 403);
                $locations->where('member_id', $member->id);
                if ($action === 'stop') {
                    $locations->delete();

                    return response([], 200);
                }
                abort_unless($user?->email_verified_at && ! $user->suspended_at, 403);
                $session = (clone $locations)->lockForUpdate()->first();
                $now = CarbonImmutable::now();
                if ($action !== 'start') {
                    abort_unless($session && $session->expires_at > $now->toDateTimeString(), 409, 'Sharing ended.');
                }
                if ($action === 'start' || $action === 'extend') {
                    $request->validate(['minutes' => ['required', 'integer', Rule::in(config('circles.minutes'))], 'consent' => 'accepted', 'adult' => 'accepted']);
                    $expires = $now->addMinutes($request->integer('minutes'));
                    if ($action === 'extend') {
                        abort_if($expires->greaterThan(CarbonImmutable::parse($session->started_at)->addDay()->endOfSecond()) || $expires->toDateTimeString() <= $session->expires_at, 422, 'Choose a longer duration within 24 hours of starting, or restart sharing.');
                        $locations->update(['expires_at' => $expires]);

                        return response([], 200);
                    }
                }
                if ($action === 'update') {
                    $request->validate(['key' => 'required|string|size:64']);
                    abort_unless(hash_equals($session->session_key, hash('sha256', (string) $request->input('key'))), 403);
                }
                $values = $request->validate(['latitude' => 'required|numeric:strict|between:-90,90', 'longitude' => 'required|numeric:strict|between:-180,180', 'accuracy' => 'required|numeric:strict|between:0,100000', 'sample' => ['required', 'integer:strict', 'between:'.($now->getTimestampMs() - 60000).','.($now->getTimestampMs() + 5000)], 'approximate' => 'required|boolean:strict']);
                if ($values['approximate']) {
                    foreach (['latitude', 'longitude'] as $axis) {
                        $values[$axis] = round($values[$axis], 2);
                    }
                    $values['accuracy'] = max(800, $values['accuracy']);
                }
                $result = [];
                if ($action === 'start') {
                    abort_unless($request->integer('audience') === $audience, 409, 'Membership changed. Reload the circle and review who can see your position.');
                    $key = bin2hex(random_bytes(32));
                    $locations->delete();
                    DB::table('circle_locations')->insert($values + ['member_id' => $member->id, 'audience_through' => $audience, 'session_key' => hash('sha256', $key), 'expires_at' => $expires, 'started_at' => $now]);
                    $result = ['key' => $key];
                } else {
                    abort_if($session->sample >= $values['sample'] || (bool) $session->approximate !== $values['approximate'], 409);
                    $locations->update($values);
                }

                return response($result)->header('Cache-Control', 'private, no-store');
            }, 3);
        } catch (QueryException) {
            // Query exceptions interpolate private location bindings into their messages.
            return response(['message' => 'Sharing unavailable. Please retry.'], 503)->header('Cache-Control', 'private, no-store');
        }
    }
}
