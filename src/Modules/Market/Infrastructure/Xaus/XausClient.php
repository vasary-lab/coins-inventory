<?php

declare(strict_types=1);

namespace App\Modules\Market\Infrastructure\Xaus;

use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use Kevinrob\GuzzleCache\CacheMiddleware;

/**
 * GET requests to xaus.com/api/v1 through the HTTP client that caches answers for an hour.
 */
final readonly class XausClient
{
    private const array FROM_CACHE = [CacheMiddleware::HEADER_CACHE_HIT, CacheMiddleware::HEADER_CACHE_STALE];

    public function __construct(private ClientInterface $client)
    {
    }

    /**
     * @param array<string, string> $query
     * @throws XausUnavailable
     */
    public function get(string $uri, array $query): XausAnswer
    {
        try {
            $response = $this->client->request(method: 'GET', uri: $uri, options: ['query' => $query]);
            $data = \json_decode((string)$response->getBody(), true, flags: \JSON_THROW_ON_ERROR);
        } catch (GuzzleException $exception) {
            throw new XausUnavailable(message: $exception->getMessage(), previous: $exception);
        } catch (\JsonException $exception) {
            throw new XausUnavailable(message: 'XAUS answered with unreadable JSON: ' . $exception->getMessage(), previous: $exception);
        }

        if (!\is_array($data)) {
            throw new XausUnavailable('XAUS answered with something that is not an object');
        }

        return new XausAnswer(
            data: $data,
            fresh: !\in_array($response->getHeaderLine(CacheMiddleware::HEADER_CACHE_INFO), self::FROM_CACHE, true),
        );
    }
}
