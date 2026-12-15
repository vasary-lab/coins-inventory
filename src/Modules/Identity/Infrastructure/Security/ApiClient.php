<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Security;

use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Whoever called the API or the MCP endpoint with the API key.
 */
final readonly class ApiClient implements UserInterface
{
    public const string ROLE = 'ROLE_API';

    public function getUserIdentifier(): string
    {
        return 'api';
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
