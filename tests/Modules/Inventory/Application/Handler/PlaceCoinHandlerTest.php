<?php

declare(strict_types=1);

namespace App\Tests\Modules\Inventory\Application\Handler;

use App\Modules\Inventory\Application\CoinBuilder;
use App\Modules\Inventory\Application\Command\CoinDetails;
use App\Modules\Inventory\Application\Command\PlaceCoin;
use App\Modules\Inventory\Application\Handler\PlaceCoinHandler;
use App\Modules\Inventory\Domain\ValueObject\Country;
use App\Modules\Inventory\Domain\ValueObject\Metal;
use App\Tests\Modules\Inventory\Fixture\FixedIdGenerator;
use App\Tests\Modules\Inventory\Fixture\InMemoryCoinRepository;
use App\Tests\Modules\Inventory\Fixture\InMemoryPlacementLog;
use App\Tests\Modules\Inventory\Fixture\RecordingMutex;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PlaceCoinHandlerTest extends TestCase
{
    private const string ID = '0193ce8c-5e87-7f73-81de-b17ef561d33c';

    private InMemoryCoinRepository $coins;

    private RecordingMutex $mutex;

    private PlaceCoinHandler $handler;

    #[Test]
    public function placesTheCoinUnderANewId(): void
    {
        $command = self::command();

        $id = ($this->handler)($command);

        self::assertSame(self::ID, (string)$id);
        $coin = $this->coins->get($id);
        self::assertNotNull($coin);
        self::assertSame('American Eagle', $coin->name);
        self::assertSame(286200, $coin->purchasePrice->amount);
        self::assertSame('USD', $coin->purchasePrice->currency);
        self::assertSame(Metal::Gold, $coin->metal);
        self::assertSame(Country::USA, $coin->country);
        self::assertSame('2025-03-10T00:00:00+00:00', $coin->purchaseDate->format(\DATE_ATOM));
        self::assertSame([], $this->mutex->keys, 'without a request id there is nothing to wait for');
    }

    #[Test]
    public function acceptsTheMetalInAnyCase(): void
    {
        $id = ($this->handler)(self::command(metal: 'Gold'));

        self::assertSame(Metal::Gold, $this->coins->get($id)?->metal);
    }

    /**
     * @return iterable<string, array{PlaceCoin}>
     */
    public static function invalidCommands(): iterable
    {
        yield 'unknown metal' => [self::command(metal: 'tin')];
        yield 'unknown country' => [self::command(country: 'atlantis')];
        yield 'not a date' => [self::command(purchaseDate: 'yesterday-ish')];
        yield 'not a currency' => [self::command(purchaseCurrency: 'usd')];
    }

    #[Test]
    #[DataProvider('invalidCommands')]
    public function refusesACommandThatIsNotACoin(PlaceCoin $command): void
    {
        try {
            ($this->handler)($command);
            self::fail('The command was accepted');
        } catch (\InvalidArgumentException) {
            self::assertSame([], $this->coins->all());
        }
    }

    protected function setUp(): void
    {
        $this->coins = new InMemoryCoinRepository;
        $this->mutex = new RecordingMutex;
        $this->handler = new PlaceCoinHandler(
            coins: $this->coins,
            ids: new FixedIdGenerator(self::ID),
            builder: new CoinBuilder,
            log: new InMemoryPlacementLog,
            mutex: $this->mutex,
        );
    }

    private static function command(
        string $metal = 'gold',
        string $country = 'usa',
        string $purchaseDate = '2025-03-10',
        string $purchaseCurrency = 'USD',
    ): PlaceCoin {
        return new PlaceCoin(new CoinDetails(
            name: 'American Eagle',
            description: 'American Gold Eagle 1 oz',
            purchasePrice: 286200,
            purchaseCurrency: $purchaseCurrency,
            metal: $metal,
            weight: 31.1,
            purity: 91.67,
            nominal: 50,
            country: $country,
            year: 2025,
            purchaseDate: $purchaseDate,
        ));
    }
}
