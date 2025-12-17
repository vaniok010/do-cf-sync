<?php

declare(strict_types=1);

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Hryha\DoCfSync\Http\CloudflareClient;

it('parses Cloudflare IP ranges from API response', function () {
    $payload = [
        'success' => true,
        'result' => [
            'ipv4_cidrs' => ['173.245.48.0/20'],
            'ipv6_cidrs' => ['2400:cb00::/32'],
        ],
    ];

    $mock = new MockHandler([
        new Response(200, ['Content-Type' => 'application/json'], json_encode($payload, JSON_UNESCAPED_SLASHES)),
    ]);
    $handlerStack = HandlerStack::create($mock);
    $guzzle = new GuzzleClient(['handler' => $handlerStack]);

    $client = new CloudflareClient();

    // Inject mocked http client via reflection
    $ref = new ReflectionClass($client);
    $prop = $ref->getProperty('http');
    $prop->setValue($client, $guzzle);

    $ranges = $client->fetchIpRanges();
    sort($ranges);
    expect($ranges)->toEqual(['173.245.48.0/20', '2400:cb00::/32']);
});

it('throws on non-200 HTTP code', function () {
    $mock = new MockHandler([
        new Response(503, ['Content-Type' => 'application/json'], '{"success":false}'),
    ]);
    $guzzle = new GuzzleClient(['handler' => HandlerStack::create($mock)]);

    $client = new CloudflareClient();
    $ref = new ReflectionClass($client);
    $prop = $ref->getProperty('http');
    $prop->setValue($client, $guzzle);

    $this->expectException(RuntimeException::class);
    $this->expectExceptionMessage('Cloudflare API error: HTTP 503');
    $client->fetchIpRanges();
});

it('throws on success=false or missing result', function () {
    $payload = ['success' => false];
    $mock = new MockHandler([
        new Response(200, ['Content-Type' => 'application/json'], json_encode($payload, JSON_UNESCAPED_SLASHES)),
    ]);
    $guzzle = new GuzzleClient(['handler' => HandlerStack::create($mock)]);

    $client = new CloudflareClient();
    $ref = new ReflectionClass($client);
    $prop = $ref->getProperty('http');
    $prop->setValue($client, $guzzle);

    $this->expectException(RuntimeException::class);
    $client->fetchIpRanges();
});

it('throws JsonException on invalid JSON', function () {
    $mock = new MockHandler([
        new Response(200, ['Content-Type' => 'application/json'], '{invalid json'),
    ]);
    $guzzle = new GuzzleClient(['handler' => HandlerStack::create($mock)]);

    $client = new CloudflareClient();
    $ref = new ReflectionClass($client);
    $prop = $ref->getProperty('http');
    $prop->setValue($client, $guzzle);

    $this->expectException(JsonException::class);
    $client->fetchIpRanges();
});
