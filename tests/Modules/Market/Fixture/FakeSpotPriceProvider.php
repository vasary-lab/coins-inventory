<?php

declare(strict_types=1);

namespace App\Tests\Modules\Market\Fixture;

use App\Modules\Market\Domain\Provider\ProvidedPrice;
use App\Modules\Market\Domain\Provider\SpotPriceProvider;
use App\Modules\Market\Domain\SpotPrice;
use App\Modules\Market\Domain\SpotPriceUnavailable;
use App\Modules\Market\Domain\ValueObject\Metal;

final class FakeSpotPriceProvider implements SpotPriceProvider
{
    /**
     * @var list<string> "metal currency" of every request
     */
    public array $asked = [];

    public function __construct(
        private readonly string $name,
        private readonly ?float $pricePerGram,
        private readonly bool $fresh = true,
    ) {
    }

    public function name(): string
    {
        return $this->name;
    }

    /**
     * @throws SpotPriceUnavailable
     */
    public function spotPrice(Metal $metal, string $currency): ProvidedPrice
    {
        $this->asked[] = $metal->value . ' ' . $currency;

        if (null === $this->pricePerGram) {
            throw new SpotPriceUnavailable($this->name . ' is down');
        }

        try {
            return new ProvidedPrice(price: new SpotPrice(pricePerGram: $this->pricePerGram, currency: $currency), fresh: $this->fresh);
        } catch (\InvalidArgumentException $exception) {
            throw new SpotPriceUnavailable(message: $exception->getMessage(), previous: $exception);
        }
    }
}
