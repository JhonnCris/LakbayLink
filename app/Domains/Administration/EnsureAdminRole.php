<?php

namespace App\Domains\Administration;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforces RBAC AND TOTP MFA challenge on all `/admin/*` routes.
 * - Guests redirect to login
 * - Non-admin tourists receive 403 Forbidden
 * - Admins with `mfa_enabled = true` MUST complete `/admin/mfa-challenge` for the session
 */
class EnsureAdminRole
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route('login');
        }

        $role = DB::table('role_user')
            ->join('roles', 'roles.id', '=', 'role_user.role_id')
            ->where('role_user.user_id', $user->id)
            ->whereIn('roles.name', ['admin', 'verifier'])
            ->orderBy('roles.name')->value('roles.name');

        abort_unless($role, 403, 'Administrator privileges are required to access this area.');
        $request->attributes->set('admin_role', $role);

        if (app()->environment('production')) {
            abort_if($request->routeIs('admin.security.disable'), 403, 'Production requires MFA.');
            if (! $user->mfa_enabled && ! $request->routeIs('admin.security', 'admin.security.enable')) {
                return redirect()->route('admin.security')->with('status', 'Enroll in two-factor authentication to access administration.');
            }
        }

        // Enforce MFA challenge for enrolled admins (except the challenge routes themselves)
        if ($user->mfa_enabled && ! $request->session()->get('admin_mfa_verified', false)) {
            if (! $request->routeIs('admin.mfa.challenge', 'admin.mfa.verify')) {
                return redirect()->route('admin.mfa.challenge');
            }
        }

        return $next($request);
    }
}
