<?php

declare(strict_types=1);

namespace App\Modules\Market\Infrastructure\Xaus;

/**
 * xaus.com could not be asked, or answered something this code cannot read.
 */
final class XausUnavailable extends \RuntimeException
{
}
