<?php

declare(strict_types=1);

namespace Hryha\DoCfSync\Http;

use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use Hryha\DoCfSync\Contracts\CloudflareClientContract;
use JsonException;
use RuntimeException;

class CloudflareClient implements CloudflareClientContract
{
    private ClientInterface $http;

    public function __construct()
    {
        $this->http = new Client([
            'base_uri' => 'https://api.cloudflare.com/client/v4/',
            'headers' => [
                'User-Agent' => 'do-cf-sync/1.0',
            ],
            'timeout' => 20,
            'http_errors' => false,
        ]);
    }


    /**
     * @return string[]
     * @throws JsonException
     * @throws GuzzleException
     */
    public function fetchIpRanges(): array
    {
        $response = $this->http->request('GET', 'ips', [
            'http_errors' => false,
        ]);

        $code = $response->getStatusCode();
        if ($code !== 200) {
            throw new RuntimeException("Cloudflare API error: HTTP $code");
        }

        $data = json_decode((string)$response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        if (!($data['success'] ?? false) || !isset($data['result'])) {
            throw new RuntimeException('Cloudflare API returned unexpected response');
        }

        $ipv4 = array_values(array_map('strval', $data['result']['ipv4_cidrs'] ?? []));
        $ipv6 = array_values(array_map('strval', $data['result']['ipv6_cidrs'] ?? []));

        return array_unique(array_merge($ipv4, $ipv6));
    }
}
