<?php

declare(strict_types=1);

namespace App\Tests\Presentation\Health;

use App\Presentation\Health\HealthController;
use App\Shared\Infrastructure\Health\HealthChecker;
use App\Tests\Shared\Infrastructure\Health\Fixture\StubHealthCheck;
use PHPUnit\Framework\Attributes\Test;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class HealthControllerTest extends WebTestCase
{
    #[Test]
    public function everyRealDependencyIsUp(): void
    {
        $client = self::createClient();
        $client->request(method: 'GET', uri: '/api/maintenance/health');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame(headerName: 'Cache-Control', expectedValue: 'no-store, private');
        self::assertJsonStringEqualsJsonString(
            '{"status":"ok","checks":{"redis":"ok"}}',
            (string)$client->getResponse()->getContent(),
        );
    }

    #[Test]
    public function aFailedCheckAnswers503AndNamesIt(): void
    {
        $controller = new HealthController(new HealthChecker(
            checks: [
                new StubHealthCheck(name: 'database', passes: true),
                new StubHealthCheck(name: 'redis', passes: false),
            ],
            logger: new NullLogger,
        ));

        $response = $controller();

        self::assertSame(503, $response->getStatusCode());
        self::assertJsonStringEqualsJsonString(
            '{"status":"unavailable","checks":{"database":"ok","redis":"failed"}}',
            (string)$response->getContent(),
        );
    }
}
