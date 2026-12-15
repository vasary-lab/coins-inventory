<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Presentation\Http;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/**
 * The `Idempotency-Key` header of a request that places a coin: an opaque token of the client's choosing, 1 to 128
 * printable characters. A client that sends the same key twice (a retry after a timeout) places one coin.
 */
final readonly class IdempotencyKey
{
    /**
     * @return string|null null when the request has none: then nothing protects it from being sent twice
     * @throws BadRequestHttpException when the key is empty, too long or not printable
     */
    public static function fromRequest(Request $request): ?string
    {
        if (!$request->headers->has('Idempotency-Key')) {
            return null;
        }

        $key = \trim((string)$request->headers->get('Idempotency-Key'));

        return 1 === \preg_match('/^[\x21-\x7E]{1,128}$/', $key)
            ? $key
            : throw new BadRequestHttpException('Idempotency-Key must be 1 to 128 printable characters without spaces.');
    }
}
