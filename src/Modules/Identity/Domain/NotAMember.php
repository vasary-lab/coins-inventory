<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain;

/**
 * The provider knows the person, but they are not in the group that may use the application.
 */
final class NotAMember extends \DomainException
{
    public function __construct(public readonly string $group)
    {
        parent::__construct(\sprintf('Only members of "%s" may sign in.', $group));
    }
}
