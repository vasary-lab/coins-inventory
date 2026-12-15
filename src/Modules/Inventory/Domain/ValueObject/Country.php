<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain\ValueObject;

/**
 * Country that issued the coin. The values are stored as they are: renaming one orphans stored coins.
 */
enum Country: string
{
    case USA = 'usa';
    case Australia = 'australia';
    case UnitedKingdom = 'unitedKingdom';
    case Canada = 'canada';
    case SouthAfrica = 'southAfrica';
}
