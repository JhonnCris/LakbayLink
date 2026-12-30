<?php

namespace App\Domains\TripPlanning;

use App\Domains\Administration\AuditLogger;
use App\Domains\Business\BusinessAccess;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\FirebasePush;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class AuthController extends Controller
{
    public function showLogin(Request $request): View
    {
        $intended = (string) $request->query('intended', '');
        if (! config('app.browse_only') && str_starts_with($intended, rtrim(url('/'), '/').'/')
            && ! str_contains($intended, chr(92)) && ! preg_match('/[[:cntrl:]]/', $intended)) {
            $request->session()->put('url.intended', $intended);
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (config('app.browse_only')) {
            $credentials[] = static fn ($query) => $query->whereIn('users.id', DB::table('role_user')
                ->join('roles', 'roles.id', '=', 'role_user.role_id')
                ->whereIn('roles.name', ['admin', 'verifier'])->select('role_user.user_id'));
        }

        if (! Auth::attempt($credentials + ['suspended_at' => null], ! config('app.browse_only') && $request->boolean('remember'))) {
            return back()->withErrors([
                'email' => 'The provided credentials do not match our records.',
            ])->onlyInput('email');
        }

        $request->session()->regenerate();

        return config('app.browse_only') ? redirect()->route('admin.overview') : redirect()->intended(route('trips.index'));
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $profile = $request->validate(['name' => ['required', 'string', 'max:120']]);
        $request->user()->update($profile);

        return redirect()->route('profile.show')->with('status', 'Profile updated.');
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        if (! $request->boolean('adult')) {
            return redirect()->route('register')->withErrors(['adult' => __('privacy.adult_error')]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:160'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = DB::transaction(function () use ($validated, $request) {
            $user = User::firstOrCreate(
                ['email' => $validated['email']],
                ['name' => $validated['name'], 'password' => Hash::make($validated['password'])]
            );
            if (! $user->wasRecentlyCreated) {
                return $user;
            }

            $travelerRoleId = DB::table('roles')->where('name', 'traveler')->value('id');
            if ($travelerRoleId) {
                DB::table('role_user')->insertOrIgnore([
                    'role_id' => $travelerRoleId,
                    'user_id' => $user->id,
                    'assigned_at' => now(),
                ]);
            }

            if ($request->boolean('business_owner')) {
                BusinessAccess::enroll($user->id);
            }

            return $user;
        });
        if ($user->wasRecentlyCreated) {
            try {
                event(new Registered($user));
            } catch (TransportExceptionInterface) {
                Log::warning('Registration verification submission failed.');
            }
        }

        if ($request->boolean('business_owner')) {
            $request->session()->put('url.intended', route('account'));
        }

        return redirect()->route('login')->with('status', __('lakbay.auth.registration_received'));
    }

    public function logout(Request $request): RedirectResponse
    {
        if (config('circles.enabled')) {
            DB::transaction(function () use ($request): void {
                $id = $request->user()->id;
                DB::table('users')->where('id', $id)->lockForUpdate()->first();
                DB::table('circle_locations')->whereIn('member_id', DB::table('circle_members')->where('user_id', $id)->select('id'))->delete();
            });
        }
        FirebasePush::forget($request);
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function account(): View
    {
        return view('auth.account', ['user' => Auth::user()]);
    }

    public function destroyAccount(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        DB::transaction(function () use ($user) {
            User::lockForUpdate()->findOrFail($user->id);
            DB::table('business_ownerships')->where('user_id', $user->id)->update(['user_id' => null, 'status' => 'revoked', 'revision' => DB::raw('revision + 1'), 'updated_at' => now()]);
            DB::table('business_requests')->where('user_id', $user->id)->whereIn('status', ['pending', 'disputed'])->update(['status' => 'expired', 'pending_key' => null]);
            DB::table('business_requests')->where('user_id', $user->id)->update(['proof' => null, 'photo' => null, 'feedback' => null, 'proposal' => '{}']);
            $user->delete();
        });

        return redirect()->route('home')->with('status', 'Your account and private trip data have been deleted.');
    }

    public function showForgotPassword(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']]);
        try {
            PasswordBroker::sendResetLink($request->only('email'));
        } catch (TransportExceptionInterface) {
            Log::warning('Password recovery email submission failed.');
        }

        return back()->with('status', __('lakbay.auth.reset_requested'));
    }

    public function showResetPassword(string $token, Request $request): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $status = PasswordBroker::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                DB::transaction(function () use ($user, $password) {
                    $user->forceFill([
                        'password' => Hash::make($password),
                        'remember_token' => Str::random(60),
                    ])->save();
                    app(AuditLogger::class)->log('account.password_reset', 'user', $user->id, actorId: $user->id, actorRole: 'user');
                    DB::table('push_devices')->where('user_id', $user->id)->delete();
                    if (config('session.driver') === 'database') {
                        DB::connection(config('session.connection'))->table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
                    }
                });
            }
        );

        return $status === PasswordBroker::PASSWORD_RESET
            ? redirect()->route('login')->with('status', __($status))
            : back()->withErrors(['email' => [__('passwords.token')]]);
    }

    public function resendVerification(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('account');
        }

        try {
            $request->user()->sendEmailVerificationNotification();
        } catch (TransportExceptionInterface) {
            Log::warning('Account verification email submission failed.');

            return back()->with('status', __('lakbay.auth.verification_failed'));
        }

        return back()->with('status', 'Verification email requested. Check your email for the link.');
    }

    public function verifyEmail(EmailVerificationRequest $request): RedirectResponse
    {
        $new = ! $request->user()->hasVerifiedEmail();
        $request->fulfill();
        if ($new) {
            FirebasePush::notify($request->user()->id);
        }

        return redirect()->route('account')->with('status', 'Email verified successfully.');
    }
}
