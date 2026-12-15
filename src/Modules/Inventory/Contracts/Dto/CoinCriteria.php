<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Contracts\Dto;

/**
 * Which coins of the collection to list. Every bound is inclusive, and a missing one does not limit.
 */
final readonly class CoinCriteria
{
    /**
     * @param string|null $purchasedFrom Y-m-d: the day of the purchase as recorded, not before
     * @param string|null $purchasedTo Y-m-d: not after
     * @param int|null $priceFrom minor units, not less than; coins of every currency are compared by the number
     * @param int|null $priceTo minor units, not more than
     * @param int|null $nominal exactly this nominal
     */
    public function __construct(
        public ?string $purchasedFrom = null,
        public ?string $purchasedTo = null,
        public ?int $priceFrom = null,
        public ?int $priceTo = null,
        public ?int $nominal = null,
    ) {
    }

    public function isEmpty(): bool
    {
        return null === $this->purchasedFrom
            && null === $this->purchasedTo
            && null === $this->priceFrom
            && null === $this->priceTo
            && null === $this->nominal;
    }
}
