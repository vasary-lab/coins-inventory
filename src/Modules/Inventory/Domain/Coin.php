<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain;

use App\Modules\Inventory\Domain\ValueObject\Country;
use App\Modules\Inventory\Domain\ValueObject\Metal;
use App\Modules\Inventory\Domain\ValueObject\Purity;
use App\Modules\Inventory\Domain\ValueObject\Weight;
use App\Shared\Domain\Id;
use App\Shared\Domain\Karat;
use App\Shared\Domain\Money;
use App\Shared\Domain\Version;

/**
 * A coin of the collection: what it is made of and what was paid for it. Its version is 0 until it is stored and
 * goes one up with every save; a save under an outdated version is refused (optimistic locking).
 */
final readonly class Coin
{
    private Karat $karat;

    /**
     * @throws \InvalidArgumentException
     */
    public function __construct(
        public Id $id,
        public string $name,
        public string $description,
        public Money $purchasePrice,
        public Metal $metal,
        public Weight $weight,
        public Purity $purity,
        public int $nominal,
        public Country $country,
        public int $year,
        public \DateTimeImmutable $purchaseDate,
        public Version $version,
    ) {
        if ('' === \trim($name)) {
            throw new \InvalidArgumentException('A coin has a name');
        }

        if ($weight->isZero()) {
            throw new \InvalidArgumentException('A coin weighs more than nothing');
        }

        $this->karat = $purity->karat();
    }

    /**
     * Fineness of the coin's alloy, from its purity: 24 is the pure metal.
     */
    public function karat(): Karat
    {
        return $this->karat;
    }

    /**
     * The pure metal in the coin.
     */
    public function pureMetalWeight(): Weight
    {
        return $this->weight->pure($this->purity);
    }

    /**
     * Value of the coin's pure metal at the given price per gram, rounded once to the minor unit.
     *
     * @throws \InvalidArgumentException
     */
    public function metalValue(Money $pricePerGram): Money
    {
        return $this->pureMetalWeight()->priceAt($pricePerGram);
    }
}
