<?php

declare(strict_types=1);

namespace App\Tests\Shared\Integration;

use App\Modules\Identity\Infrastructure\Security\IdentityUser;
use App\Tests\Modules\Market\Fixture\XausStub;
use Predis\ClientInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * A test against the real container and Redis database 1, emptied before and after each test.
 * FLUSHDB only: see tests/Architecture/RedisIsolationTest.php. Every request carries the test API key; a page needs
 * signIn() first.
 */
abstract class RedisWebTestCase extends WebTestCase
{
    protected const string API_KEY = 'test-only-api-key';

    protected KernelBrowser $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = self::createClient();
        $this->client->disableReboot();
        $this->client->setServerParameter(key: 'HTTP_AUTHORIZATION', value: 'Bearer ' . self::API_KEY);
        $this->redis()->flushdb();
    }

    protected function tearDown(): void
    {
        $this->redis()->flushdb();

        parent::tearDown();
    }

    protected function signIn(): void
    {
        $this->client->loginUser(new IdentityUser(subject: 'a1b2c3', email: 'viktor@example.test', name: 'Viktor'));
    }

    protected function redis(): ClientInterface
    {
        $redis = self::getContainer()->get(ClientInterface::class);
        self::assertInstanceOf(ClientInterface::class, $redis);

        return $redis;
    }

    protected function xaus(): XausStub
    {
        $xaus = self::getContainer()->get(XausStub::class);
        self::assertInstanceOf(XausStub::class, $xaus);

        return $xaus;
    }

    /**
     * @return array<mixed>
     */
    protected function json(): array
    {
        $data = \json_decode((string)$this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($data);

        return $data;
    }
}
