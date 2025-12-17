<?php

declare(strict_types=1);

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Hryha\DoCfSync\Http\DigitalOceanClient;

it('getFirewall returns firewall array on 200', function () {
    $payload = ['firewall' => ['name' => 'fw', 'inbound_rules' => [], 'outbound_rules' => [], 'droplet_ids' => [], 'tags' => []]];
    $mock = new MockHandler([
        new Response(200, ['Content-Type' => 'application/json'], json_encode($payload, JSON_UNESCAPED_SLASHES)),
    ]);
    $client = new DigitalOceanClient('test');
    $ref = new ReflectionClass($client);
    $prop = $ref->getProperty('http');
    $prop->setValue($client, new GuzzleClient(['handler' => HandlerStack::create($mock)]));

    $fw = $client->getFirewall('fw-1');
    expect($fw)->toBeArray()->toHaveKey('name', 'fw');
});

it('getFirewall throws on non-200', function () {
    $mock = new MockHandler([
        new Response(404, ['Content-Type' => 'application/json'], '{"id":"not_found"}'),
    ]);
    $client = new DigitalOceanClient('test');
    $ref = new ReflectionClass($client);
    $prop = $ref->getProperty('http');
    $prop->setValue($client, new GuzzleClient(['handler' => HandlerStack::create($mock)]));

    $this->expectException(RuntimeException::class);
    $this->expectExceptionMessage('DigitalOcean API error (get firewall): HTTP 404');
    $client->getFirewall('fw-1');
});

it('getFirewall throws on missing firewall key', function () {
    $payload = ['something' => []];
    $mock = new MockHandler([
        new Response(200, ['Content-Type' => 'application/json'], json_encode($payload, JSON_UNESCAPED_SLASHES)),
    ]);
    $client = new DigitalOceanClient('test');
    $ref = new ReflectionClass($client);
    $prop = $ref->getProperty('http');
    $prop->setValue($client, new GuzzleClient(['handler' => HandlerStack::create($mock)]));

    $this->expectException(RuntimeException::class);
    $client->getFirewall('fw-1');
});

it('updateFirewall is ok on 200', function () {
    $mock = new MockHandler([
        new Response(200, ['Content-Type' => 'application/json'], '{"ok":true}'),
    ]);
    $client = new DigitalOceanClient('test');
    $ref = new ReflectionClass($client);
    $prop = $ref->getProperty('http');
    $prop->setValue($client, new GuzzleClient(['handler' => HandlerStack::create($mock)]));

    $client->updateFirewall('fw-1', ['name' => 'fw', 'inbound_rules' => [], 'outbound_rules' => [], 'droplet_ids' => [], 'tags' => []]);
    expect(true)->toBeTrue();
});

it('updateFirewall throws on non-200 and includes body', function () {
    $mock = new MockHandler([
        new Response(422, ['Content-Type' => 'application/json'], '{"message":"invalid"}'),
    ]);
    $client = new DigitalOceanClient('test');
    $ref = new ReflectionClass($client);
    $prop = $ref->getProperty('http');
    $prop->setValue($client, new GuzzleClient(['handler' => HandlerStack::create($mock)]));

    $this->expectException(RuntimeException::class);
    $this->expectExceptionMessage('DigitalOcean API error (update firewall): HTTP 422');
    try {
        $client->updateFirewall('fw-1', ['name' => 'fw']);
    } catch (RuntimeException $e) {
        expect($e->getMessage())->toContain('422')->toContain('invalid');

        throw $e;
    }
});
