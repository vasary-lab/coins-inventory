<?php

declare(strict_types=1);

namespace App\Modules\Market\Domain\ValueObject;

enum Metal: string
{
    case Gold = 'gold';
    case Silver = 'silver';
    case Platinum = 'platinum';

    /**
     * ISO 4217 code of the metal: the market quotes it like a currency.
     */
    public function isoCode(): string
    {
        return match ($this) {
            self::Gold => 'XAU',
            self::Silver => 'XAG',
            self::Platinum => 'XPT',
        };
    }
}
