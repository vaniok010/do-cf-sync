<?php

declare(strict_types=1);

namespace Hryha\DoCfSync\Contracts;

interface CloudflareClientContract
{
    /**
     * @return string[]
     */
    public function fetchIpRanges(): array;
}
