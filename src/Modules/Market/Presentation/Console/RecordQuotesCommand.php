<?php

declare(strict_types=1);

namespace App\Modules\Market\Presentation\Console;

use App\Modules\Market\Application\RecordQuotesHandler;
use App\Modules\Market\Domain\ValueObject\Metal;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'market:record-quote',
    description: 'Asks the market for the metal prices and records the requests in the quote history',
)]
final readonly class RecordQuotesCommand
{
    private const string CURRENCY = '/^[A-Z]{3}$/';

    public function __construct(private RecordQuotesHandler $record)
    {
    }

    /**
     * @param list<string> $currencies ISO 4217 codes, e.g. EUR USD
     * @param list<string> $metal gold, silver or platinum; every metal when none is given
     * @throws \InvalidArgumentException when a currency or a metal is not one
     */
    public function __invoke(
        SymfonyStyle $io,
        #[Argument(description: 'Currencies to ask the price in (ISO 4217)')]
        array $currencies = ['EUR'],
        #[Option(description: 'A metal to ask for: gold, silver or platinum; repeat for several, none means all')]
        array $metal = [],
    ): int {
        $metals = [];

        foreach ($metal as $name) {
            $metals[] = Metal::tryFrom($name) ?? throw new \InvalidArgumentException(\sprintf('"%s" is not a metal: use gold, silver or platinum', $name));
        }

        foreach ($currencies as $currency) {
            if (1 !== \preg_match(self::CURRENCY, $currency)) {
                throw new \InvalidArgumentException(\sprintf('"%s" is not a currency code: use three capital letters, e.g. EUR', $currency));
            }
        }

        $failed = 0;
        $rows = [];

        foreach (($this->record)(metals: [] === $metals ? Metal::cases() : $metals, currencies: $currencies) as $recording) {
            $failed += null === $recording->price
                ? 1
                : 0;
            $rows[] = [
                $recording->metal->value,
                $recording->currency,
                $recording->provider ?? '-',
                null === $recording->price
                    ? '<error>' . $recording->failure . '</error>'
                    : \sprintf('%.4F per gram', $recording->price->pricePerGram),
            ];
        }

        $io->table(headers: ['Metal', 'Currency', 'Provider', 'Price'], rows: $rows);

        if (0 < $failed) {
            $io->error(\sprintf('%d of %d prices could not be asked.', $failed, \count($rows)));

            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}
