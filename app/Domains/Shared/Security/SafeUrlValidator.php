<?php

namespace App\Domains\Shared\Security;

use Closure;

/**
 * SSRF & DNS-rebinding protection for externally registered sources and automated retrieval.
 * Allows only HTTP/HTTPS URLs, resolves DNS records before connection, and blocks loopback,
 * RFC1918 private networks, CGNAT, link-local addresses, IPv4-mapped IPv6 private addresses,
 * and cloud metadata endpoints.
 */
class SafeUrlValidator
{
    /** @var (Closure(string): array<int, string>)|null */
    private readonly ?Closure $dnsResolver;

    /**
     * @param  (Closure(string): array<int, string>)|null  $dnsResolver  Optional resolver for deterministic testing
     */
    public function __construct(?callable $dnsResolver = null)
    {
        $this->dnsResolver = $dnsResolver !== null ? Closure::fromCallable($dnsResolver) : null;
    }

    public function isAllowed(string $url): bool
    {
        $parts = $this->parseAndCheckHost($url);
        if ($parts === null) {
            return false;
        }

        if (filter_var($parts['host'], FILTER_VALIDATE_IP)) {
            return $this->isPublicIp($parts['host']);
        }

        return true;
    }

    /**
     * Validate a URL AND resolve DNS records, verifying every resolved IP is public.
     * Returns connection pinning details (`host`, `port`, `ip`, `scheme`) or null if unsafe.
     *
     * @return array{scheme: string, host: string, port: int, ip: string}|null
     */
    public function resolveAndValidate(string $url): ?array
    {
        $parts = $this->parseAndCheckHost($url);
        if ($parts === null) {
            return null;
        }

        $host = $parts['host'];
        $scheme = $parts['scheme'];
        $port = $parts['port'];

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return $this->isPublicIp($host)
                ? ['scheme' => $scheme, 'host' => $host, 'port' => $port, 'ip' => $host]
                : null;
        }

        $ips = $this->resolveHostIps($host);
        if ($ips === []) {
            return null;
        }

        // Every resolved record must be a safe public IP (defends against multi-A/AAAA rebinding)
        foreach ($ips as $ip) {
            if (! $this->isPublicIp($ip)) {
                return null;
            }
        }

        return ['scheme' => $scheme, 'host' => $host, 'port' => $port, 'ip' => $ips[0]];
    }

    public function isPublicIp(string $ip): bool
    {
        $ip = trim($ip, '[]');

        if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return false;
        }

        // Unwrap IPv4-mapped IPv6 addresses (e.g. ::ffff:127.0.0.1, ::ffff:169.254.169.254)
        $lower = strtolower($ip);
        if (str_starts_with($lower, '::ffff:')) {
            $mapped = substr($ip, 7);
            if (filter_var($mapped, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                return $this->isPublicIp($mapped);
            }

            return false;
        }

        // Block Carrier-Grade NAT (100.64.0.0/10) and 0.0.0.0/8 explicitly
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $long = ip2long($ip);
            if ($long === false) {
                return false;
            }
            // 0.0.0.0/8
            if (($long & 0xFF000000) === 0x00000000) {
                return false;
            }
            // 100.64.0.0/10 (RFC 6598 CGNAT)
            if (($long & 0xFFC00000) === 0x64400000) {
                return false;
            }
        }

        return filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        ) !== false;
    }

    /**
     * @return array{scheme: string, host: string, port: int}|null
     */
    private function parseAndCheckHost(string $url): ?array
    {
        $url = trim($url);
        if ($url === '' || ! filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }

        $parts = parse_url($url);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if (! in_array($scheme, ['https', 'http'], true)) {
            return null;
        }

        $host = trim(strtolower((string) ($parts['host'] ?? '')), '[]');
        if ($host === '') {
            return null;
        }

        if (
            in_array($host, ['localhost', 'localhost.localdomain', 'metadata.google.internal', 'metadata'], true)
            || str_ends_with($host, '.localhost')
            || str_ends_with($host, '.local')
            || str_ends_with($host, '.internal')
        ) {
            return null;
        }

        $port = isset($parts['port']) ? (int) $parts['port'] : ($scheme === 'https' ? 443 : 80);
        // parse_url rejects ports above 65535 but accepts zero.
        if ($port < 1) {
            return null;
        }

        return ['scheme' => $scheme, 'host' => $host, 'port' => $port];
    }

    /**
     * @return array<int, string>
     */
    private function resolveHostIps(string $host): array
    {
        if ($this->dnsResolver !== null) {
            return ($this->dnsResolver)($host);
        }

        $ips = [];
        $records = @dns_get_record($host, DNS_A | DNS_AAAA);
        if (is_array($records)) {
            foreach ($records as $record) {
                if (! empty($record['ip'])) {
                    $ips[] = (string) $record['ip'];
                } elseif (! empty($record['ipv6'])) {
                    $ips[] = (string) $record['ipv6'];
                }
            }
        }

        if ($ips === []) {
            $fallback = @gethostbynamel($host);
            if (is_array($fallback)) {
                $ips = $fallback;
            }
        }

        return array_values(array_unique($ips));
    }
}
