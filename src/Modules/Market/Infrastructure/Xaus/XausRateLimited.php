<?php

declare(strict_types=1);

namespace App\Modules\Market\Infrastructure\Xaus;

use GuzzleHttp\Exception\TransferException;

/**
 * The request was not sent: the token bucket for xaus.com is empty. A transfer error like any other, so the provider
 * reports the price as unavailable and the next provider of the metal, if any, is asked.
 */
final class XausRateLimited extends TransferException
{
}
