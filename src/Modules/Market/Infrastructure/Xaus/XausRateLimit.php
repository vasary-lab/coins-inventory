<?php

declare(strict_types=1);

namespace App\Modules\Market\Infrastructure\Xaus;

use GuzzleHttp\Promise\Create;
use Psr\Http\Message\RequestInterface;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

/**
 * Guzzle middleware that takes a token from a bucket before a request goes to xaus.com, which allows 120 requests a
 * minute for an address. It sits behind the cache middleware (closer to the network), so only requests that really leave
 * the process count, and the bucket lives in Redis, so every pod and the schedule draw from the same one. A request that
 * finds the bucket empty is refused at once (XausRateLimited) rather than held back: a page waiting for a price is worse
 * than a page without it.
 */
final readonly class XausRateLimit
{
    public function __construct(private RateLimiterFactoryInterface $limiter)
    {
    }

    public function __invoke(callable $handler): callable
    {
        return function (RequestInterface $request, array $options) use ($handler) {
            $limit = $this->limiter->create('xaus')->consume();

            if (!$limit->isAccepted()) {
                $seconds = \max(1, $limit->getRetryAfter()->getTimestamp() - \time());

                return Create::rejectionFor(new XausRateLimited(
                    message: \sprintf('The request limit for xaus.com is reached; the next token comes in %d s', $seconds),
                ));
            }

            return $handler($request, $options);
        };
    }
}
