<?php

declare(strict_types=1);

namespace App\Modules\Market\Domain;

/**
 * How far back a price chart goes. The values are the ones the contracts and the pages carry.
 */
enum Period: string
{
    case Month = '1m';
    case Quarter = '3m';
    case HalfYear = '6m';
    case Year = '1y';
    case FiveYears = '5y';
}
