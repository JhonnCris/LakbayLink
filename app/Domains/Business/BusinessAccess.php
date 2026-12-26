<?php

namespace App\Domains\Business;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class BusinessAccess
{
    public static function enrolled(int $id): bool
    {
        return DB::table('role_user')->join('roles', 'roles.id', '=', 'role_user.role_id')->where('user_id', $id)->where('roles.name', 'business_owner')->exists();
    }

    public static function authorizeCatalogChange(Request $request, int $destinationId): void
    {
        $ownership = ListingWorkflow::ownership($destinationId);
        if ($ownership) {
            abort_unless($request->attributes->get('admin_role') === 'admin' && $ownership->user_id !== $request->user()->id, 403);
        }
    }

    public static function enroll(int $id): void
    {
        DB::table('role_user')->insertOrIgnore(['user_id' => $id, 'role_id' => DB::table('roles')->where('name', 'business_owner')->sole()->id, 'assigned_at' => now()]);
    }

    public function handle(Request $request, Closure $next, string $mode = 'owner'): Response
    {
        if ($mode === 'admin') {
            abort_unless($request->attributes->get('admin_role') === 'admin', 403);
        } else {
            abort_if($request->user()->business_suspended_at !== null, 403);
            if ($mode !== 'join') {
                abort_unless(self::enrolled($request->user()->id), 403);
            }
            if (! $request->user()->hasVerifiedEmail()) {
                return redirect()->route('account')->with('status', __('business.verify'));
            }
        }
        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
