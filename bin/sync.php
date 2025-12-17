<?php

declare(strict_types=1);

use Dotenv\Dotenv;
use Hryha\DoCfSync\Cli\DefaultDependenciesFactory;
use Hryha\DoCfSync\Cli\SyncCli;

require __DIR__ . '/../vendor/autoload.php';

if (file_exists(__DIR__ . '/../.env')) {
    Dotenv::createImmutable(__DIR__ . '/../')->safeLoad();
}

$env = static function (string $key): ?string {
    $val = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
    if ($val === false) {
        return null;
    }
    $val = trim((string) $val);

    return $val !== '' ? $val : null;
};

$inputEnv = [
    'DO_TOKEN' => $env('DO_TOKEN') ?? '',
    'DO_FIREWALL_ID' => $env('DO_FIREWALL_ID') ?? '',
    'PORTS' => $env('PORTS') ?? '',
    'EXTRA_CIDRS' => $env('EXTRA_CIDRS') ?? '',
];

$app = new SyncCli(new DefaultDependenciesFactory());

$code = $app->run(
    $inputEnv,
    static function (string $s): void { fwrite(STDOUT, $s); },
    static function (string $s): void { fwrite(STDERR, $s); },
);

exit($code);
