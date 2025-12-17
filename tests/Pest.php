<?php

declare(strict_types=1);

use Hryha\DoCfSync\Cli\DefaultDependenciesFactory;
use Hryha\DoCfSync\Cli\SyncCli;
use Hryha\DoCfSync\Contracts\DependenciesFactoryContract;

/**
 * Runs the CLI "in process" (without proc_open) to make tests deterministic.
 * Returns an array: [exitCode, stdout, stderr].
 *
 * @param array<string,string> $env
 * @return array{0:int,1:string,2:string}
 */
function run_cli(array $env, ?DependenciesFactoryContract $factory = null): array
{
    $factory = $factory ?? new DefaultDependenciesFactory();
    $app = new SyncCli($factory);

    $out = '';
    $err = '';

    $code = $app->run(
        $env,
        static function (string $s) use (&$out): void { $out .= $s; },
        static function (string $s) use (&$err): void { $err .= $s; },
    );

    return [$code, $out, $err];
}
