<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Security;

use App\Modules\Identity\Domain\Member;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Who is signed in, as the session keeps it. Nothing is stored elsewhere: the provider is asked again at the
 * next sign-in, so a person removed from the group is out once the session ends.
 */
final readonly class IdentityUser implements UserInterface
{
    public const string ROLE = 'ROLE_MEMBER';

    public function __construct(
        public string $subject,
        public string $email,
        public string $name,
    ) {
    }

    public static function of(Member $member): self
    {
        return new self(subject: $member->subject, email: $member->email, name: $member->name);
    }

    /**
     * @return non-empty-string
     * @throws \LogicException when the subject is empty, which a Member never allows
     */
    public function getUserIdentifier(): string
    {
        return '' !== $this->subject
            ? $this->subject
            : throw new \LogicException('A signed-in user has a subject');
    }

    /**
     * @return list<string>
     */
    public function getRoles(): array
    {
        return [self::ROLE];
    }

    public function eraseCredentials(): void
    {
    }
}
