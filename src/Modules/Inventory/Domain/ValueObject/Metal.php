<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain\ValueObject;

/**
 * The metal a coin is made of. The values are stored as they are: renaming one orphans stored coins.
 */
enum Metal: string
{
    case Gold = 'gold';
    case Silver = 'silver';
    case Platinum = 'platinum';
}
