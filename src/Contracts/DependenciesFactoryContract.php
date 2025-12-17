<?php

declare(strict_types=1);

namespace Hryha\DoCfSync\Contracts;

interface DependenciesFactoryContract
{
    public function makeCloudflareClient(): CloudflareClientContract;

    public function makeDigitalOceanClient(string $token): DigitalOceanClientContract;
}
