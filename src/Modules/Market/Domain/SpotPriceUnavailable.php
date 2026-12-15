<?php

declare(strict_types=1);

namespace App\Modules\Market\Domain;

/**
 * The market could not be asked, or did not answer with a price.
 */
final class SpotPriceUnavailable extends \RuntimeException
{
}
