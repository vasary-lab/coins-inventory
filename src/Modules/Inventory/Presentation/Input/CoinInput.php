<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Presentation\Input;

use App\Modules\Inventory\Application\Command\CoinDetails;
use App\Modules\Inventory\Domain\ValueObject\Country;
use App\Modules\Inventory\Domain\ValueObject\Metal;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * A coin as the API and the MCP tools receive it. Missing values default to ones the constraints reject,
 * so a missing field is reported like an invalid one.
 */
final readonly class CoinInput
{
    /**
     * @param int $purchasePrice minor units: 286200 is 2862.00
     * @param string $purchaseDate YYYY-MM-DD
     */
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Length(max: 255)]
        public string $name = '',
        #[Assert\NotBlank]
        #[Assert\Length(max: 1000)]
        public string $description = '',
        #[Assert\Positive]
        public int $purchasePrice = 0,
        #[Assert\NotBlank]
        #[Assert\Currency]
        public string $purchaseCurrency = '',
        #[Assert\Choice(callback: [self::class, 'metals'])]
        public string $metal = '',
        #[Assert\Positive]
        public float $weight = 0.0,
        #[Assert\Range(min: 91.0, max: 99.999)]
        public float $purity = 0.0,
        #[Assert\PositiveOrZero]
        public int $nominal = -1,
        #[Assert\Choice(callback: [self::class, 'countries'])]
        public string $country = '',
        #[Assert\Range(min: 1900, max: 9999)]
        public int $year = 0,
        #[Assert\NotBlank]
        #[Assert\Date]
        public string $purchaseDate = '',
    ) {
    }

    /**
     * @return list<string>
     */
    public static function metals(): array
    {
        return \array_column(Metal::cases(), 'value');
    }

    /**
     * @return list<string>
     */
    public static function countries(): array
    {
        return \array_column(Country::cases(), 'value');
    }

    #[Assert\Callback]
    public function notMintedInTheFuture(ExecutionContextInterface $context): void
    {
        $nextYear = (int)\date('Y') + 1;

        if ($this->year <= $nextYear) {
            return;
        }

        $context
            ->buildViolation(\sprintf('The year cannot be later than %d.', $nextYear))
            ->atPath('year')
            ->addViolation();
    }

    public function toDetails(): CoinDetails
    {
        return new CoinDetails(
            name: $this->name,
            description: $this->description,
            purchasePrice: $this->purchasePrice,
            purchaseCurrency: $this->purchaseCurrency,
            metal: $this->metal,
            weight: $this->weight,
            purity: $this->purity,
            nominal: $this->nominal,
            country: $this->country,
            year: $this->year,
            purchaseDate: $this->purchaseDate,
        );
    }
}
