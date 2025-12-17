<?php

declare(strict_types=1);

use Hryha\DoCfSync\Contracts\CloudflareClientContract;
use Hryha\DoCfSync\Contracts\DependenciesFactoryContract;
use Hryha\DoCfSync\Contracts\DigitalOceanClientContract;

it('exits 1 when required env vars are missing', function () {
    list(0 => $code, 2 => $err) = run_cli([
        // no DO_TOKEN / DO_FIREWALL_ID
    ]);

    expect($code)
        ->toBe(1)
        ->and($err)
        ->toContain('Missing required env vars');
});

it('exits 0 and prints JSON on success with fake clients', function () {
    $factory = new class () implements DependenciesFactoryContract {
        public function makeCloudflareClient(): CloudflareClientContract
        {
            return new class () implements CloudflareClientContract {
                public function fetchIpRanges(): array
                {
                    return ['1.1.1.0/24', '2.2.2.0/24'];
                }
            };
        }

        public function makeDigitalOceanClient(string $token): DigitalOceanClientContract
        {
            return new class () implements DigitalOceanClientContract {
                public function getFirewall(string $firewallId): array
                {
                    return [
                        'name' => 'fw',
                        'inbound_rules' => [],
                        'outbound_rules' => [],
                        'droplet_ids' => [],
                        'tags' => [],
                    ];
                }

                public function updateFirewall(string $firewallId, array $payload): void
                {
                    // noop
                }
            };
        }
    };

    list(0 => $code, 1 => $out) = run_cli([
        'DO_TOKEN' => 'tkn',
        'DO_FIREWALL_ID' => 'fw-1',
        'PORTS' => '80,443',
    ], $factory);

    expect($code)
        ->toBe(0)
        ->and($out)
        ->toContain('Sync completed:');
});

it('honors EXTRA_CIDRS env by merging with CF CIDRs', function () {
    $captured = new class () {
        public ?array $payload = null;
    };

    $factory = new class ($captured) implements DependenciesFactoryContract {
        public function __construct(private object $cap)
        {
        }
        public function makeCloudflareClient(): CloudflareClientContract
        {
            return new class () implements CloudflareClientContract {
                public function fetchIpRanges(): array
                {
                    return ['1.1.1.0/24'];
                }
            };
        }

        public function makeDigitalOceanClient(string $token): DigitalOceanClientContract
        {
            return new class ($this->cap) implements DigitalOceanClientContract {
                public function __construct(private object $cap)
                {
                }
                public function getFirewall(string $firewallId): array
                {
                    return [
                        'name' => 'fw',
                        'inbound_rules' => [],
                        'outbound_rules' => [],
                        'droplet_ids' => [],
                        'tags' => [],
                    ];
                }

                public function updateFirewall(string $firewallId, array $payload): void
                {
                    $this->cap->payload = $payload;
                }
            };
        }
    };

    list(0 => $code) = run_cli([
        'DO_TOKEN' => 'tkn',
        'DO_FIREWALL_ID' => 'fw-1',
        'PORTS' => '443',
        'EXTRA_CIDRS' => '8.8.8.8/32, 1.1.1.0/24',
    ], $factory);

    expect($code)->toBe(0);

    $payload = $captured->payload;
    expect($payload)->not->toBeNull();
    $tcpRules = array_values(array_filter($payload['inbound_rules'], fn ($r) => ($r['protocol'] ?? '') === 'tcp'));
    expect($tcpRules)
        ->toHaveCount(1)
        ->and($tcpRules[0]['sources']['addresses'] ?? [])
        ->toEqual(['1.1.1.0/24', '8.8.8.8/32']);
});

it('exits 2 and prints error when CF fails', function () {
    $factory = new class () implements DependenciesFactoryContract {
        public function makeCloudflareClient(): CloudflareClientContract
        {
            return new class () implements CloudflareClientContract {
                public function fetchIpRanges(): array
                {
                    throw new RuntimeException('CF boom');
                }
            };
        }

        public function makeDigitalOceanClient(string $token): DigitalOceanClientContract
        {
            return new class () implements DigitalOceanClientContract {
                public function getFirewall(string $firewallId): array
                {
                    return [];
                }

                public function updateFirewall(string $firewallId, array $payload): void
                {
                }
            };
        }
    };

    list(0 => $code, 2 => $err) = run_cli([
        'DO_TOKEN' => 'tkn',
        'DO_FIREWALL_ID' => 'fw-1',
    ], $factory);

    expect($code)
        ->toBe(2)
        ->and($err)
        ->toContain('Error:');
});
