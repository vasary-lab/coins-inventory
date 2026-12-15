<?php

declare(strict_types=1);

namespace App\Modules\Market\Infrastructure\Persistence\Redis;

use App\Modules\Market\Domain\Quote;
use App\Modules\Market\Domain\Repository\QuoteHistory;
use App\Modules\Market\Domain\ValueObject\Metal;
use App\Shared\Domain\Id;
use Predis\ClientInterface;

/**
 * One sorted set, "market:quotes" (the client adds its "inventory:" prefix): every quote is a JSON member scored by
 * the time it was requested, in seconds with microseconds. The id inside the member keeps equal quotes apart. A quote is
 * kept for a month (RETENTION).
 */
final readonly class RedisQuoteHistory implements QuoteHistory
{
    private const string KEY = 'market:quotes';

    /**
     * How long a quote is kept: a month before the newest one that is recorded. Older ones go when a quote is recorded,
     * so the set stays as long as a month of requests and needs no schedule of its own.
     */
    private const string RETENTION = '1 month';

    public function __construct(private ClientInterface $client)
    {
    }

    /**
     * @throws \JsonException
     */
    public function record(Quote $quote): void
    {
        $member = \json_encode(
            [
                'id' => (string)$quote->id,
                'requested_at' => $quote->requestedAt->format('Y-m-d\TH:i:s.uP'),
                'metal' => $quote->metal->value,
                'currency' => $quote->currency,
                'provider' => $quote->provider,
                'price_per_gram' => $quote->pricePerGram,
                'failure' => $quote->failure,
                'duration_ms' => $quote->durationMs,
            ],
            \JSON_THROW_ON_ERROR | \JSON_PRESERVE_ZERO_FRACTION | \JSON_UNESCAPED_UNICODE,
        );

        // phpcs:ignore CoinInventory.Functions.RequireNamedArguments -- Predis commands are __call magic: names would arrive as array keys
        $this->client->zadd(self::KEY, [$member => self::score($quote->requestedAt)]);
        // phpcs:ignore CoinInventory.Functions.RequireNamedArguments -- Predis commands are __call magic: names would arrive as array keys
        $this->client->zremrangebyscore(self::KEY, '-inf', '(' . self::score($quote->requestedAt->modify('-' . self::RETENTION)));
    }

    /**
     * @return list<Quote>
     * @throws \UnexpectedValueException
     */
    public function latest(int $offset, int $limit): array
    {
        if (1 > $limit) {
            return [];
        }

        // phpcs:ignore CoinInventory.Functions.RequireNamedArguments -- Predis commands are __call magic: names would arrive as array keys
        $members = $this->client->zrevrange(self::KEY, $offset, $offset + $limit - 1);

        return \array_map(self::quote(...), self::strings($members));
    }

    public function count(): int
    {
        return $this->client->zcard(self::KEY);
    }

    private static function score(\DateTimeImmutable $time): string
    {
        return $time->format('U.u');
    }

    /**
     * @param array<mixed> $members
     * @return list<string>
     */
    private static function strings(array $members): array
    {
        return \array_values(\array_filter($members, \is_string(...)));
    }

    /**
     * @throws \UnexpectedValueException
     */
    private static function quote(string $member): Quote
    {
        try {
            $data = \json_decode($member, true, flags: \JSON_THROW_ON_ERROR);

            if (!\is_array($data)) {
                throw new \UnexpectedValueException('A stored quote is a JSON object');
            }

            $price = $data['price_per_gram'] ?? null;
            $failure = $data['failure'] ?? null;
            $duration = $data['duration_ms'] ?? null;

            return Quote::restore(
                id: Id::fromString(self::string(data: $data, key: 'id')),
                requestedAt: new \DateTimeImmutable(self::string(data: $data, key: 'requested_at')),
                metal: Metal::from(self::string(data: $data, key: 'metal')),
                currency: self::string(data: $data, key: 'currency'),
                provider: self::string(data: $data, key: 'provider'),
                pricePerGram: \is_int($price) || \is_float($price) ? (float)$price : null,
                failure: \is_string($failure) ? $failure : null,
                durationMs: \is_int($duration) ? $duration : throw new \InvalidArgumentException('"duration_ms" is not an integer'),
            );
        } catch (\DateMalformedStringException | \InvalidArgumentException | \JsonException | \ValueError $exception) {
            throw new \UnexpectedValueException(
                message: 'A stored quote cannot be read: ' . $exception->getMessage(),
                previous: $exception,
            );
        }
    }

    /**
     * @param array<mixed> $data
     * @throws \InvalidArgumentException
     */
    private static function string(array $data, string $key): string
    {
        return \is_string($data[$key] ?? null)
            ? $data[$key]
            : throw new \InvalidArgumentException(\sprintf('"%s" is not a string', $key));
    }
}
