<?php

declare(strict_types=1);

namespace App\Modules\Market\Application\Query;

use App\Modules\Market\Contracts\Dto\MetalPriceDto;
use App\Modules\Market\Contracts\Query\MetalPrices;
use App\Modules\Market\Domain\Repository\SpotPriceSource;
use App\Modules\Market\Domain\SpotPriceUnavailable;
use App\Modules\Market\Domain\ValueObject\Metal;
use App\Shared\Domain\Karat;

/**
 * Answers the price query from the spot price. When the market cannot be asked, the price is 0 and marked
 * unavailable: an inventory without valuations is still worth showing.
 */
final readonly class SpotPriceBoard implements MetalPrices
{
    public function __construct(private SpotPriceSource $source)
    {
    }

    /**
     * @throws \InvalidArgumentException
     */
    public function pricePerGram(string $metal, int $karat, string $currency): MetalPriceDto
    {
        $known = Metal::tryFrom($metal) ?? throw new \InvalidArgumentException(\sprintf('"%s" is not a known metal', $metal));

        try {
            $sourced = $this->source->spotPrice(metal: $known, currency: $currency);
            $price = $sourced->price->perGramOf(Karat::of($karat));
        } catch (SpotPriceUnavailable) {
            return new MetalPriceDto(amount: 0, currency: $currency, available: false, provider: null);
        }

        return new MetalPriceDto(amount: $price->amount, currency: $price->currency, available: true, provider: $sourced->provider);
    }
}
