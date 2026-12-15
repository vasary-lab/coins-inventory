<?php

declare(strict_types=1);

namespace App\Tests\Modules\Market\Presentation\Console;

use App\Modules\Market\Domain\Repository\QuoteHistory;
use App\Tests\Shared\Integration\RedisWebTestCase;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

final class RecordQuotesCommandTest extends RedisWebTestCase
{
    #[Test]
    public function recordsThePricesItAsksFor(): void
    {
        $tester = $this->command();

        $tester->execute(['currencies' => ['EUR'], '--metal' => ['gold']]);

        $tester->assertCommandIsSuccessful();
        self::assertStringContainsString('gold', $tester->getDisplay());
        self::assertStringContainsString('20.0000 per gram', $tester->getDisplay());
        $quotes = $this->history()->latest(offset: 0, limit: 10);
        self::assertCount(1, $quotes);
        self::assertSame('xaus', $quotes[0]->provider);
        self::assertSame('EUR', $quotes[0]->currency);
    }

    #[Test]
    public function asksEveryMetalWhenNoneIsGiven(): void
    {
        $tester = $this->command();

        $tester->execute([]);

        $tester->assertCommandIsSuccessful();

        foreach (['gold', 'silver', 'platinum'] as $metal) {
            self::assertStringContainsString($metal, $tester->getDisplay());
        }
    }

    #[Test]
    public function aMarketThatIsDownFailsTheCommandSoTheScheduleShowsIt(): void
    {
        $this->xaus()->goDown();
        $tester = $this->command();

        $tester->execute(['--metal' => ['gold']]);

        self::assertSame(1, $tester->getStatusCode());
        self::assertStringContainsString('could not be asked', $tester->getDisplay());
        $quotes = $this->history()->latest(offset: 0, limit: 10);
        self::assertCount(1, $quotes);
        self::assertNotNull($quotes[0]->failure);
    }

    #[Test]
    public function refusesWhatIsNotACurrencyOrAMetal(): void
    {
        $tester = $this->command();

        try {
            $tester->execute(['currencies' => ['euro']]);
            self::fail('A bad currency was accepted');
        } catch (\InvalidArgumentException) {
            self::assertSame([], $this->history()->latest(offset: 0, limit: 10));
        }

        $this->expectException(\InvalidArgumentException::class);
        $tester->execute(['--metal' => ['tin']]);
    }

    private function command(): CommandTester
    {
        return new CommandTester(new Application(self::$kernel ?? self::bootKernel())->find('market:record-quote'));
    }

    private function history(): QuoteHistory
    {
        $history = self::getContainer()->get(QuoteHistory::class);
        self::assertInstanceOf(QuoteHistory::class, $history);

        return $history;
    }
}
