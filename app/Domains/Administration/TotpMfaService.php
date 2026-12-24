<?php

namespace App\Domains\Administration;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;

/**
 * Pure RFC 6238 TOTP Multi-Factor Authentication service (zero paid/external packages).
 * Stores secrets encrypted at rest via Laravel Crypt and recovery codes hashed via bcrypt.
 */
class TotpMfaService
{
    private const BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public function generateSecret(int $length = 32): string
    {
        $secret = '';
        $max = strlen(self::BASE32_ALPHABET) - 1;
        for ($i = 0; $i < $length; $i++) {
            $secret .= self::BASE32_ALPHABET[random_int(0, $max)];
        }

        return $secret;
    }

    public function encryptSecret(string $plainSecret): string
    {
        return Crypt::encryptString($plainSecret);
    }

    public function decryptSecret(string $encryptedSecret): string
    {
        return Crypt::decryptString($encryptedSecret);
    }

    public function codeAt(string $base32Secret, int $timestamp): string
    {
        $counter = intdiv($timestamp, 30);
        $secretKey = $this->base32Decode($base32Secret);
        $binaryCounter = pack('N*', 0).pack('N*', $counter);
        $hash = hash_hmac('sha1', $binaryCounter, $secretKey, true);
        $offset = ord($hash[strlen($hash) - 1]) & 0x0F;
        $truncated = (
            ((ord($hash[$offset]) & 0x7F) << 24) |
            ((ord($hash[$offset + 1]) & 0xFF) << 16) |
            ((ord($hash[$offset + 2]) & 0xFF) << 8) |
            (ord($hash[$offset + 3]) & 0xFF)
        );

        return str_pad((string) ($truncated % 1_000_000), 6, '0', STR_PAD_LEFT);
    }

    public function verifyCode(string $base32Secret, string $code, int $window = 1, ?int $now = null): bool
    {
        $clean = preg_replace('/\D+/', '', $code) ?? '';
        if (strlen($clean) !== 6) {
            return false;
        }

        $ts = $now ?? time();
        for ($i = -$window; $i <= $window; $i++) {
            $expected = $this->codeAt($base32Secret, $ts + ($i * 30));
            if (hash_equals($expected, $clean)) {
                return true;
            }
        }

        return false;
    }

    public function provisioningUri(string $email, string $secret, string $issuer = 'LakbayLink'): string
    {
        $label = rawurlencode("{$issuer}:{$email}");
        $issuerParam = rawurlencode($issuer);

        return "otpauth://totp/{$label}?secret={$secret}&issuer={$issuerParam}&algorithm=SHA1&digits=6&period=30";
    }

    /**
     * @return array{plain: array<int, string>, hashed: array<int, string>}
     */
    public function generateRecoveryCodes(int $count = 8): array
    {
        $plain = [];
        $hashed = [];
        for ($i = 0; $i < $count; $i++) {
            $code = strtoupper(bin2hex(random_bytes(4))).'-'.strtoupper(bin2hex(random_bytes(4)));
            $plain[] = $code;
            $hashed[] = Hash::make($code);
        }

        return ['plain' => $plain, 'hashed' => $hashed];
    }

    private function base32Decode(string $input): string
    {
        $input = strtoupper(preg_replace('/[^A-Z2-7]/', '', $input) ?? '');
        $binary = '';
        foreach (str_split($input) as $char) {
            $pos = strpos(self::BASE32_ALPHABET, $char);
            if ($pos !== false) {
                $binary .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
            }
        }

        $decoded = '';
        foreach (str_split($binary, 8) as $byte) {
            if (strlen($byte) === 8) {
                $decoded .= chr(bindec($byte));
            }
        }

        return $decoded;
    }
}
