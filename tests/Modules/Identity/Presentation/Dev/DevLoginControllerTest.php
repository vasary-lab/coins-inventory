<?php

declare(strict_types=1);

namespace App\Tests\Modules\Identity\Presentation\Dev;

use App\Modules\Identity\Infrastructure\Security\IdentityUser;
use App\Modules\Identity\Infrastructure\Security\OidcAuthenticator;
use App\Modules\Identity\Presentation\Dev\DevLoginController;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\User\UserInterface;

final class DevLoginControllerTest extends TestCase
{
    #[Test]
    public function inDevSignsInAsTheDeveloperAndGoesHome(): void
    {
        $logins = [];
        $security = $this->createStub(Security::class);
        $security->method('login')->willReturnCallback(
            static function (UserInterface $user, ?string $authenticatorName = null, ?string $firewallName = null) use (&$logins): ?Response {
                $logins[] = [$user, $authenticatorName, $firewallName];

                return null;
            },
        );
        $urls = $this->createStub(UrlGeneratorInterface::class);
        $urls->method('generate')->willReturn('/');

        $response = new DevLoginController(security: $security, urls: $urls, environment: 'dev')();

        self::assertSame('/', $response->headers->get('Location'));
        self::assertCount(1, $logins);
        self::assertInstanceOf(IdentityUser::class, $logins[0][0]);
        self::assertSame('dev', $logins[0][0]->subject);
        self::assertSame(OidcAuthenticator::class, $logins[0][1]);
        self::assertSame('main', $logins[0][2]);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function everyOtherEnvironment(): iterable
    {
        yield 'production' => ['prod'];
        yield 'test' => ['test'];
        yield 'a typo' => ['Dev'];
        yield 'nothing' => [''];
    }

    #[Test]
    #[DataProvider('everyOtherEnvironment')]
    public function anywhereElseThereIsNothingHere(string $environment): void
    {
        $security = $this->createMock(Security::class);
        $security->expects(self::never())->method('login');

        $this->expectException(NotFoundHttpException::class);

        new DevLoginController(security: $security, urls: $this->createStub(UrlGeneratorInterface::class), environment: $environment)();
    }
}
