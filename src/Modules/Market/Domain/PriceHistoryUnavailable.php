<?php

declare(strict_types=1);

namespace App\Modules\Market\Domain;

/**
 * There is no price history to show: the market cannot be asked, or keeps none in this currency.
 */
final class PriceHistoryUnavailable extends \RuntimeException
{
}
