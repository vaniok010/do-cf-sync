<?php

declare(strict_types=1);

namespace Hryha\DoCfSync\Contracts;

interface DigitalOceanClientContract
{
    /**
     * @return array<string, mixed>
     */
    public function getFirewall(string $firewallId): array;

    /**
     * @param array<string, mixed> $payload
     */
    public function updateFirewall(string $firewallId, array $payload): void;
}
