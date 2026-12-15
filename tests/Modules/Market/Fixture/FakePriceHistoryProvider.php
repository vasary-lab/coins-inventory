<?php

declare(strict_types=1);

namespace App\Tests\Modules\Market\Fixture;

use App\Modules\Market\Domain\DailyClose;
use App\Modules\Market\Domain\Period;
use App\Modules\Market\Domain\PriceHistoryUnavailable;
use App\Modules\Market\Domain\Provider\PriceHistoryProvider;
use App\Modules\Market\Domain\ValueObject\Metal;

final class FakePriceHistoryProvider implements PriceHistoryProvider
{
    /**
     * @var list<string> "metal currency period" of every request
     */
    public array $asked = [];

    /**
     * @param list<DailyClose>|null $closes null: the provider has no history
     */
    public function __construct(private readonly string $name, private readonly ?array $closes)
    {
    }

    public function name(): string
    {
        return $this->name;
    }

    /**
     * @return list<DailyClose>
     * @throws PriceHistoryUnavailable
     */
    public function dailyCloses(Metal $metal, string $currency, Period $period): array
    {
        $this->asked[] = \implode(' ', [$metal->value, $currency, $period->value]);

        return $this->closes ?? throw new PriceHistoryUnavailable($this->name . ' keeps no history');
    }
}
