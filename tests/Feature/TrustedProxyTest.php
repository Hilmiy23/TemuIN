<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\WithEnvironmentVariable;
use Tests\TestCase;

class TrustedProxyTest extends TestCase
{
    #[WithEnvironmentVariable('TRUSTED_PROXIES', '')]
    public function test_forwarded_https_is_ignored_by_default(): void
    {
        $this->assertFalse($this->receivesHttpsFrom('203.0.113.10'));
    }

    #[WithEnvironmentVariable('TRUSTED_PROXIES', '192.0.2.1, 203.0.113.0/24, 2001:db8::/64')]
    public function test_only_the_configured_ip_and_subnet_can_supply_the_https_scheme(): void
    {
        $this->assertTrue($this->receivesHttpsFrom('192.0.2.1'));
        $this->assertTrue($this->receivesHttpsFrom('203.0.113.10'));
        $this->assertTrue($this->receivesHttpsFrom('2001:db8::10'));
        $this->assertFalse($this->receivesHttpsFrom('192.0.2.2'));
        $this->assertFalse($this->receivesHttpsFrom('2001:db8:1::10'));
    }

    #[WithEnvironmentVariable('TRUSTED_PROXIES', '*')]
    public function test_a_wildcard_does_not_enable_trust_for_every_address(): void
    {
        $this->assertFalse($this->receivesHttpsFrom('203.0.113.10'));
    }

    private function receivesHttpsFrom(string $address): bool
    {
        $this->withServerVariables(['REMOTE_ADDR' => $address])
            ->get('http://temuin.test/up', ['X-Forwarded-Proto' => 'https'])
            ->assertOk();

        return request()->isSecure();
    }
}
