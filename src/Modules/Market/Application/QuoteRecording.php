<?php

declare(strict_types=1);

namespace App\Modules\Market\Application;

use App\Modules\Market\Domain\SpotPrice;
use App\Modules\Market\Domain\ValueObject\Metal;

/**
 * The outcome of asking for one price: the price, or why there is none.
 */
final readonly class QuoteRecording
{
    public function __construct(
        public Metal $metal,
        public string $currency,
        public ?SpotPrice $price,
        public ?string $provider,
        public ?string $failure,
    ) {
    }
}
