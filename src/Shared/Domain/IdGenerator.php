<?php

declare(strict_types=1);

namespace App\Shared\Domain;

/**
 * Source of new identifiers. The mechanism belongs to Infrastructure, so Domain never generates one itself.
 */
interface IdGenerator
{
    /**
     * @throws \LogicException when the implementation produces a value that is not a valid id
     */
    public function generate(): Id;
}
