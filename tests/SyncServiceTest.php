<?php

declare(strict_types=1);

use Hryha\DoCfSync\Contracts\CloudflareClientContract;
use Hryha\DoCfSync\Contracts\DigitalOceanClientContract;
use Hryha\DoCfSync\Services\SyncService;

it('replaces old CF rules and appends fresh ones for selected ports', function () {
    // Arrange: fake CF ranges
    $cfCidrs = [
        '173.245.48.0/20',
        '103.21.244.0/22',
        '2400:cb00::/32',
    ];

    $cf = new class ($cfCidrs) implements CloudflareClientContract {
        public function __construct(private array $cidrs)
        {
        }

        public function fetchIpRanges(): array
        {
            return $this->cidrs;
        }
    };

    // Capture payload passed to DO update
    $captured = new class () {
        public ?array $payload = null;
        public ?string $id = null;
    };

    $existingFirewall = [
        'name' => 'web-fw',
        'inbound_rules' => [
            [
                'protocol' => 'tcp',
                'ports' => '80',
                'sources' => ['addresses' => ['173.245.48.0/20']],
            ],
            [
                'protocol' => 'udp',
                'ports' => '53',
                'sources' => ['addresses' => ['1.1.1.1/32']],
            ],
        ],
        'outbound_rules' => [
            ['protocol' => 'tcp', 'ports' => '443', 'destinations' => ['addresses' => ['0.0.0.0/0']]],
        ],
        'droplet_ids' => [1001, 1002],
        'tags' => ['prod'],
    ];


    $do = new class ($existingFirewall, $captured) implements DigitalOceanClientContract {
        public function __construct(private array $fw, private object $captured)
        {
        }

        public function getFirewall(string $firewallId): array
        {
            return $this->fw;
        }

        public function updateFirewall(string $firewallId, array $payload): void
        {
            $this->captured->id = $firewallId;
            $this->captured->payload = $payload;
        }
    };

    $service = new SyncService($cf, $do);

    // Act
    $result = $service->sync('fw-123', ['80', '443']);

    // Assert result summary
    expect($result)
        ->toHaveKey('ports')
        ->and($result['ports'])->toEqual(['80', '443'])
        ->and($result['cidr_count'])->toBe(count($cfCidrs))
        ->and($captured->id)->toBe('fw-123');

    // Assert DigitalOcean payload
    $payload = $captured->payload;
    expect($payload)->not->toBeNull();

    // Unrelated UDP rule should remain
    $udpRule = array_values(array_filter($payload['inbound_rules'], fn ($r) => ($r['protocol'] ?? '') === 'udp'));
    expect($udpRule)->toHaveCount(1);

    // There should be two managed TCP rules for ports 80 and 443 with CF ranges
    $tcpRules = array_values(array_filter($payload['inbound_rules'], fn ($r) => ($r['protocol'] ?? '') === 'tcp'));
    // Expect exactly 2 after filtering/replacement
    $ports = array_map(fn ($r) => $r['ports'] ?? '', $tcpRules);
    sort($ports);
    expect($ports)->toEqual(['80', '443']);

    foreach ($tcpRules as $r) {
        expect($r['sources']['addresses'] ?? [])
            ->toEqualCanonicalizing($cfCidrs);
    }
});

it('merges custom sources with Cloudflare CIDRs', function () {
    // Arrange CF ranges
    $cfCidrs = ['10.0.0.0/24', '2001:db8::/32'];
    $cf = new class ($cfCidrs) implements CloudflareClientContract {
        public function __construct(private array $cidrs)
        {
        }
        public function fetchIpRanges(): array
        {
            return $this->cidrs;
        }
    };

    // Existing firewall with unrelated rules
    $existingFirewall = [
        'name' => 'web-fw',
        'inbound_rules' => [
            ['protocol' => 'udp', 'ports' => '53', 'sources' => ['addresses' => ['1.1.1.1/32']]],
        ],
        'outbound_rules' => [],
        'droplet_ids' => [],
        'tags' => [],
    ];

    $captured = new class () {
        public ?array $payload = null;
    };

    $do = new class ($existingFirewall, $captured) implements DigitalOceanClientContract {
        public function __construct(private array $fw, private object $cap)
        {
        }
        public function getFirewall(string $firewallId): array
        {
            return $this->fw;
        }
        public function updateFirewall(string $firewallId, array $payload): void
        {
            $this->cap->payload = $payload;
        }
    };

    $service = new SyncService($cf, $do);

    // Act with custom sources
    $custom = ['8.8.8.8/32', '10.0.0.0/24']; // includes duplicate of CF to test de-dup
    $service->sync('fw-1', ['443'], $custom);

    // Assert
    $payload = $captured->payload;
    expect($payload)->not->toBeNull();
    $tcpRules = array_values(array_filter($payload['inbound_rules'], fn ($r) => ($r['protocol'] ?? '') === 'tcp'));
    expect($tcpRules)->toHaveCount(1);
    $addrs = $tcpRules[0]['sources']['addresses'] ?? [];
    // Should contain CF first, then custom unique
    expect($addrs)->toEqual(['10.0.0.0/24', '2001:db8::/32', '8.8.8.8/32']);
});

it('does nothing for empty port list (but still updates firewall)', function () {
    $cf = new class () implements CloudflareClientContract {
        public function fetchIpRanges(): array
        {
            return ['1.2.3.4/32'];
        }
    };

    $existingFirewall = [
        'name' => 'web-fw',
        'inbound_rules' => [
            ['protocol' => 'udp', 'ports' => '53', 'sources' => ['addresses' => ['1.1.1.1/32']]],
        ],
        'outbound_rules' => [],
        'droplet_ids' => [],
        'tags' => [],
    ];

    $captured = new class () {
        public ?array $payload = null;
    };

    $do = new class ($existingFirewall, $captured) implements DigitalOceanClientContract {
        public function __construct(private array $fw, private object $cap)
        {
        }

        public function getFirewall(string $firewallId): array
        {
            return $this->fw;
        }

        public function updateFirewall(string $firewallId, array $payload): void
        {
            $this->cap->payload = $payload;
        }
    };

    $service = new SyncService($cf, $do);
    $result = $service->sync('fw-1', []);

    expect($result['ports'])->toEqual([]);
    $payload = $captured->payload;
    expect($payload)->not->toBeNull();
    // inbound_rules should remain without TCP rules
    $tcpRules = array_values(array_filter($payload['inbound_rules'], fn ($r) => ($r['protocol'] ?? '') === 'tcp'));
    expect($tcpRules)->toBeEmpty();
});
