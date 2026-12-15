<?php

declare(strict_types=1);

namespace App\Modules\Market\Domain\Provider;

use App\Modules\Market\Domain\ValueObject\Metal;

/**
 * Which providers serve which metal, and in which order they are asked: the configured names, checked against the
 * providers that exist.
 */
final readonly class ProviderAssignment
{
    /**
     * @template T of SpotPriceProvider|PriceHistoryProvider
     * @param iterable<T> $providers every provider there is
     * @param array<string, string|list<string>> $assignment metal value => the name of its provider, or the names of its
     *     providers in the order to ask them: the next one is asked when the one before cannot answer
     * @return array<string, list<T>> metal value => its providers in order; a metal without any has no entry
     * @throws \InvalidArgumentException when a metal is not known, or is given a provider that does not exist or twice
     */
    public static function resolve(iterable $providers, array $assignment): array
    {
        $named = [];

        foreach ($providers as $provider) {
            $named[$provider->name()] = $provider;
        }

        $byMetal = [];

        foreach ($assignment as $metal => $names) {
            if (null === Metal::tryFrom($metal)) {
                throw new \InvalidArgumentException(\sprintf('"%s" is not a known metal', $metal));
            }

            $names = \is_string($names)
                ? [$names]
                : $names;

            if (\count($names) !== \count(\array_unique($names))) {
                throw new \InvalidArgumentException(\sprintf('%s is given the same provider twice: %s', $metal, \implode(', ', $names)));
            }

            foreach ($names as $name) {
                $byMetal[$metal][] = $named[$name]
                    ?? throw new \InvalidArgumentException(\sprintf(
                        'The provider "%s" for %s does not exist; there are: %s',
                        $name,
                        $metal,
                        \implode(', ', \array_keys($named)),
                    ));
            }
        }

        return $byMetal;
    }
}
