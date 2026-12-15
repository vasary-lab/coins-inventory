<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain;

/**
 * A person the identity provider vouches for: who they are and the groups it puts them in.
 */
final readonly class Member
{
    /**
     * @param list<string> $groups
     * @throws \InvalidArgumentException when the subject is empty
     */
    public function __construct(
        public string $subject,
        public string $email,
        public string $name,
        public array $groups,
    ) {
        if ('' === \trim($subject)) {
            throw new \InvalidArgumentException('A member has a subject');
        }
    }

    public function belongsTo(string $group): bool
    {
        return \in_array($group, $this->groups, true);
    }
}
