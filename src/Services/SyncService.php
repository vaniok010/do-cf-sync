<?php

declare(strict_types=1);

namespace Hryha\DoCfSync\Services;

use Hryha\DoCfSync\Contracts\CloudflareClientContract;
use Hryha\DoCfSync\Contracts\DigitalOceanClientContract;

class SyncService
{
    private CloudflareClientContract $cfClient;
    private DigitalOceanClientContract $doClient;

    public function __construct(CloudflareClientContract $cfClient, DigitalOceanClientContract $doClient)
    {
        $this->cfClient = $cfClient;
        $this->doClient = $doClient;
    }

    /**
     * @param list<string> $ports
     * @param list<string> $extraCidrs
     * @return array{ports: list<string>, cidr_count: int}
     */
    public function sync(string $firewallId, array $ports = ['80', '443'], array $extraCidrs = []): array
    {
        $cfCidrs = $this->cfClient->fetchIpRanges();
        $cidrs = array_values(array_unique(array_merge($cfCidrs, $extraCidrs)));

        $fw = $this->doClient->getFirewall($firewallId);
        $existingInbound = $fw['inbound_rules'] ?? [];

        $filtered = array_values(array_filter($existingInbound, function ($rule) use ($ports, $cidrs) {
            if (($rule['protocol'] ?? null) !== 'tcp') {
                return true;
            }

            $port = (string)($rule['ports'] ?? '');
            if (!in_array($port, $ports, true)) {
                return true;
            }

            $addresses = $rule['sources']['addresses'] ?? [];
            if (!is_array($addresses) || $addresses === []) {
                return true;
            }

            foreach ($addresses as $address) {
                if (in_array($address, $cidrs, true)) {
                    return false;
                }
            }

            return true;
        }));

        foreach ($ports as $port) {
            $filtered[] = [
                'protocol' => 'tcp',
                'ports' => (string)$port,
                'sources' => [
                    'addresses' => $cidrs,
                ],
            ];
        }

        $payload = [
            'name' => $fw['name'] ?? null,
            'inbound_rules' => $filtered,
            'outbound_rules' => $fw['outbound_rules'] ?? [],
            'droplet_ids' => $fw['droplet_ids'] ?? [],
            'tags' => $fw['tags'] ?? [],
        ];

        $payload = array_filter($payload, static fn ($v) => $v !== null);

        $this->doClient->updateFirewall($firewallId, $payload);

        return [
            'ports' => $ports,
            'cidr_count' => count($cidrs),
        ];
    }
}
