<?php

namespace App\Services;

use Google\Auth\Credentials\ServiceAccountCredentials;
use Google\Auth\HttpHandler\Guzzle7HttpHandler;
use GuzzleHttp\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

class FirebasePush
{
    private const PROJECT = 'lakbaylink-6cbad';

    public static function configured(): bool
    {
        return is_readable(config('services.fcm.credentials'));
    }

    public static function forget(Request $request): void
    {
        if ($key = $request->session()->pull('push_device')) {
            DB::table('push_devices')->where('user_id', $request->user()->id)->where('fingerprint', $key)->delete();
        }
    }

    public static function notify(int $userId): void
    {
        if (self::configured()) {
            DB::afterCommit(fn () => app(self::class)->send($userId));
        }
    }

    public static function staff(bool $includeVerifiers = false): void
    {
        if (self::configured()) {
            DB::afterCommit(function () use ($includeVerifiers): void {
                $ids = DB::table('push_devices as d')->join('role_user as ru', 'ru.user_id', '=', 'd.user_id')
                    ->join('roles as r', 'r.id', '=', 'ru.role_id')->join('users as u', 'u.id', '=', 'd.user_id')
                    ->where('u.mfa_enabled', true)->whereNotNull('u.email_verified_at')
                    ->whereIn('r.name', $includeVerifiers ? ['admin', 'verifier'] : ['admin'])
                    ->distinct()->pluck('d.user_id');
                foreach ($ids as $id) {
                    app(self::class)->send($id);
                }
            });
        }
    }

    public static function savedPlace(int $destination): void
    {
        if (self::configured()) {
            DB::afterCommit(function () use ($destination): void {
                $ids = DB::table('push_devices as d')->join('saved_destinations as s', 's.user_id', '=', 'd.user_id')
                    ->where('s.destination_id', $destination)->distinct()->pluck('d.user_id');
                foreach ($ids as $id) {
                    app(self::class)->send($id);
                }
            });
        }
    }

    public function send(int $userId): void
    {
        try {
            $devices = DB::table('push_devices')->where('user_id', $userId)
                ->whereIn('user_id', DB::table('users')->select('id')->whereNull('suspended_at'))->get();
            if ($devices->isEmpty()) {
                return;
            }
            $access = $this->accessToken();
            foreach ($devices as $device) {
                try {
                    $response = Http::withToken($access)->connectTimeout(2)->timeout(5)
                        ->post('https://fcm.googleapis.com/v1/projects/'.self::PROJECT.'/messages:send', [
                            'message' => [
                                'token' => Crypt::decryptString($device->token),
                                'data' => ['event' => 'inbox'],
                                'webpush' => ['headers' => ['TTL' => '900', 'Urgency' => 'high']],
                            ],
                        ]);
                    if ($response->json('error.details.0.errorCode') === 'UNREGISTERED') {
                        DB::table('push_devices')->where('fingerprint', $device->fingerprint)->where('user_id', $userId)->delete();
                    } elseif (! $response->successful()) {
                        logger()->warning('FCM delivery failed', ['status' => $response->status()]);
                    }
                } catch (Throwable) {
                    logger()->warning('FCM device unavailable');
                }
            }
        } catch (Throwable) {
            logger()->warning('FCM sender unavailable');
        }
    }

    protected function accessToken(): string
    {
        $encrypted = Cache::remember('fcm.access.'.self::PROJECT, 3000, function (): string {
            $credentials = json_decode(file_get_contents(config('services.fcm.credentials')), true, flags: JSON_THROW_ON_ERROR);
            if ($credentials['project_id'] !== self::PROJECT || $credentials['type'] !== 'service_account') {
                throw new \RuntimeException('Unexpected FCM sender');
            }
            $sender = new ServiceAccountCredentials('https://www.googleapis.com/auth/firebase.messaging', $credentials);
            $handler = new Guzzle7HttpHandler(new Client(['timeout' => 5, 'connect_timeout' => 2]));

            return Crypt::encryptString($sender->fetchAuthToken($handler)['access_token']);
        });

        return Crypt::decryptString($encrypted);
    }
}
