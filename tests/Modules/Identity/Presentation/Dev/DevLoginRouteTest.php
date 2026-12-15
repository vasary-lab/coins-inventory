<?php

declare(strict_types=1);

namespace App\Tests\Modules\Identity\Presentation\Dev;

use App\Tests\Shared\Integration\RedisWebTestCase;
use PHPUnit\Framework\Attributes\Test;

final class DevLoginRouteTest extends RedisWebTestCase
{
    #[Test]
    public function theRouteDoesNotExistOutsideTheDevEnvironment(): void
    {
        $this->client->request(method: 'GET', uri: '/dev/login');

        self::assertResponseStatusCodeSame(expectedCode: 404);
        $this->client->request(method: 'GET', uri: '/');
        self::assertResponseRedirects(expectedLocation: '/login');
    }
}
