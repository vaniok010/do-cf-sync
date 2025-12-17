<?php

declare(strict_types=1);

namespace Hryha\DoCfSync\Http;

use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use Hryha\DoCfSync\Contracts\DigitalOceanClientContract;
use JsonException;
use RuntimeException;

class DigitalOceanClient implements DigitalOceanClientContract
{
    private ClientInterface $http;

    public function __construct(string $token)
    {
        $this->http = new Client([
            'base_uri' => 'https://api.digitalocean.com/v2/',
            'headers' => [
                'User-Agent' => 'do-cf-sync/1.0',
                'Authorization' => 'Bearer ' . $token,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ],
            'timeout' => 20,
            'http_errors' => false,
        ]);
    }

    /**
     * @return array<string, mixed>
     * @throws GuzzleException
     * @throws JsonException
     */
    public function getFirewall(string $firewallId): array
    {
        $response = $this->http->request('GET', 'firewalls/' . rawurlencode($firewallId), [
            'http_errors' => false,
        ]);

        $code = $response->getStatusCode();
        if ($code !== 200) {
            throw new RuntimeException("DigitalOcean API error (get firewall): HTTP $code");
        }

        $data = json_decode((string)$response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        if (!isset($data['firewall'])) {
            throw new RuntimeException('Unexpected DigitalOcean response');
        }

        return $data['firewall'];
    }

    /**
     * @param array<string, mixed> $payload
     * @throws GuzzleException
     */
    public function updateFirewall(string $firewallId, array $payload): void
    {
        $response = $this->http->request('PUT', 'firewalls/' . rawurlencode($firewallId), [
            'body' => json_encode($payload, JSON_UNESCAPED_SLASHES),
            'http_errors' => false,
        ]);

        $code = $response->getStatusCode();
        if ($code !== 200) {
            $body = (string)$response->getBody();

            throw new RuntimeException("DigitalOcean API error (update firewall): HTTP $code - $body");
        }
    }
}
