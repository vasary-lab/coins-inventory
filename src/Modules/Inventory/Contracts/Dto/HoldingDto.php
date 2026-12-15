<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Contracts\Dto;

/**
 * What the collection holds of one metal bought in one currency — in pure metal, whatever the purity of the coins.
 */
final readonly class HoldingDto
{
    /**
     * @param int $coins how many coins
     * @param float $pureMetalWeight grams of pure metal in all of them
     * @param int $purchaseValue minor units of $currency: what they cost
     * @param int $marketValue minor units of $currency: what they are worth today; coins the market cannot price count 0
     * @param float $averagePurchasePerGram minor units of $currency per gram of pure metal: what a gram cost on average
     * @param int|null $currentPricePerGram minor units of $currency per gram of pure metal today; null when the market cannot tell
     * @param string|null $priceSource who gave that price: "xaus"; null when nobody could
     */
    public function __construct(
        public string $metal,
        public string $currency,
        public int $coins,
        public float $pureMetalWeight,
        public int $purchaseValue,
        public int $marketValue,
        public float $averagePurchasePerGram,
        public ?int $currentPricePerGram,
        public ?string $priceSource,
    ) {
    }
}
