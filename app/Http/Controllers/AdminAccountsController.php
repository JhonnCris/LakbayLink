<?php

namespace App\Http\Controllers;

use App\Domains\Administration\AuditLogger;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminAccountsController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate(['q' => 'nullable|string|max:120', 'role' => 'nullable|in:traveler,business_owner', 'state' => 'nullable|in:active,suspended']);
        $q = trim($request->string('q')->toString());
        $members = DB::table('role_user')->join('roles', 'roles.id', '=', 'role_user.role_id');
        $users = User::query()->select(['users.id', 'users.name', 'users.email', 'users.suspended_at', 'users.email_verified_at', 'users.created_at'])
            ->whereNotIn('users.id', (clone $members)->whereIn('roles.name', ['admin', 'verifier'])->select('user_id'))
            ->addSelect(['owner_role' => (clone $members)->whereColumn('user_id', 'users.id')->where('roles.name', 'business_owner')->select('roles.name')->limit(1)])
            ->selectSub(DB::table('sessions')->whereColumn('user_id', 'users.id')->where('last_activity', '>=', now()->subMinutes((int) config('session.lifetime'))->timestamp)->selectRaw('count(*)'), 'session_count')
            ->when($q !== '', fn ($query) => $query->where(fn ($filter) => $filter->whereLike('users.name', "%{$q}%")->orWhereLike('users.email', "%{$q}%")))
            ->when($request->filled('role'), fn ($query) => $query->whereIn('users.id', $members->where('roles.name', $request->input('role'))->select('user_id')))
            ->when($request->filled('state'), fn ($query) => $query->whereNull('suspended_at', 'and', $request->input('state') === 'suspended'))
            ->orderByDesc('users.id')->paginate(20)->withQueryString();

        return view('admin.accounts', compact('users', 'q'));
    }

    public function control(Request $request, int $id, AuditLogger $audit): RedirectResponse
    {
        $input = $request->validate(['action' => 'required|in:suspend,reactivate,revoke', 'reason' => 'required|string|max:400']);
        DB::transaction(function () use ($request, $id, $input, $audit) {
            $user = User::lockForUpdate()->findOrFail($id);
            abort_if($request->user()->id === $id || DB::table('role_user')->join('roles', 'roles.id', '=', 'role_user.role_id')->where('user_id', $id)->whereIn('roles.name', ['admin', 'verifier'])->exists(), 403);
            $action = $input['action'];
            if ($action !== 'revoke') {
                abort_if(($user->suspended_at !== null) === ($action === 'suspend'), 409);
                $user->suspended_at = $action === 'suspend' ? now() : null;
            }
            $user->setRememberToken(null);
            $user->saveOrFail();
            DB::table('sessions')->where('user_id', $id)->delete();
            DB::table('push_devices')->where('user_id', $id)->delete();
            $audit->log('account.'.$action, 'user', $id, ['reason' => $input['reason']], $request);
        });

        return back()->with('status', 'Account updated. All database sessions for this account were closed.');
    }

    public function operations(Request $request): View
    {
        $request->validate(['type' => 'nullable|in:mailjet,maintenance', 'q' => 'nullable|string|max:80']);
        $q = trim($request->string('q')->toString());
        $events = DB::table('audit_logs')->whereIn('entity_type', ['mailjet', 'maintenance'])
            ->when($request->filled('type'), fn ($query) => $query->where('entity_type', $request->input('type')))
            ->when($q !== '', fn ($query) => $query->whereLike('action', "%{$q}%"))
            ->orderByDesc('id')->paginate(25)->withQueryString();

        return view('admin.operations', compact('events', 'q'));
    }
}
