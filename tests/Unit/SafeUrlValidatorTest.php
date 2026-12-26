<?php

namespace Tests\Unit;

use App\Domains\Shared\Security\SafeUrlValidator;
use PHPUnit\Framework\TestCase;

class SafeUrlValidatorTest extends TestCase
{
    public function test_blocks_unsafe_schemes_and_reserved_hosts(): void
    {
        $validator = new SafeUrlValidator;

        $this->assertFalse($validator->isAllowed('file:///etc/passwd'));
        $this->assertFalse($validator->isAllowed('ftp://example.com/data.json'));
        $this->assertFalse($validator->isAllowed('gopher://127.0.0.1:6379/'));
        $this->assertFalse($validator->isAllowed('http://localhost/admin'));
        $this->assertFalse($validator->isAllowed('http://metadata.google.internal/computeMetadata/v1/'));
        $this->assertFalse($validator->isAllowed('http://service.internal/feed'));
        $this->assertFalse($validator->isAllowed('http://printer.local/status'));
        $this->assertFalse($validator->isAllowed('https://8.8.8.8:0/'));
        $this->assertFalse($validator->isAllowed('https://8.8.8.8:65536/'));
    }

    public function test_blocks_private_loopback_link_local_cgnat_and_ipv4_mapped_ipv6(): void
    {
        $validator = new SafeUrlValidator;

        $blocked = [
            '127.0.0.1',
            '127.255.255.1',
            '10.0.0.1',
            '172.16.0.1',
            '192.168.1.1',
            '169.254.169.254',
            '100.64.0.1',
            '0.0.0.0',
            '::1',
            'fc00::1',
            'fe80::1',
            '::ffff:127.0.0.1',
            '::ffff:169.254.169.254',
        ];

        foreach ($blocked as $ip) {
            $this->assertFalse($validator->isPublicIp($ip), "Expected IP {$ip} to be blocked.");
        }

        $this->assertTrue($validator->isPublicIp('93.184.216.34'));
        $this->assertTrue($validator->isPublicIp('2606:2800:220:1:248:1893:25c8:1946'));
    }

    public function test_resolve_and_validate_blocks_dns_rebinding_to_private_ip(): void
    {
        // Simulates a domain returning one public IP and one loopback/metadata IP
        $validator = new SafeUrlValidator(fn (string $host) => ['93.184.216.34', '169.254.169.254']);

        $this->assertNull($validator->resolveAndValidate('https://rebind.example.com/feed.json'));

        // Simulates a domain returning only safe public IPs
        $safeValidator = new SafeUrlValidator(fn (string $host) => ['93.184.216.34']);
        $resolved = $safeValidator->resolveAndValidate('https://tourism.example.com/feed.json');

        $this->assertNotNull($resolved);
        $this->assertSame('tourism.example.com', $resolved['host']);
        $this->assertSame(443, $resolved['port']);
        $this->assertSame('93.184.216.34', $resolved['ip']);

        // Simulates empty DNS resolution
        $emptyValidator = new SafeUrlValidator(fn (string $host) => []);
        $this->assertNull($emptyValidator->resolveAndValidate('https://nonexistent.example.com/feed'));
    }
}
