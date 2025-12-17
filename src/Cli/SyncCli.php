<?php

declare(strict_types=1);

namespace Hryha\DoCfSync\Cli;

use Hryha\DoCfSync\Contracts\DependenciesFactoryContract;
use Hryha\DoCfSync\Services\SyncService;
use Throwable;

final readonly class SyncCli
{
    public function __construct(
        private DependenciesFactoryContract $factory,
    ) {
    }

    /**
     * @param array<string, string> $env
     * @param callable(string): void $writeOut
     * @param callable(string): void $writeErr
     */
    public function run(array $env, callable $writeOut, callable $writeErr): int
    {
        $firewallId = $env['DO_FIREWALL_ID'] ?? null;
        $token = $env['DO_TOKEN'] ?? null;
        $ports = $env['PORTS'] ?? '80,443';
        $extraCidrs = $env['EXTRA_CIDRS'] ?? '';

        if ($firewallId === null || $token === null) {
            $writeErr("Missing required env vars: DO_FIREWALL_ID and DO_TOKEN\n");

            return 1;
        }

        $ports = array_values(array_filter(
            array_map(static fn (string $s): string => trim($s), explode(',', $ports)),
            static fn (string $v): bool => $v !== ''
        ));

        $extraCidrs = array_values(array_unique(array_filter(
            array_map(static fn (string $s): string => trim($s), explode(',', $extraCidrs)),
            static fn (string $v): bool => $v !== ''
        )));

        try {
            $cfClient = $this->factory->makeCloudflareClient();
            $doClient = $this->factory->makeDigitalOceanClient($token);

            $service = new SyncService($cfClient, $doClient);
            $result = $service->sync($firewallId, $ports, $extraCidrs);

            $writeOut('Sync completed: ' . json_encode($result, JSON_UNESCAPED_SLASHES) . PHP_EOL);

            return 0;
        } catch (Throwable $e) {
            $writeErr('Error: ' . $e->getMessage() . PHP_EOL);

            return 2;
        }
    }
}
