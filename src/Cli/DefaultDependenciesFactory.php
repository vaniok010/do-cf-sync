<?php

declare(strict_types=1);

namespace Hryha\DoCfSync\Cli;

use Hryha\DoCfSync\Contracts\CloudflareClientContract;
use Hryha\DoCfSync\Contracts\DependenciesFactoryContract;
use Hryha\DoCfSync\Http\CloudflareClient;
use Hryha\DoCfSync\Http\DigitalOceanClient;

final class DefaultDependenciesFactory implements DependenciesFactoryContract
{
    public function makeCloudflareClient(): CloudflareClientContract
    {
        return new CloudflareClient();
    }

    public function makeDigitalOceanClient(string $token): DigitalOceanClient
    {
        return new DigitalOceanClient($token);
    }
}
