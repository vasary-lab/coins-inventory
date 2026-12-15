<?php

declare(strict_types=1);

namespace App\Modules\Market\Domain\Provider;

use App\Modules\Market\Domain\DailyClose;
use App\Modules\Market\Domain\Period;
use App\Modules\Market\Domain\PriceHistoryUnavailable;
use App\Modules\Market\Domain\ValueObject\Metal;

/**
 * One company's price history. Assigned to metals in the module's configuration (`market.history_providers`).
 */
interface PriceHistoryProvider
{
    public function name(): string;

    /**
     * @return list<DailyClose> oldest first
     * @throws PriceHistoryUnavailable
     */
    public function dailyCloses(Metal $metal, string $currency, Period $period): array;
}
