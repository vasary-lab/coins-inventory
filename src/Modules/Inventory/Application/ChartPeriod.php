<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application;

/**
 * How far back the price chart goes. The values are the ones the page carries in its address.
 */
enum ChartPeriod: string
{
    case Month = '1m';
    case Quarter = '3m';
    case HalfYear = '6m';
    case Year = '1y';
    case FiveYears = '5y';
}
